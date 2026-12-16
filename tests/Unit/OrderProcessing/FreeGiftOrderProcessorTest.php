<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\OrderProcessing;

use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityChecker;
use OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityCheckerInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use OpenColibri\SyliusFreeGiftPlugin\OrderProcessing\FreeGiftOrderProcessor;
use OpenColibri\SyliusFreeGiftPlugin\Promotion\Action\FreeGiftPromotionActionCommand;
use OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolver;
use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\OrderItemFactory;
use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrder;
use OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures\TestOrderItem;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\ChannelPricing;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItem;
use Sylius\Component\Core\Model\OrderItemUnit;
use Sylius\Component\Core\Model\Product;
use Sylius\Component\Core\Model\ProductVariant;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\Promotion;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Inventory\Model\StockableInterface;
use Sylius\Component\Order\Factory\OrderItemUnitFactory;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifier;
use Sylius\Component\Promotion\Checker\Eligibility\PromotionEligibilityCheckerInterface;
use Sylius\Component\Promotion\Model\PromotionAction;
use Sylius\Component\Promotion\Model\PromotionInterface;
use Sylius\Component\Promotion\Model\PromotionSubjectInterface;
use Sylius\Component\Promotion\Provider\PreQualifiedPromotionsProviderInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

final class FreeGiftOrderProcessorTest extends TestCase
{
    private Channel $channel;

    private ProductVariant $gift;

    private ProductVariant $tShirt;

    /** @var list<PromotionInterface> */
    private array $promotions = [];

    /** @var \Closure(PromotionSubjectInterface, PromotionInterface): bool */
    private \Closure $eligibility;

    /** @var array<string, int> the stock on hand by variant code */
    private array $stock = [];

    protected function setUp(): void
    {
        $this->channel = new Channel();
        $this->channel->setCode('WEB');

        $this->gift = $this->variant('TOTE_BAG', 1500);
        $this->tShirt = $this->variant('T_SHIRT', 3000);
        $this->eligibility = static fn (): bool => true;
    }

    public function testItPutsTheGiftInTheCartForFree(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();

        $this->processor()->process($order);

        $gift = $this->giftOf($order);
        self::assertSame($this->gift, $gift->getVariant());
        self::assertSame('FREE_TOTE', $gift->getFreeGiftPromotionCode());
        self::assertSame(1, $gift->getQuantity());
        self::assertSame(0, $gift->getUnitPrice());
        self::assertSame(1500, $gift->getOriginalUnitPrice(), 'The price of the gift is shown crossed out.');
        self::assertTrue($gift->isImmutable(), 'Sylius must not reprice the gift.');
        self::assertSame(3000, $order->getItemsTotal());
        self::assertCount(2, $order->getItems());
    }

