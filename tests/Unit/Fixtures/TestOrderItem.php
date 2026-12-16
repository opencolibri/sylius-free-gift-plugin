<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures;

use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemTrait;
use Sylius\Component\Core\Model\OrderItem;

/** The OrderItem entity of an application, as the README asks to write it. */
class TestOrderItem extends OrderItem implements FreeGiftOrderItemInterface
{
    use FreeGiftOrderItemTrait;
}
