<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSections;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * Szállítási cím (beállítással kapcsolható), a szállítási mód alatt: csak a vásárló saját címére szállító módnál kell,
 * személyes átvételnél, csomagpontnál és választott mód nélkül nem.
 */
class ShippingAddressSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'shipping_address';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.shipping-address';
    }

    public function region(): string
    {
        return $this->belowShippingMethod() ? self::REGION_LEFT : self::REGION_RIGHT;
    }

    public function sort(): int
    {
        return $this->belowShippingMethod() ? 30 : 10;
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return $context->bool('site_checkout_shipping_enabled');
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        $method = $request->input('shipping_method');
        if ($method === 'pickup' || WebshopCommerceService::isParcelShopMethod($method)) {
            return [];
        }

        // amíg nincs választott mód, nem tudni, kell-e cím: ilyenkor csak a szállítási mód hiányát jelezzük
        if (blank($method) && WebshopCheckoutSections::isVisible('shipping', $context)) {
            return [];
        }

        return [
            'shipping.zip' => 'required|string|max:10',
            'shipping.city' => 'required|string|max:100',
            'shipping.address' => 'required|string|max:255',
        ];
    }

    /** Ajánlatkérésnél nincs szállítási mód, ami alá kerülne: a cím ott a jobb oszlop tetején marad. */
    private function belowShippingMethod(): bool
    {
        return WebshopSettingsService::get('site_checkout_mode', 'order') !== WebshopOrder::TYPE_QUOTE;
    }
}
