<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Megjegyzés a rendeléshez; kupon mellett fél, kupon nélkül teljes szélességben. */
class NoteSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'note';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.note';
    }

    public function sort(): int
    {
        return 30;
    }

    public function width(WebshopCheckoutContext $context): string
    {
        return $context->couponAvailable() ? 'col-lg-6 mb-4' : 'col-12 mb-4';
    }
}
