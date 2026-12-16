<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Model;

use Sylius\Component\Core\Model\OrderItemInterface;

/**
 * An order item that a free gift promotion may have put in the cart. Implement it on the OrderItem entity of the
 * application with FreeGiftOrderItemTrait.
 */
interface FreeGiftOrderItemInterface extends OrderItemInterface
{
    /** The code of the promotion that offers this item, or null when the customer bought it. */
    public function getFreeGiftPromotionCode(): ?string;

    public function setFreeGiftPromotionCode(?string $freeGiftPromotionCode): void;

    public function isFreeGift(): bool;
}
