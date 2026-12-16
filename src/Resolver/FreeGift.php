<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Resolver;

use Sylius\Component\Core\Model\ProductVariantInterface;

/** A gift that a promotion offers to a cart. */
final readonly class FreeGift
{
    public function __construct(
        public string $promotionCode,
        public ProductVariantInterface $variant,
        public int $quantity,
    ) {
    }
}
