<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Model;

use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrderItem;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ProductVariant;

final class FreeGiftOrderItemTraitTest extends TestCase
{
    public function testBoughtItemsOfTheSameVariantStillMerge(): void
    {
        $variant = new ProductVariant();

        self::assertTrue(self::item($variant)->equals(self::item($variant)));
    }

    public function testAGiftNeverMergesWithABoughtItem(): void
    {
        $variant = new ProductVariant();
        $gift = self::item($variant, 'FREE_TOTE');

        self::assertTrue($gift->isFreeGift());
        self::assertFalse($gift->equals(self::item($variant)));
        self::assertFalse(self::item($variant)->equals($gift), 'Adding the gifted variant to the cart creates a new item.');
        self::assertTrue($gift->equals($gift));
    }

    private static function item(ProductVariant $variant, ?string $promotionCode = null): TestOrderItem
    {
        $item = new TestOrderItem();
        $item->setVariant($variant);
        $item->setFreeGiftPromotionCode($promotionCode);

        return $item;
    }
}
