<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Modifier;

use OpenColibri\SyliusFreeGiftPlugin\Modifier\FreeGiftOrderModifier;
use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrder;
use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrderItem;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ProductVariant;
use Sylius\Component\Order\Modifier\OrderModifierInterface;

final class FreeGiftOrderModifierTest extends TestCase
{
    public function testRemovingAGiftDeclinesIt(): void
    {
        $order = new TestOrder();
        $gift = self::item('TOTE_BAG', 'FREE_TOTE');

        $decorated = $this->createMock(OrderModifierInterface::class);
        $decorated->expects(self::once())->method('removeFromOrder')->with($order, $gift);
        (new FreeGiftOrderModifier($decorated))->removeFromOrder($order, $gift);

        self::assertTrue($order->hasDeclinedFreeGift('FREE_TOTE', 'TOTE_BAG'));
    }

    public function testRemovingAnItemBoughtDeclinesNothing(): void
    {
        $order = new TestOrder();

        (new FreeGiftOrderModifier($this->createStub(OrderModifierInterface::class)))->removeFromOrder($order, self::item('TOTE_BAG', null));

        self::assertFalse($order->hasDeclinedFreeGift('FREE_TOTE', 'TOTE_BAG'));
    }

    public function testAddingAnItemIsLeftToSylius(): void
    {
        $order = new TestOrder();
        $item = self::item('TOTE_BAG', null);

        $decorated = $this->createMock(OrderModifierInterface::class);
        $decorated->expects(self::once())->method('addToOrder')->with($order, $item);
        (new FreeGiftOrderModifier($decorated))->addToOrder($order, $item);
    }

    private static function item(string $variantCode, ?string $promotionCode): TestOrderItem
    {
        $variant = new ProductVariant();
        $variant->setCode($variantCode);

        $item = new TestOrderItem();
        $item->setVariant($variant);
        $item->setFreeGiftPromotionCode($promotionCode);

        return $item;
    }
}
