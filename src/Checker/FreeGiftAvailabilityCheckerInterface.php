<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Checker;

use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGift;
use Sylius\Component\Core\Model\OrderInterface;

/** Tells whether a gift can be put in a cart: a gift that cannot is left out. */
interface FreeGiftAvailabilityCheckerInterface
{
    public function isAvailable(FreeGift $gift, OrderInterface $order): bool;
}
