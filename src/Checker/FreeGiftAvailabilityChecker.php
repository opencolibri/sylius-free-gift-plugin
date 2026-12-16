<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Checker;

use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGift;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;

/**
 * A gift can be given when its variant and product are enabled, sold in the channel of the cart, and in stock for the
 * gift and the same variant bought in the cart. A gift that cannot is left out, without telling the customer.
 */
final class FreeGiftAvailabilityChecker implements FreeGiftAvailabilityCheckerInterface
{
    public function __construct(private readonly AvailabilityCheckerInterface $availabilityChecker)
    {
    }

    public function isAvailable(FreeGift $gift, OrderInterface $order): bool
    {
        $variant = $gift->variant;
        $product = $variant->getProduct();
        $channel = $order->getChannel();
        if (
            !$channel instanceof ChannelInterface
            || !$variant->isEnabled()
            || !$product instanceof ProductInterface
            || !$product->isEnabled()
            || !$product->hasChannel($channel)
            || null === $variant->getChannelPricingForChannel($channel)
        ) {
            return false;
        }

        $quantity = $gift->quantity;
        foreach ($order->getItems() as $item) {
            if ($item->getVariant() === $variant) {
                $quantity += $item->getQuantity();
            }
        }

        return $this->availabilityChecker->isStockSufficient($variant, $quantity);
    }
}
