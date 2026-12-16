<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Twig;

use Sylius\Bundle\ShopBundle\Twig\Component\Cart\FormComponent;
use Sylius\Component\Order\Model\OrderInterface;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

/**
 * Rebuilds the form of the cart page when saving the cart added or removed items.
 *
 * The cart live component renders the items the customer submitted. When the order processing then puts a gift in the
 * cart, or takes it out, the form no longer matches the order: the gift would only show after a page reload, and a
 * gift taken out would leave a row that makes the next change fail.
 */
final class CartFormRefreshListener
{
    public function __invoke(PreRenderEvent $event): void
    {
        $component = $event->getComponent();
        if (!$component instanceof FormComponent) {
            return;
        }

        $order = $component->resource;
        if (!$order instanceof OrderInterface) {
            return;
        }

        $items = $component->formValues['items'] ?? [];
        if (!\is_array($items) || \count($items) === $order->getItems()->count()) {
            return;
        }

        // The form and its reset are private to the Sylius component.
        \Closure::bind(function (): void {
            $this->resetForm();
        }, $component, FormComponent::class)();

        // The variables of the template were read from the component before this event.
        $event->setVariables(array_merge($event->getVariables(), [
            'form' => $component->getFormView(),
            'formValues' => $component->formValues,
        ]));
    }
}
