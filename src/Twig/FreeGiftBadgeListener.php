<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Twig;

use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

/**
 * Adds a "Free gift" badge under the product of a gift, wherever the shop shows an order item: the cart page, the
 * checkout and the order pages.
 *
 * The Sylius component renders the gift lines only with a template of the plugin, which includes the Sylius one (or the
 * theme's) then adds the badge: no Sylius hookable or template is replaced.
 */
final class FreeGiftBadgeListener
{
    public const COMPONENT = 'sylius_shop:order_item:product_info';

    public const TEMPLATE = '@OpenColibriSyliusFreeGiftPlugin/shop/order_item/product_info.html.twig';

    public function __invoke(PreRenderEvent $event): void
    {
        if (self::COMPONENT !== $event->getMetadata()->getName()) {
            return;
        }

        $item = $event->getVariables()['item'] ?? null;
        if (!$item instanceof FreeGiftOrderItemInterface || !$item->isFreeGift()) {
            return;
        }

        $event->setVariables(array_merge($event->getVariables(), ['opencolibri_free_gift_template' => $event->getTemplate()]));
        $event->setTemplate(self::TEMPLATE);
    }
}
