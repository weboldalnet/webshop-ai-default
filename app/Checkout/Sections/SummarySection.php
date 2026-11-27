<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Tételes összesítő, hozzájárulások (ÁSZF, adatkezelés) és a rendelés leadása gomb. */
class SummarySection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'summary';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.summary';
    }

    public function sort(): int
    {
        return 50;
    }

    public function width(WebshopCheckoutContext $context): string
    {
        return 'col-lg-6 mx-auto';
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        $rules = [];
        if ($context->bool('site_checkout_tos_enabled')) {
            $rules['accept_tos'] = 'accepted';
        }
        if ($context->bool('site_checkout_privacy_enabled')) {
            $rules['accept_privacy'] = 'accepted';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'accept_tos.accepted' => __('webshop::checkout.messages.accept_tos'),
            'accept_privacy.accepted' => __('webshop::checkout.messages.accept_privacy'),
        ];
    }
}
