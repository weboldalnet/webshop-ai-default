<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** A kosár tartalma, teljes szélességben, a rendelési űrlap előtt (mennyiség, törlés). */
class CartItemsSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'cart_items';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.cart-items';
    }

    public function region(): string
    {
        return self::REGION_TOP;
    }

    public function sort(): int
    {
        return 20;
    }

    /** Saját dobozt rajzol, nem kell köré sor. */
    public function width(WebshopCheckoutContext $context): string
    {
        return '';
    }
}
