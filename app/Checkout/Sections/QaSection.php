<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** A pénztárhoz beállított kérdőív (ha van). */
class QaSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'qa';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.qa';
    }

    public function sort(): int
    {
        return 10;
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return (bool) $context->checkoutQa();
    }
}
