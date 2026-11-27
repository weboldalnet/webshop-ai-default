<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Fizetési lehetőségek; a „fizetés a helyszínen” csak személyes átvételnél választható. Ajánlatkérésnél rejtett. */
class PaymentSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'payment';
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.payment';
    }

    public function region(): string
    {
        return self::REGION_RIGHT;
    }

    public function sort(): int
    {
        return 30;
    }

    public function stepTitle(): ?string
    {
        return __('webshop::checkout.steps.payment');
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return !$context->isQuoteMode;
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        $methods = array_keys($context->paymentMethods());
        if ($context->onSitePaymentEnabled() && $request->input('shipping_method') === 'pickup' && !in_array('on_site', $methods, true)) {
            $methods[] = 'on_site';
        }

        return ['payment_method' => 'required|string|in:' . implode(',', $methods)];
    }
}
