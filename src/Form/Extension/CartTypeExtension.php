<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Form\Extension;

use Sylius\Bundle\ShopBundle\Form\Type\CartType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Lets the cart form ignore the rows of the items that are no longer in the cart.
 *
 * When the customer removes an item from the cart page, Sylius processes the cart, then submits the rows that were
 * left on the page. A gift that left with the removed item still has its row there: without this, the form would
 * refuse it as an extra field.
 */
final class CartTypeExtension extends AbstractTypeExtension
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$builder->has('items')) {
            return;
        }

        $items = $builder->get('items');
        $builder->add('items', $items->getType()->getInnerType()::class, array_merge($items->getOptions(), [
            'allow_extra_fields' => true,
        ]));
    }

    public static function getExtendedTypes(): iterable
    {
        return [CartType::class];
    }
}
