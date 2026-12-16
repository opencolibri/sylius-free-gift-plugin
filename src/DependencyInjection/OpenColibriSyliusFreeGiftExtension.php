<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\DependencyInjection;

use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityChecker;
use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityCheckerInterface;
use OpenColibri\SyliusFreeGiftPlugin\Form\Extension\CartItemTypeExtension;
use OpenColibri\SyliusFreeGiftPlugin\Form\Extension\CartTypeExtension;
use OpenColibri\SyliusFreeGiftPlugin\Form\Type\FreeGiftConfigurationType;
use OpenColibri\SyliusFreeGiftPlugin\Modifier\FreeGiftOrderModifier;
use OpenColibri\SyliusFreeGiftPlugin\OrderProcessing\FreeGiftOrderProcessor;
use OpenColibri\SyliusFreeGiftPlugin\Promotion\Action\FreeGiftPromotionActionCommand;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolver;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolverInterface;
use OpenColibri\SyliusFreeGiftPlugin\Twig\CartFormRefreshListener;
use OpenColibri\SyliusFreeGiftPlugin\Twig\FreeGiftBadgeListener;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

final class OpenColibriSyliusFreeGiftExtension extends Extension
{
    public const ALIAS = 'opencolibri_sylius_free_gift';

    public function getAlias(): string
    {
        return self::ALIAS;
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $this->register($container, 'resolver.free_gifts', FreeGiftsResolver::class)
            ->setArguments([
                // The same services as the Sylius promotion processor, so that both find the same promotions.
                new Reference('sylius.provider.active_promotions'),
                new Reference('sylius.checker.promotion_eligibility'),
                new Reference('sylius.repository.product_variant'),
            ]);
        $container->setAlias(FreeGiftsResolverInterface::class, self::ALIAS . '.resolver.free_gifts');

        $this->register($container, 'checker.free_gift_availability', FreeGiftAvailabilityChecker::class)
            ->setArguments([new Reference('sylius.checker.inventory.availability')]);
        $container->setAlias(FreeGiftAvailabilityCheckerInterface::class, self::ALIAS . '.checker.free_gift_availability');

        $this->register($container, 'order_processing.free_gift', FreeGiftOrderProcessor::class)
            ->setArguments([
                new Reference(FreeGiftsResolverInterface::class),
                new Reference(FreeGiftAvailabilityCheckerInterface::class),
                new Reference('sylius.factory.order_item'),
                new Reference('sylius.modifier.order_item_quantity'),
                new Reference('sylius.calculator.product_variant_price'),
            ])
            ->addTag('sylius.order_processor', ['priority' => FreeGiftOrderProcessor::PRIORITY]);

        $this->register($container, 'promotion_action.free_gift', FreeGiftPromotionActionCommand::class)
            ->addTag('sylius.promotion_action', [
                'type' => FreeGiftPromotionActionCommand::TYPE,
                'label' => 'opencolibri_sylius_free_gift.form.promotion_action.free_gift',
                'form_type' => FreeGiftConfigurationType::class,
            ]);

        $this->register($container, 'form.type.free_gift_configuration', FreeGiftConfigurationType::class)
            ->setArguments([new Reference('sylius.repository.product_variant')])
            ->addTag('form.type');

        $this->register($container, 'form.extension.cart_type', CartTypeExtension::class)
            ->addTag('form.type_extension');

        $this->register($container, 'form.extension.cart_item_type', CartItemTypeExtension::class)
            ->addTag('form.type_extension');

        $this->register($container, 'modifier.order', FreeGiftOrderModifier::class)
            ->setDecoratedService('sylius.modifier.order')
            ->setArguments([new Reference('.inner')]);

        $this->register($container, 'listener.cart_form_refresh', CartFormRefreshListener::class)
            ->addTag('kernel.event_listener', ['event' => PreRenderEvent::class]);

        $this->register($container, 'listener.free_gift_badge', FreeGiftBadgeListener::class)
            ->addTag('kernel.event_listener', ['event' => PreRenderEvent::class]);
    }

    /**
     * Registers a service under an id prefixed with the alias of the plugin, like the Sylius services. Only the
     * interfaces meant to be replaced are aliased to their service.
     *
     * @param class-string $class
     */
    private function register(ContainerBuilder $container, string $id, string $class): Definition
    {
        return $container->register(self::ALIAS . '.' . $id, $class);
    }
}
