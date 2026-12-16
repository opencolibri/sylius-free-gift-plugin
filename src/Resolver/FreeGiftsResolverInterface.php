<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Resolver;

use Sylius\Component\Core\Model\OrderInterface;

/**
 * Finds the gifts a cart must receive. The cart it gets has no gift in it: the gifts it held were taken out, so that
 * they never make a promotion apply.
 */
interface FreeGiftsResolverInterface
{
    /** @return list<FreeGift> one per promotion and variant */
    public function resolve(OrderInterface $order): array;
}
