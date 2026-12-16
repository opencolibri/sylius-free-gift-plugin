<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Tests\Unit\Fixtures;

use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderTrait;
use Sylius\Component\Core\Model\Order;

/** The Order entity of an application, as the README asks to write it. */
class TestOrder extends Order implements FreeGiftOrderInterface
{
    use FreeGiftOrderTrait;
}
