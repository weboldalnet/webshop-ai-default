@extends('site.layouts.layout')

{{-- Kosároldal (2026-11-27, Dr. Juice DJ 8; site_cart_page_enabled): a pénztár előtti áttekintés. A tételek a pénztár
     kosár-blokkjával azonosak (checkout/partials/cart-items: mennyiség, törlés AJAX-on), alattuk tovább a pénztárba. --}}
@section('title', __('webshop::cart.page.title'))

@section('content')
    @php
        $wsPricesVisible = ($ws['site_product_prices_visible'] ?? 'true') === 'true';
        $wsIsQuote = ($ws['site_checkout_mode'] ?? 'order') == 'quote';
    @endphp

    <div class="ws-page-container ws-cart-page">
        <div class="container-xl container-fluid pb-5">
            @include('site.webshop.partials.breadcrumb', ['wsBreadcrumbTitle' => __('webshop::cart.page.title')])

            <h1 class="h3 font-weight-bold mt-4 mb-4">{{ __('webshop::cart.page.title') }}</h1>

            @if(empty($items))
                <div class="alert alert-info">{{ __('webshop::cart.page.empty') }}</div>
                <a href="{{ WsUrl::route('site.webshop.categories.index') }}" class="btn btn-primary">
                    <i class="fa fa-arrow-left mr-2"></i> {{ __('webshop::cart.page.continue') }}
                </a>
            @else
                @include('site.webshop.checkout.partials.cart-items', ['wsItemLinkNewTab' => false])

                <div class="d-flex flex-sm-row flex-column-reverse justify-content-between align-items-center">
                    <a href="{{ WsUrl::route('site.webshop.categories.index') }}" class="btn btn-link px-0 mt-sm-0 mt-3">
                        <i class="fa fa-arrow-left mr-2"></i> {{ __('webshop::cart.page.continue') }}
                    </a>
                    <a href="{{ WsUrl::route('site.webshop.checkout.index') }}" class="btn btn-primary btn-lg fw-600">
                        <i class="fa {{ $wsIsQuote ? 'fa-file-invoice' : 'fa-cart-check' }} mr-2"></i>
                        {{ $wsIsQuote ? __('webshop::cart.dropdown.quote') : __('webshop::cart.dropdown.checkout') }} <i class="fa fa-arrow-right ml-2"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        @include('site.webshop.partials.js-i18n')
        <script src="/packages/webshop/site/js/webshop-site.js"></script>
        <script>
            $(function () {
                WebshopSite.initCartQuantity();
            });
        </script>
    @endpush
@endsection
