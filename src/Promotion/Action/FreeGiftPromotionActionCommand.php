<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Promotion\Action;

use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Promotion\Action\PromotionActionCommandInterface;
use Sylius\Component\Promotion\Model\PromotionInterface;
use Sylius\Component\Promotion\Model\PromotionSubjectInterface;

/**
 * The gift items are put in the cart and taken out by FreeGiftOrderProcessor, before the shipments and the shipping
 * charges are computed. This action only tells Sylius whether the promotion was applied, so that the order records
 * it and its usage is counted.
 */
final class FreeGiftPromotionActionCommand implements PromotionActionCommandInterface
{
    public const TYPE = 'free_gift';

    public function execute(PromotionSubjectInterface $subject, array $configuration, PromotionInterface $promotion): bool
    {
        if (!$subject instanceof OrderInterface) {
            return false;
        }

        foreach ($subject->getItems() as $item) {
            if (
                $item instanceof FreeGiftOrderItemInterface
                && $item->getFreeGiftPromotionCode() === $promotion->getCode()
                && $item->getVariant()?->getCode() === ($configuration['variant'] ?? null)
            ) {
                return true;
            }
        }

        return false;
    }

    public function revert(PromotionSubjectInterface $subject, array $configuration, PromotionInterface $promotion): void
    {
        // Nothing to revert: FreeGiftOrderProcessor takes the gift out of the cart once the promotion no longer
        // applies.
    }
}
