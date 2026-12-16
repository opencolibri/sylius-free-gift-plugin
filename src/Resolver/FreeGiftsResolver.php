<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Resolver;

use OpenColibri\SyliusFreeGiftPlugin\Promotion\Action\FreeGiftPromotionActionCommand;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Promotion\Checker\Eligibility\PromotionEligibilityCheckerInterface;
use Sylius\Component\Promotion\Model\PromotionInterface;
use Sylius\Component\Promotion\Provider\PreQualifiedPromotionsProviderInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

/**
 * The gifts of the free gift actions of the promotions that apply, found like the Sylius promotion processor does:
 * the first exclusive promotion that is eligible, or else every eligible one.
 */
final class FreeGiftsResolver implements FreeGiftsResolverInterface
{
    /** @param RepositoryInterface<ProductVariantInterface> $productVariantRepository */
    public function __construct(
        private readonly PreQualifiedPromotionsProviderInterface $preQualifiedPromotionsProvider,
        private readonly PromotionEligibilityCheckerInterface $promotionEligibilityChecker,
        private readonly RepositoryInterface $productVariantRepository,
    ) {
    }

    public function resolve(OrderInterface $order): array
    {
        /** @var array<string, FreeGift> $gifts */
        $gifts = [];

        foreach ($this->appliedPromotions($order) as $promotion) {
            foreach ($promotion->getActions() as $action) {
                if (FreeGiftPromotionActionCommand::TYPE !== $action->getType()) {
                    continue;
                }

                $configuration = $action->getConfiguration();
                $variantCode = $configuration['variant'] ?? null;
                $quantity = $configuration['quantity'] ?? 1;
                if (!\is_string($variantCode) || !\is_int($quantity) || $quantity < 1) {
                    continue;
                }

                $variant = $this->productVariantRepository->findOneBy(['code' => $variantCode]);
                if (!$variant instanceof ProductVariantInterface) {
                    continue;
                }

                // Two actions of one promotion that offer the same variant add up.
                $promotionCode = (string) $promotion->getCode();
                $key = $promotionCode . "\0" . $variantCode;
                $gifts[$key] = new FreeGift($promotionCode, $variant, ($gifts[$key]->quantity ?? 0) + $quantity);
            }
        }

        return array_values($gifts);
    }

    /** @return list<PromotionInterface> */
    private function appliedPromotions(OrderInterface $order): array
    {
        $promotions = $this->preQualifiedPromotionsProvider->getPromotions($order);

        foreach ($promotions as $promotion) {
            if ($promotion->isExclusive() && $this->promotionEligibilityChecker->isEligible($order, $promotion)) {
                return [$promotion];
            }
        }

        $applied = [];
        foreach ($promotions as $promotion) {
            if (!$promotion->isExclusive() && self::hasFreeGift($promotion) && $this->promotionEligibilityChecker->isEligible($order, $promotion)) {
                $applied[] = $promotion;
            }
        }

        return $applied;
    }

    private static function hasFreeGift(PromotionInterface $promotion): bool
    {
        foreach ($promotion->getActions() as $action) {
            if (FreeGiftPromotionActionCommand::TYPE === $action->getType()) {
                return true;
            }
        }

        return false;
    }
}
