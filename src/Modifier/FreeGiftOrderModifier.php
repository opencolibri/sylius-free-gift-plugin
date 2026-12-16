<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Modifier;

use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use Sylius\Component\Order\Model\OrderInterface;
use Sylius\Component\Order\Model\OrderItemInterface;
use Sylius\Component\Order\Modifier\OrderModifierInterface;

/**
 * Remembers the gifts the customer takes out of their cart, from the cart page or the API, so that the order
 * processing does not put them back. The next cart offers them again.
 */
final class FreeGiftOrderModifier implements OrderModifierInterface
{
    public function __construct(private readonly OrderModifierInterface $decorated)
    {
    }

    public function addToOrder(OrderInterface $cart, OrderItemInterface $cartItem): void
    {
        $this->decorated->addToOrder($cart, $cartItem);
    }

    public function removeFromOrder(OrderInterface $cart, OrderItemInterface $item): void
    {
        if ($cart instanceof FreeGiftOrderInterface && $item instanceof FreeGiftOrderItemInterface && $item->isFreeGift()) {
            $cart->declineFreeGift((string) $item->getFreeGiftPromotionCode(), (string) $item->getVariant()?->getCode());
        }

        $this->decorated->removeFromOrder($cart, $item);
    }
}
