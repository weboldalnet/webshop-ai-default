<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Kuponbeváltás — csak ha van most érvényes kupon; a megjegyzés mellett fél szélességben. */
class CouponSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'coupon';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.coupon';
    }

    public function sort(): int
    {
        return 20;
    }

    public function width(WebshopCheckoutContext $context): string
    {
        return 'col-lg-6 mb-4';
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return $context->couponAvailable();
    }
}
