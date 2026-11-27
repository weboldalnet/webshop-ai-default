<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Számlázási adatok („Megegyezik a szállítási címmel”); személyes átvételnél mindig kitöltendő. */
class BillingSection extends WebshopCheckoutSection
{
    private const RULES = [
        'billing.name' => 'required|string|max:255',
        'billing.zip' => 'required|string|max:10',
        'billing.city' => 'required|string|max:100',
        'billing.address' => 'required|string|max:255',
    ];

    public function key(): string
    {
        return 'billing';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.billing';
    }

    public function region(): string
    {
        return self::REGION_RIGHT;
    }

    public function sort(): int
    {
        return 20;
    }

    public function stepTitle(): ?string
    {
        return __('webshop::checkout.steps.billing');
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return $context->bool('site_checkout_billing_enabled');
    }

    /** Személyes átvételnél nincs szállítási cím, amivel „megegyezhetne”: a jelölő nem számít. */
    public function prepare(Request $request, WebshopCheckoutContext $context): void
    {
        if ($request->input('shipping_method') === 'pickup') {
            $request->merge(['billing_same_as_shipping' => null]);
        }
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        if ($request->input('shipping_method') === 'pickup' || !$request->has('billing_same_as_shipping')) {
            return self::RULES;
        }

        return [];
    }
}
