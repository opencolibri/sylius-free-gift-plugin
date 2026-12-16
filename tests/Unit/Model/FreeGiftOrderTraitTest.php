<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Model;

use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrder;
use PHPUnit\Framework\TestCase;

final class FreeGiftOrderTraitTest extends TestCase
{
    public function testItRemembersTheDeclinedGiftsByPromotionAndVariant(): void
    {
        $order = new TestOrder();
        self::assertFalse($order->hasDeclinedFreeGift('FREE_TOTE', 'TOTE_BAG'));

        $order->declineFreeGift('FREE_TOTE', 'TOTE_BAG');
        $order->declineFreeGift('FREE_TOTE', 'TOTE_BAG');

        self::assertTrue($order->hasDeclinedFreeGift('FREE_TOTE', 'TOTE_BAG'));
        self::assertFalse($order->hasDeclinedFreeGift('FREE_TOTE', 'BRACELET'));
        self::assertFalse($order->hasDeclinedFreeGift('WELCOME', 'TOTE_BAG'));
    }
}
