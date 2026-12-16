<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Model;

use Sylius\Component\Core\Model\OrderInterface;

/**
 * An order that remembers the gifts the customer took out of their cart, so that they are not put back. Implement it
 * on the Order entity of the application with FreeGiftOrderTrait.
 */
interface FreeGiftOrderInterface extends OrderInterface
{
    public function declineFreeGift(string $promotionCode, string $variantCode): void;

    public function hasDeclinedFreeGift(string $promotionCode, string $variantCode): bool;
}
