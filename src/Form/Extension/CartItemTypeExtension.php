<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Form\Extension;

use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use Sylius\Bundle\ShopBundle\Form\Type\CartItemType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/**
 * Disables the quantity of a gift on the cart page: the promotion sets it, and a disabled field ignores what is
 * submitted for it.
 */
final class CartItemTypeExtension extends AbstractTypeExtension
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $item = $event->getData();
            $form = $event->getForm();
            if (!$item instanceof FreeGiftOrderItemInterface || !$item->isFreeGift() || !$form->has('quantity')) {
                return;
            }

            $quantity = $form->get('quantity')->getConfig();
            $form->add('quantity', $quantity->getType()->getInnerType()::class, array_merge($quantity->getOptions(), [
                'disabled' => true,
            ]));
        });
    }

    public static function getExtendedTypes(): iterable
    {
        return [CartItemType::class];
    }
}