    public function testItGivesTheConfiguredQuantity(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 2], ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertSame(3, $this->giftOf($order)->getQuantity(), 'Two actions of one promotion offering the same variant add up.');
        self::assertCount(3, $this->giftOf($order)->getUnits());
    }

    public function testItTakesTheGiftOutWhenThePromotionNoLongerApplies(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();
        $this->processor()->process($order);

        $this->eligibility = static fn (): bool => false;
        $this->processor()->process($order);

        self::assertCount(1, $order->getItems());
        self::assertNull($this->findGift($order));
    }

    public function testItKeepsTheSameGiftItemWhenTheCartIsProcessedAgain(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();
        $this->processor()->process($order);
        $gift = $this->giftOf($order);

        // The customer changed the quantity of the gift.
        (new OrderItemQuantityModifier(new OrderItemUnitFactory(OrderItemUnit::class)))->modify($gift, 4);
        $this->processor()->process($order);

        self::assertSame($gift, $this->giftOf($order));
        self::assertSame(1, $gift->getQuantity(), 'The promotion sets the quantity of the gift.');
        self::assertCount(2, $order->getItems());
    }

    public function testItChecksThePromotionsWithoutTheGiftsInTheCart(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();
        $this->processor()->process($order);

        // A promotion for carts of at most one item: the gift itself must not make it fail.
        $this->eligibility = static fn (PromotionSubjectInterface $order): bool => $order instanceof OrderInterface && 1 === $order->getTotalQuantity();
        $this->processor()->process($order);

        self::assertNotNull($this->findGift($order));
    }

    public function testAnExclusivePromotionThatAppliesCancelsTheGifts(): void
    {
        $exclusive = $this->promotion('BLACK_FRIDAY');
        $exclusive->setExclusive(true);
        $this->promotions = [$exclusive, $this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertNull($this->findGift($order));
    }

    public function testAnExclusiveGiftPromotionIsTheOnlyOneApplied(): void
    {
        $exclusive = $this->promotion('EXCLUSIVE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1]);
        $exclusive->setExclusive(true);
        $this->variant('MUG', 900);
        $this->promotions = [$this->promotion('FREE_MUG', ['variant' => 'MUG', 'quantity' => 1]), $exclusive];
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertSame('EXCLUSIVE_TOTE', $this->giftOf($order)->getFreeGiftPromotionCode());
        self::assertCount(2, $order->getItems());
    }

    public function testAnExclusivePromotionThatDoesNotApplyLeavesTheGifts(): void
    {
        $exclusive = $this->promotion('BLACK_FRIDAY');
        $exclusive->setExclusive(true);
        $this->promotions = [$exclusive, $this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $this->eligibility = static fn (PromotionSubjectInterface $order, PromotionInterface $promotion): bool => 'BLACK_FRIDAY' !== $promotion->getCode();
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertNotNull($this->findGift($order));
    }

    public function testAGiftTheCustomerTookOutStaysOut(): void
    {
        $this->promotions = [
            $this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1]),
            $this->promotion('FREE_BRACELET', ['variant' => 'BRACELET', 'quantity' => 1]),
        ];
        $this->variant('BRACELET', 900);
        $order = $this->cart();
        $order->declineFreeGift('FREE_TOTE', 'TOTE_BAG');

        $this->processor()->process($order);

        self::assertNull($this->findGift($order, 'TOTE_BAG'));
        self::assertNotNull($this->findGift($order, 'BRACELET'));
    }

    public function testAGiftOutOfStockIsLeftOut(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $this->stock['TOTE_BAG'] = 0;
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertNull($this->findGift($order));
    }

    public function testTheStockMustAlsoCoverTheSameVariantBought(): void
    {
        $this->promotions = [$this->promotion('FREE_TEE', ['variant' => 'T_SHIRT', 'quantity' => 1])];
        $this->stock['T_SHIRT'] = 1;
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertNull($this->findGift($order), 'The only T-shirt in stock is the one bought.');

        $this->stock['T_SHIRT'] = 2;
        $this->processor()->process($order);

        self::assertNotNull($this->findGift($order));
        self::assertCount(2, $order->getItems(), 'The gift is not merged with the bought T-shirt.');
    }

    public function testAGiftNotSoldInTheChannelIsLeftOut(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $product = $this->gift->getProduct();
        self::assertInstanceOf(Product::class, $product);
        $product->removeChannel($this->channel);
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertNull($this->findGift($order));
    }

    public function testADisabledGiftIsLeftOut(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $this->gift->setEnabled(false);
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertNull($this->findGift($order));
    }

    public function testAnotherAvailabilityCheckerCanGiveAGiftOutOfStock(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $this->stock['TOTE_BAG'] = 0;
        $order = $this->cart();

        $checker = $this->createStub(FreeGiftAvailabilityCheckerInterface::class);
        $checker->method('isAvailable')->willReturn(true);
        $this->processor(checker: $checker)->process($order);

        self::assertNotNull($this->findGift($order));
    }

    public function testAnUnknownVariantIsIgnored(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'DELETED', 'quantity' => 1])];
        $order = $this->cart();

        $this->processor()->process($order);

        self::assertCount(1, $order->getItems());
    }

    public function testAPlacedOrderIsLeftAlone(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];
        $order = $this->cart();
        $order->setState(OrderInterface::STATE_NEW);

        $this->processor()->process($order);

        self::assertCount(1, $order->getItems());
    }

    public function testTheOrderItemMustImplementTheInterface(): void
    {
        $this->promotions = [$this->promotion('FREE_TOTE', ['variant' => 'TOTE_BAG', 'quantity' => 1])];

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('FreeGiftOrderItemTrait');

        $this->processor(OrderItem::class)->process($this->cart());
    }

    /** @param class-string<OrderItem> $orderItemClass */
    private function processor(string $orderItemClass = TestOrderItem::class, ?FreeGiftAvailabilityCheckerInterface $checker = null): FreeGiftOrderProcessor
    {
        $variants = [];
        foreach ([$this->gift, $this->tShirt, ...$this->extraVariants] as $variant) {
            $variants[(string) $variant->getCode()] = $variant;
        }

        $repository = $this->createStub(RepositoryInterface::class);
        $repository->method('findOneBy')->willReturnCallback(
            static fn (array $criteria): ?ProductVariantInterface => \is_string($criteria['code'] ?? null) ? ($variants[$criteria['code']] ?? null) : null,
        );

        $prices = $this->createStub(ProductVariantPricesCalculatorInterface::class);
        $prices->method('calculate')->willReturnCallback(
            fn (ProductVariantInterface $variant): int => (int) $variant->getChannelPricingForChannel($this->channel)?->getPrice(),
        );

        $promotions = $this->createStub(PreQualifiedPromotionsProviderInterface::class);
        $promotions->method('getPromotions')->willReturnCallback(fn (): array => $this->promotions);

        $eligibility = $this->createStub(PromotionEligibilityCheckerInterface::class);
        $eligibility->method('isEligible')->willReturnCallback(
            fn (PromotionSubjectInterface $order, PromotionInterface $promotion): bool => ($this->eligibility)($order, $promotion),
        );

        $availability = $this->createStub(AvailabilityCheckerInterface::class);
        $availability->method('isStockSufficient')->willReturnCallback(
            fn (StockableInterface $variant, int $quantity): bool => $quantity <= ($this->stock[$variant instanceof ProductVariantInterface ? (string) $variant->getCode() : ''] ?? \PHP_INT_MAX),
        );

        return new FreeGiftOrderProcessor(
            new FreeGiftsResolver($promotions, $eligibility, $repository),
            $checker ?? new FreeGiftAvailabilityChecker($availability),
            new OrderItemFactory($orderItemClass),
            new OrderItemQuantityModifier(new OrderItemUnitFactory(OrderItemUnit::class)),
            $prices,
        );
    }

    /** @var list<ProductVariant> */
    private array $extraVariants = [];

    private function variant(string $code, int $price): ProductVariant
    {
        $product = new Product();
        $product->setCode($code);
        $product->addChannel($this->channel);

        $variant = new ProductVariant();
        $variant->setCode($code);
        $product->addVariant($variant);

        $pricing = new ChannelPricing();
        $pricing->setChannelCode('WEB');
        $pricing->setPrice($price);
        $variant->addChannelPricing($pricing);

        if (isset($this->gift, $this->tShirt)) {
            $this->extraVariants[] = $variant;
        }

        return $variant;
    }

    /** @param array<string, mixed> ...$giftConfigurations */
    private function promotion(string $code, array ...$giftConfigurations): Promotion
    {
        $promotion = new Promotion();
        $promotion->setCode($code);

        foreach ($giftConfigurations as $configuration) {
            $action = new PromotionAction();
            $action->setType(FreeGiftPromotionActionCommand::TYPE);
            $action->setConfiguration($configuration);
            $promotion->addAction($action);
        }

        return $promotion;
    }

    private function cart(): TestOrder
    {
        $order = new TestOrder();
        $order->setChannel($this->channel);

        $item = new TestOrderItem();
        $item->setVariant($this->tShirt);
        $item->setUnitPrice(3000);
        (new OrderItemQuantityModifier(new OrderItemUnitFactory(OrderItemUnit::class)))->modify($item, 1);
        $order->addItem($item);

        return $order;
    }

    private function findGift(Order $order, ?string $variantCode = null): ?FreeGiftOrderItemInterface
    {
        foreach ($order->getItems() as $item) {
            if ($item instanceof FreeGiftOrderItemInterface && $item->isFreeGift() && (null === $variantCode || $variantCode === $item->getVariant()?->getCode())) {
                return $item;
            }
        }

        return null;
    }

    private function giftOf(Order $order): FreeGiftOrderItemInterface
    {
        $gift = $this->findGift($order);
        self::assertNotNull($gift, 'The cart has no gift.');

        return $gift;
    }
}
