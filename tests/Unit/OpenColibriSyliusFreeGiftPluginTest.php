<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit;

use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityChecker;
use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityCheckerInterface;
use OpenColibri\SyliusFreeGiftPlugin\Form\Extension\CartItemTypeExtension;
use OpenColibri\SyliusFreeGiftPlugin\Form\Extension\CartTypeExtension;
use OpenColibri\SyliusFreeGiftPlugin\Form\Type\FreeGiftConfigurationType;
use OpenColibri\SyliusFreeGiftPlugin\Modifier\FreeGiftOrderModifier;
use OpenColibri\SyliusFreeGiftPlugin\OpenColibriSyliusFreeGiftPlugin;
use OpenColibri\SyliusFreeGiftPlugin\OrderProcessing\FreeGiftOrderProcessor;
use OpenColibri\SyliusFreeGiftPlugin\Promotion\Action\FreeGiftPromotionActionCommand;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolver;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolverInterface;
use OpenColibri\SyliusFreeGiftPlugin\Twig\CartFormRefreshListener;
use OpenColibri\SyliusFreeGiftPlugin\Twig\FreeGiftBadgeListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Yaml\Yaml;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

final class OpenColibriSyliusFreeGiftPluginTest extends TestCase
{
    public function testItNamesTheServicesAfterThePluginAndAliasesOnlyTheReplaceableOnes(): void
    {
        $container = self::container();
        $services = [
            'opencolibri_sylius_free_gift.resolver.free_gifts' => FreeGiftsResolver::class,
            'opencolibri_sylius_free_gift.checker.free_gift_availability' => FreeGiftAvailabilityChecker::class,
            'opencolibri_sylius_free_gift.order_processing.free_gift' => FreeGiftOrderProcessor::class,
            'opencolibri_sylius_free_gift.promotion_action.free_gift' => FreeGiftPromotionActionCommand::class,
            'opencolibri_sylius_free_gift.form.type.free_gift_configuration' => FreeGiftConfigurationType::class,
            'opencolibri_sylius_free_gift.form.extension.cart_type' => CartTypeExtension::class,
            'opencolibri_sylius_free_gift.form.extension.cart_item_type' => CartItemTypeExtension::class,
            'opencolibri_sylius_free_gift.modifier.order' => FreeGiftOrderModifier::class,
            'opencolibri_sylius_free_gift.listener.cart_form_refresh' => CartFormRefreshListener::class,
            'opencolibri_sylius_free_gift.listener.free_gift_badge' => FreeGiftBadgeListener::class,
        ];

        foreach ($services as $id => $class) {
            self::assertSame($class, $container->getDefinition($id)->getClass());
            self::assertFalse($container->hasAlias($class), $class . ' is not meant to be injected.');
        }

        self::assertSame('opencolibri_sylius_free_gift.resolver.free_gifts', (string) $container->getAlias(FreeGiftsResolverInterface::class));
        self::assertSame('opencolibri_sylius_free_gift.checker.free_gift_availability', (string) $container->getAlias(FreeGiftAvailabilityCheckerInterface::class));
        self::assertEquals(
            [new Reference(FreeGiftsResolverInterface::class), new Reference(FreeGiftAvailabilityCheckerInterface::class)],
            \array_slice($container->getDefinition('opencolibri_sylius_free_gift.order_processing.free_gift')->getArguments(), 0, 2),
            'The processor uses the interfaces, so that replacing their alias is enough.',
        );
    }

    public function testItRegistersThePromotionAction(): void
    {
        self::assertSame(
            [['type' => 'free_gift', 'label' => 'opencolibri_sylius_free_gift.form.promotion_action.free_gift', 'form_type' => FreeGiftConfigurationType::class]],
            self::container()->getDefinition('opencolibri_sylius_free_gift.promotion_action.free_gift')->getTag('sylius.promotion_action'),
        );
        self::assertTrue(self::container()->getDefinition('opencolibri_sylius_free_gift.form.type.free_gift_configuration')->hasTag('form.type'));
    }

    public function testTheGiftsArePutInTheCartBeforeTheShipmentsAndAfterThePrices(): void
    {
        self::assertSame(
            [['priority' => 45]],
            self::container()->getDefinition('opencolibri_sylius_free_gift.order_processing.free_gift')->getTag('sylius.order_processor'),
        );
    }

    public function testItKeepsTheCartPageInStepWithTheGifts(): void
    {
        $container = self::container();

        self::assertTrue($container->getDefinition('opencolibri_sylius_free_gift.form.extension.cart_type')->hasTag('form.type_extension'));
        self::assertTrue($container->getDefinition('opencolibri_sylius_free_gift.form.extension.cart_item_type')->hasTag('form.type_extension'));
        self::assertSame(
            [['event' => PreRenderEvent::class]],
            $container->getDefinition('opencolibri_sylius_free_gift.listener.free_gift_badge')->getTag('kernel.event_listener'),
        );
        self::assertSame(
            [['event' => PreRenderEvent::class]],
            $container->getDefinition('opencolibri_sylius_free_gift.listener.cart_form_refresh')->getTag('kernel.event_listener'),
        );
    }

    public function testItRemembersTheGiftsTakenOutOfTheCart(): void
    {
        $definition = self::container()->getDefinition('opencolibri_sylius_free_gift.modifier.order');

        self::assertSame(['sylius.modifier.order', null, 0], $definition->getDecoratedService());
    }

    public function testTheTemplatesAndTheTranslationsExist(): void
    {
        $root = (new OpenColibriSyliusFreeGiftPlugin())->getPath();

        self::assertFileExists($root . '/templates/shop/order_item/product_info.html.twig');
        self::assertStringEndsWith('shop/order_item/product_info.html.twig', FreeGiftBadgeListener::TEMPLATE);

        foreach (['en', 'fr'] as $locale) {
            /** @var array{opencolibri_sylius_free_gift: array{form: array{promotion_action: array{free_gift: string}}}} $messages */
            $messages = Yaml::parseFile(\sprintf('%s/translations/messages.%s.yaml', $root, $locale));
            self::assertNotEmpty($messages['opencolibri_sylius_free_gift']['form']['promotion_action']['free_gift']);
        }
    }

    private static function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $extension = (new OpenColibriSyliusFreeGiftPlugin())->getContainerExtension();
        $container->registerExtension($extension);
        $extension->load([], $container);

        return $container;
    }
}
