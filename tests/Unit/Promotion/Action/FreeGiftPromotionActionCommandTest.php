<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Promotion\Action;

use OpenColibri\SyliusFreeGiftPlugin\Promotion\Action\FreeGiftPromotionActionCommand;
use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrderItem;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\ProductVariant;
use Sylius\Component\Core\Model\Promotion;

final class FreeGiftPromotionActionCommandTest extends TestCase
{
    public function testThePromotionAppliesWhenItsGiftIsInTheCart(): void
    {
        $order = self::orderWith('FREE_TOTE', 'TOTE_BAG');

        self::assertTrue((new FreeGiftPromotionActionCommand())->execute($order, ['variant' => 'TOTE_BAG', 'quantity' => 1], self::promotion('FREE_TOTE')));
    }

    public function testThePromotionDoesNotApplyWithoutItsGift(): void
    {
        $action = new FreeGiftPromotionActionCommand();

        self::assertFalse($action->execute(self::orderWith(null, 'TOTE_BAG'), ['variant' => 'TOTE_BAG'], self::promotion('FREE_TOTE')), 'The tote bag was bought.');
        self::assertFalse($action->execute(self::orderWith('OTHER', 'TOTE_BAG'), ['variant' => 'TOTE_BAG'], self::promotion('FREE_TOTE')), 'Another promotion offers it.');
        self::assertFalse($action->execute(self::orderWith('FREE_TOTE', 'MUG'), ['variant' => 'TOTE_BAG'], self::promotion('FREE_TOTE')), 'Another action of the promotion offers a mug.');
    }

    private static function orderWith(?string $promotionCode, string $variantCode): Order
    {
        $variant = new ProductVariant();
        $variant->setCode($variantCode);

        $item = new TestOrderItem();
        $item->setVariant($variant);
        $item->setFreeGiftPromotionCode($promotionCode);

        $order = new Order();
        $order->addItem($item);

        return $order;
    }

    private static function promotion(string $code): Promotion
    {
        $promotion = new Promotion();
        $promotion->setCode($code);

        return $promotion;
    }
}
