<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Személyes adatok: név, e-mail, és a beállítás szerint telefon, cégnév, adószám. */
class PersonalDataSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'personal_data';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.personal-data';
    }

    public function region(): string
    {
        return self::REGION_LEFT;
    }

    public function sort(): int
    {
        return 10;
    }

    public function stepTitle(): ?string
    {
        return __('webshop::checkout.steps.personal');
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ];
        if ($context->bool('site_checkout_phone_enabled')) {
            $rules['phone'] = 'required|string|max:20';
        }
        if ($context->bool('site_checkout_company_enabled')) {
            $rules['company'] = 'required|string|max:255';
        }
        if ($context->bool('site_checkout_tax_number_enabled')) {
            $rules['tax_number'] = 'required|string|max:20';
        }

        return $rules;
    }
}
