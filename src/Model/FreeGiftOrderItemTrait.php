<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Model;

use Doctrine\ORM\Mapping as ORM;
use Sylius\Component\Order\Model\OrderItemInterface as BaseOrderItemInterface;

/**
 * Use it in the OrderItem entity of the application, which extends the Sylius OrderItem and implements
 * FreeGiftOrderItemInterface.
 */
trait FreeGiftOrderItemTrait
{
    /** The promotion code, not a relation: a deleted promotion must not change the orders it was applied to. */
    #[ORM\Column(name: 'free_gift_promotion_code', type: 'string', length: 255, nullable: true)]
    protected ?string $freeGiftPromotionCode = null;

    public function getFreeGiftPromotionCode(): ?string
    {
        return $this->freeGiftPromotionCode;
    }

    public function setFreeGiftPromotionCode(?string $freeGiftPromotionCode): void
    {
        $this->freeGiftPromotionCode = $freeGiftPromotionCode;
    }

    public function isFreeGift(): bool
    {
        return null !== $this->freeGiftPromotionCode;
    }

    /**
     * Sylius merges the items of the same variant when a product is added to the cart. A gift never merges with a
     * bought item: the bought quantity would become free, or the gift would be charged.
     */
    public function equals(BaseOrderItemInterface $orderItem): bool
    {
        if ($this->isFreeGift() || ($orderItem instanceof FreeGiftOrderItemInterface && $orderItem->isFreeGift())) {
            return $this === $orderItem;
        }

        return parent::equals($orderItem);
    }
}
