<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Use it in the Order entity of the application, which extends the Sylius Order and implements FreeGiftOrderInterface.
 */
trait FreeGiftOrderTrait
{
    /**
     * The gifts the customer took out of the cart, by promotion code and variant code.
     *
     * @var list<array{promotion: string, variant: string}>|null
     */
    #[ORM\Column(name: 'declined_free_gifts', type: 'json', nullable: true)]
    protected ?array $declinedFreeGifts = null;

    public function declineFreeGift(string $promotionCode, string $variantCode): void
    {
        if ($this->hasDeclinedFreeGift($promotionCode, $variantCode)) {
            return;
        }

        $this->declinedFreeGifts ??= [];
        $this->declinedFreeGifts[] = ['promotion' => $promotionCode, 'variant' => $variantCode];
    }

    public function hasDeclinedFreeGift(string $promotionCode, string $variantCode): bool
    {
        return \in_array(['promotion' => $promotionCode, 'variant' => $variantCode], $this->declinedFreeGifts ?? [], true);
    }
}
