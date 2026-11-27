@extends('site.layouts.layout')
@section('title', ($ws['site_checkout_mode'] ?? 'order') == 'quote' ? __('webshop::checkout.page.quote_title') : __('webshop::checkout.page.title'))

@section('content')
    @include('site.webshop.partials.sticky-categories')

    @php
        $wsPricesVisible = ($ws['site_product_prices_visible'] ?? 'true') === 'true';
        // Van-e egyáltalán választható szállítási mód (ajánlatkérésnél nincs)
        $wsShippingEnabled = !$isQuoteMode && !empty($shippingMethods);
        // Kér-e a pénztár szállítási címet (külön doboz a szállítási mód alatt)
        $wsAddressEnabled = in_array($ws['site_checkout_shipping_enabled'] ?? 'false', ['true', '1'], true);

        /*
           A PÉNZTÁR SZAKASZOKBÓL (2026-11-27, WebshopCheckoutSections): helyenként (top / left / right / main),
           láthatóság és sorrend szerint. A projekt és a modulok szakaszt cserélhetnek, kivehetnek, áthelyezhetnek
           vagy szúrhatnak be — ezt a nézetet nem kell lemásolni. Az alap szakaszlista a korábbi pénztárt adja ki
           változatlanul: felül az értesítő és a kosár, balra a személyes adatok és a szállítási mód, jobbra a
           szállítási cím, a számlázás és a fizetés, alul a kérdőív, a kupon, a megjegyzés és az összesítő.
        */
        $wsLayout = $checkoutLayout;
        $wsHasColumns = !empty($wsLayout['left']) || !empty($wsLayout['right']);
        $wsSectionData = fn (array $entry) => array_merge($entry['data'], [
            'checkoutSection' => $entry['section'],
            'checkoutStep' => $entry['step'],
        ]);
    @endphp

    <div class="ws-page-container ws-checkout-index">
        <div class="container-xl container-fluid pb-5 mt-5">

            @include('site.webshop.checkout.partials.alerts')
            @include('site.webshop.checkout.partials.account-notice')

            <div class="row">
                <div class="col-lg-12">
                    <h1 class="mb-4 font-weight-bold border-bottom pb-2">
                        <i class="fa {{ ($ws['site_checkout_mode'] ?? 'order') == 'quote' ? 'fa-file-invoice' : 'fa-cart-check' }} mr-2"></i>
                        {{ ($ws['site_checkout_mode'] ?? 'order') == 'quote' ? __('webshop::checkout.page.quote_title') : __('webshop::checkout.page.heading') }}
                    </h1>
                </div>
            </div>

            {{-- Számozott lépésjelző (csak ha a projekt bekapcsolta: WebshopCheckoutSections::showSteps) --}}
            @if(!empty($checkoutSteps))
                @include('site.webshop.checkout.partials.steps', ['steps' => $checkoutSteps])
            @endif

            {{-- Felül, a formon kívül: értesítő és a kosár tartalma --}}
            @foreach($wsLayout['top'] as $wsEntry)
                @if($wsEntry['width'] !== '')
                    <div class="row">
                        <div class="{{ $wsEntry['width'] }}">
                            @include($wsEntry['section']->view(), $wsSectionData($wsEntry))
                        </div>
                    </div>
                @else
                    @include($wsEntry['section']->view(), $wsSectionData($wsEntry))
                @endif
            @endforeach

            <form method="POST" action="{{ WsUrl::route('site.webshop.checkout.store') }}" class="row">
                @csrf

                {{-- Két oszlop: balra és jobbra a dobozok. Minden doboz csak ALSÓ margót kap (mb-4), az oszlop nem:
                     így ha egy doboz elrejtődik (pl. a szállítási cím személyes átvételnél), a következő pontosan az
                     oszlop tetején kezdődik, a két oszlop teteje egy vonalban marad. Mobilon egymás alatt. --}}
                @if($wsHasColumns)
                    <div class="col-lg-6">
                        @foreach($wsLayout['left'] as $wsEntry)
                            @include($wsEntry['section']->view(), $wsSectionData($wsEntry))
                        @endforeach
                    </div>

                    <div class="col-lg-6">
                        @foreach($wsLayout['right'] as $wsEntry)
                            @include($wsEntry['section']->view(), $wsSectionData($wsEntry))
                        @endforeach
                    </div>
                @endif

                {{-- Alul, saját szélességgel: kérdőív, kupon + megjegyzés, értesítő, összesítő és a rendelés leadása --}}
                @foreach($wsLayout['main'] as $wsEntry)
                    <div class="{{ $wsEntry['width'] }}">
                        @include($wsEntry['section']->view(), $wsSectionData($wsEntry))
                    </div>
                @endforeach
            </form>
        </div>
    </div>

    @push('scripts')
        @include('site.webshop.checkout.partials.scripts')
    @endpush
@endsection
