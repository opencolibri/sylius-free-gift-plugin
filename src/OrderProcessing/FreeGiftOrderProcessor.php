<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\OrderProcessing;

use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityCheckerInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGift;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolverInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Order\Model\OrderInterface as BaseOrderInterface;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Puts in the cart the gifts it must receive, and takes out the others.
 *
 * It runs after the prices are recalculated and before the shipments, the shipping charges, the promotions and the
 * taxes (priority 45), so that the gifts are shipped and weighed like the other items. Which gifts the cart receives
 * is up to the FreeGiftsResolverInterface, and whether each one can be given to the
 * FreeGiftAvailabilityCheckerInterface. A gift the customer took out of the cart is not put back.
 */
final class FreeGiftOrderProcessor implements OrderProcessorInterface
{
    public const PRIORITY = 45;

    /** @param FactoryInterface<OrderItemInterface> $orderItemFactory */
    public function __construct(
        private readonly FreeGiftsResolverInterface $freeGiftsResolver,
        private readonly FreeGiftAvailabilityCheckerInterface $freeGiftAvailabilityChecker,
        private readonly FactoryInterface $orderItemFactory,
        private readonly OrderItemQuantityModifierInterface $orderItemQuantityModifier,
        private readonly ProductVariantPricesCalculatorInterface $productVariantPricesCalculator,
    ) {
    }

    public function process(BaseOrderInterface $order): void
    {
        if (!$order instanceof OrderInterface || !$order->canBeProcessed()) {
            return;
        }

        $giftsInCart = $this->takeGiftsOut($order);

        $channel = $order->getChannel();
        if (!$channel instanceof ChannelInterface) {
            return;
        }

        foreach ($this->freeGiftsResolver->resolve($order) as $freeGift) {
            if (self::isDeclined($order, $freeGift) || !$this->freeGiftAvailabilityChecker->isAvailable($freeGift, $order)) {
                continue;
            }

            $variant = $freeGift->variant;
            $gift = $giftsInCart[self::key($freeGift->promotionCode, (string) $variant->getCode())] ?? $this->createGift();
            $gift->setVariant($variant);
            $gift->setFreeGiftPromotionCode($freeGift->promotionCode);
            $gift->setImmutable(true);
            // The price the customer would pay, shown crossed out next to the free one.
            $gift->setOriginalUnitPrice($this->productVariantPricesCalculator->calculate($variant, ['channel' => $channel]));
            $gift->setUnitPrice(0);
            $this->orderItemQuantityModifier->modify($gift, $freeGift->quantity);

            $order->addItem($gift);
        }
    }

    /**
     * Takes the gifts out of the cart, so that the promotions are checked as if the customer had only the items they
     * chose. The gifts that are still wanted are put back by process(): Doctrine then keeps them instead of deleting
     * them.
     *
     * @return array<string, FreeGiftOrderItemInterface>
     */
    private function takeGiftsOut(OrderInterface $order): array
    {
        $gifts = [];

        foreach ($order->getItems()->toArray() as $item) {
            if ($item instanceof FreeGiftOrderItemInterface && $item->isFreeGift()) {
                $gifts[self::key((string) $item->getFreeGiftPromotionCode(), (string) $item->getVariant()?->getCode())] = $item;
                $order->removeItem($item);
            }
        }

        return $gifts;
    }

    private function createGift(): FreeGiftOrderItemInterface
    {
        $gift = $this->orderItemFactory->createNew();
        if (!$gift instanceof FreeGiftOrderItemInterface) {
            throw new \LogicException(\sprintf('The free gift promotions need the order item class "%s" to implement %s, with %s.', get_debug_type($gift), FreeGiftOrderItemInterface::class, 'OpenColibri\\SyliusFreeGiftPlugin\\Model\\FreeGiftOrderItemTrait'));
        }

        return $gift;
    }

    /** The customer took this gift out of the cart: it stays out of this cart. */
    private static function isDeclined(OrderInterface $order, FreeGift $freeGift): bool
    {
        return $order instanceof FreeGiftOrderInterface
            && $order->hasDeclinedFreeGift($freeGift->promotionCode, (string) $freeGift->variant->getCode());
    }

    private static function key(string $promotionCode, string $variantCode): string
    {
        return $promotionCode . "\0" . $variantCode;
    }
}
