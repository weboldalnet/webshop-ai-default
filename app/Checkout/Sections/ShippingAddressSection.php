<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;

/** Szállítási cím (beállítással kapcsolható); személyes átvételnél és csomagpontnál nem kötelező. */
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
        return self::REGION_RIGHT;
    }

    public function sort(): int
    {
        return 10;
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

        return [
            'shipping.zip' => 'required|string|max:10',
            'shipping.city' => 'required|string|max:100',
            'shipping.address' => 'required|string|max:255',
        ];
    }
}
