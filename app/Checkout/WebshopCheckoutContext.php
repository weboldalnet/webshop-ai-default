<?php

namespace Weboldalnet\WebshopAiDefault\Checkout;

use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopCheckoutQaService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopCouponService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * A pénztár adatköre a szakaszoknak (2026-11-27): a kosár, a mód (rendelés / ajánlatkérés), a beállítások és a
 * választható szállítási és fizetési módok — egyszer számolva, a nézethez és a validációhoz is.
 */
class WebshopCheckoutContext
{
    private ?array $shippingMethods = null;

    private ?array $paymentMethods = null;

    private ?bool $couponAvailable = null;

    private mixed $checkoutQa = false;

    public function __construct(public readonly array $items, public readonly bool $isQuoteMode)
    {
    }

    public static function make(array $items): self
    {
        return new self($items, WebshopSettingsService::get('site_checkout_mode', 'order') === WebshopOrder::TYPE_QUOTE);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return WebshopSettingsService::get($key, $default);
    }

    public function bool(string $key): bool
    {
        return WebshopSettingsService::getBool($key);
    }

    /** A kosárra szűrt szállítási módok (a webshop-szabályok elvehetnek módot); ajánlatkérésnél üres. */
    public function shippingMethods(): array
    {
        return $this->shippingMethods ??= $this->isQuoteMode ? [] : WebshopCommerceService::getCheckoutShippingMethods($this->items);
    }

    /** A választható fizetési módok (a „fizetés a helyszínen” nélkül); ajánlatkérésnél üres. */
    public function paymentMethods(): array
    {
        return $this->paymentMethods ??= $this->isQuoteMode ? [] : WebshopCommerceService::getAvailablePaymentMethods();
    }

    /** Be van-e kapcsolva a „fizetés a helyszínen” (személyes átvételnél választható). */
    public function onSitePaymentEnabled(): bool
    {
        return !$this->isQuoteMode
            && $this->bool('site_checkout_payment_on_site_enabled')
            && $this->bool('site_checkout_payment_options_enabled')
            && $this->bool('site_checkout_shipping_pickup_enabled');
    }

    public function couponAvailable(): bool
    {
        return $this->couponAvailable ??= WebshopCouponService::isAvailable();
    }

    public function checkoutQa(): mixed
    {
        if ($this->checkoutQa === false) {
            $this->checkoutQa = WebshopCheckoutQaService::getCheckoutQa();
        }

        return $this->checkoutQa;
    }
}
