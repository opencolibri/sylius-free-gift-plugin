<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Twig;

use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrderItem;
use OpenColibri\SyliusFreeGiftPlugin\Twig\FreeGiftBadgeListener;
use PHPUnit\Framework\TestCase;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\ComponentMetadata;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;
use Symfony\UX\TwigComponent\MountedComponent;

final class FreeGiftBadgeListenerTest extends TestCase
{
    private const THEME_TEMPLATE = '@SyliusShop/shared/components/order_item/product_info.html.twig';

    public function testAGiftIsRenderedWithTheBadgeAroundTheTemplateItWasGoingToUse(): void
    {
        $gift = new TestOrderItem();
        $gift->setFreeGiftPromotionCode('FREE_TOTE');
        $event = self::event(FreeGiftBadgeListener::COMPONENT, $gift);

        (new FreeGiftBadgeListener())($event);

        self::assertSame(FreeGiftBadgeListener::TEMPLATE, $event->getTemplate());
        self::assertSame(self::THEME_TEMPLATE, $event->getVariables()['opencolibri_free_gift_template']);
        self::assertSame($gift, $event->getVariables()['item']);
    }

    public function testAnItemBoughtKeepsItsTemplate(): void
    {
        $event = self::event(FreeGiftBadgeListener::COMPONENT, new TestOrderItem());

        (new FreeGiftBadgeListener())($event);

        self::assertSame(self::THEME_TEMPLATE, $event->getTemplate());
    }

    public function testTheOtherComponentsKeepTheirTemplate(): void
    {
        $gift = new TestOrderItem();
        $gift->setFreeGiftPromotionCode('FREE_TOTE');
        $event = self::event('sylius_shop:main_image', $gift);

        (new FreeGiftBadgeListener())($event);

        self::assertSame(self::THEME_TEMPLATE, $event->getTemplate());
    }

    private static function event(string $component, TestOrderItem $item): PreRenderEvent
    {
        return new PreRenderEvent(
            new MountedComponent($component, new \stdClass(), new ComponentAttributes([], new \Twig\Runtime\EscaperRuntime())),
            new ComponentMetadata(['key' => $component, 'template' => self::THEME_TEMPLATE]),
            ['item' => $item],
        );
    }
}
