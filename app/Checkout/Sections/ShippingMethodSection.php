<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;

/**
 * Szállítási mód (csoportosítva, csomagpont-választóval). Ajánlatkérésnél és választható mód nélkül rejtett.
 * A vásárló maga választja ki (2026-12-03): nincs előre kijelölt mód, a választás kötelező.
 */
class ShippingMethodSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'shipping';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.shipping';
    }

    public function region(): string
    {
        return self::REGION_LEFT;
    }

    public function sort(): int
    {
        return 20;
    }

    public function stepTitle(): ?string
    {
        return __('webshop::checkout.steps.shipping');
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return !$context->isQuoteMode && !empty($context->shippingMethods());
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        $rules = ['shipping_method' => 'required|string|in:' . implode(',', array_keys($context->shippingMethods()))];

        // csomagpontos szállításnál kötelező az átvevőpont, e nélkül a futárszolgálati címke nem készíthető el
        if (WebshopCommerceService::isParcelShopMethod($request->input('shipping_method'))) {
            $rules['shipping.parcel_shop_id'] = 'required|string|max:64';
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['shipping_method.required' => __('webshop::checkout.shipping.required')];
    }
}
