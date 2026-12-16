# Free gift for Sylius

Free gift promotions for Sylius 2: a free tote bag above 100 €, a free bracelet with every T-shirt. The gift goes into
the cart by itself while the promotion applies, and leaves the cart when it no longer does.

![The cart page with a free gift](docs/images/cart-free-gift-light.webp)

The gift is a promotion action, so every rule, coupon, channel, date and usage limit of the Sylius promotions applies
to it. In the cart, it is a regular line at 0 €, its price crossed out, with a "Free gift" badge: it is shipped, weighed
for the shipping costs and taken from the stock like the other items.

## Requirements

| Plugin | Sylius | PHP  |
|--------|--------|------|
| 0.x    | ^2.0   | 8.2+ |

## Installation

### Step 1: Install the plugin

```bash
composer require opencolibri/sylius-free-gift-plugin
```

Enable it in `config/bundles.php`:

```php
return [
    // ...
    OpenColibri\SyliusFreeGiftPlugin\OpenColibriSyliusFreeGiftPlugin::class => ['all' => true],
];
```

### Step 2: Mark the gifts on the orders and their items

The order items record the promotion that offers them, and the orders the gifts the customer took out of their cart.

```php
<?php

declare(strict_types=1);

namespace App\Entity\Order;

use Doctrine\ORM\Mapping as ORM;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderItemTrait;
use Sylius\Component\Core\Model\OrderItem as BaseOrderItem;

#[ORM\Entity]
#[ORM\Table(name: 'sylius_order_item')]
class OrderItem extends BaseOrderItem implements FreeGiftOrderItemInterface
{
    use FreeGiftOrderItemTrait;
}
```

```php
<?php

declare(strict_types=1);

namespace App\Entity\Order;

use Doctrine\ORM\Mapping as ORM;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderInterface;
use OpenColibri\SyliusFreeGiftPlugin\Model\FreeGiftOrderTrait;
use Sylius\Component\Core\Model\Order as BaseOrder;

#[ORM\Entity]
#[ORM\Table(name: 'sylius_order')]
class Order extends BaseOrder implements FreeGiftOrderInterface
{
    use FreeGiftOrderTrait;
}
```

The traits add a nullable `free_gift_promotion_code` column to `sylius_order_item` and a nullable `declined_free_gifts`
JSON column to `sylius_order`: generate their migration and run it.

```bash
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

## Usage

In the admin, create a cart promotion with the rules you want (an item total, a product in the cart, a coupon…), then
add the **Free gift** action: choose the variant offered and its quantity. A promotion may offer several gifts, with
one action each.

![A free rosé above 50 €: the item total rule and the free gift action of a cart promotion](docs/images/admin-free-gift-action.webp)

## How it works

- **When the gift is added.** An order processor puts the gifts in the cart after the prices are recalculated and before
  the shipments, the shipping costs, the promotions and the taxes (priority 45). It finds the promotions that apply like
  the Sylius promotion processor does: eligibility, then exclusivity. An exclusive promotion that applies leaves out the
  gifts of the other ones.
- **Without the gift.** The gift promotions are checked with the gifts taken out of the cart, so a gift never keeps
  its own promotion, or another gift promotion, applying.
- **The gift line.** It is immutable (Sylius does not reprice it), costs 0 €, and keeps the price of the variant as its
  original price, which the cart shows crossed out. It never merges with the same variant bought: buying the gifted tote
  bag adds a line of its own. The order records the promotion, which counts its usages.
- **In the shop.** The gift has a "Free gift" badge wherever Sylius shows an order item with its product picture: the
  cart page, the cart side panel, the order summary and the order pages.
  On the cart page, its quantity is disabled. The cart refreshes its rows when a change adds or takes out a gift.
- **When the customer does not want it.** They remove it like any other item, from the cart page or the API: the order
  remembers it, and the gift stays out of this cart, even when its promotion stops and starts applying again. Their
  next cart offers it again. A promotion whose only action is the declined gift is then not recorded on the order.
- **Next to the other plugins.** It replaces no Sylius hookable or template. The badge comes from the order item
  component, which renders gift lines with a template that includes the one it was going to render (Sylius', a
  theme's or another plugin's) then adds the badge. The quantity is disabled by a form type extension, and the removal
  of a gift is caught by a decorator of the Sylius order modifier (`sylius.modifier.order`).
- **When the gift cannot be given.** A gift out of stock (the stock must also cover the same variant bought), disabled,
  or not sold in the channel of the order is left out, without telling the customer.

## Customization

Two services decide which gifts the cart receives. Replace the one you need by aliasing its interface to your own
service:

| Interface | Default service | Decides |
|---|---|---|
| `OpenColibri\SyliusFreeGiftPlugin\Resolver\FreeGiftsResolverInterface` | `opencolibri_sylius_free_gift.resolver.free_gifts` | Which gifts the cart must receive: a list of `FreeGift` (promotion code, variant, quantity) |
| `OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityCheckerInterface` | `opencolibri_sylius_free_gift.checker.free_gift_availability` | Whether a gift can be given: stock, channel, enabled variant and product |

```yaml
# config/services.yaml
services:
    OpenColibri\SyliusFreeGiftPlugin\Checker\FreeGiftAvailabilityCheckerInterface:
        alias: App\Promotion\AlwaysAvailableFreeGiftChecker
```

To change how the gift lines are put in the cart, decorate the order processor,
`opencolibri_sylius_free_gift.order_processing.free_gift`.

## Limitations

- The rules of the other promotions that count the items in the cart (the cart quantity rule) count the gifts too.
- The checkout sidebar and the emails show the gift as a line at 0 €, without the badge.

## Maintainers

- Loïc Frémont ([@loic425](https://github.com/loic425))

## License

MIT, see [LICENSE](LICENSE).
