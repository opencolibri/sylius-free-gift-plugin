<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures;

use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Resource\Factory\FactoryInterface;

/** @implements FactoryInterface<OrderItemInterface> */
final readonly class OrderItemFactory implements FactoryInterface
{
    /** @param class-string<OrderItemInterface> $className */
    public function __construct(private string $className)
    {
    }

    public function createNew(): OrderItemInterface
    {
        return new $this->className();
    }
}
