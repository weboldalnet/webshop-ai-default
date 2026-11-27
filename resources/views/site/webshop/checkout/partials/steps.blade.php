{{--
    Számozott lépésjelző a pénztár tetején (2026-11-27): a `stepTitle()`-lel rendelkező szakaszok címe sorrendben.
    Csak akkor jelenik meg, ha a projekt bekapcsolta (WebshopCheckoutSections::showSteps() vagy config webshop.checkout_steps).
    Paraméter: $steps — a lépések címei.
--}}
<nav class="ws-checkout-steps mb-4" aria-label="{{ __('webshop::checkout.steps.label') }}">
    <ol class="ws-checkout-steps-list">
        @foreach($steps as $wsStepIndex => $wsStepTitle)
            <li class="ws-checkout-steps-item">
                <span class="ws-checkout-steps-number">{{ $wsStepIndex + 1 }}</span>
                <span class="ws-checkout-steps-title">{{ $wsStepTitle }}</span>
            </li>
        @endforeach
    </ol>
</nav>
