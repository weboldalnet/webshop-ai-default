@extends('site.layouts.layout')

{{-- Teljes keresési találati oldal (2026-11-27, Dr. Juice DJ 7; site_search_page_enabled): a fejléc-kereső Enterje
     ide visz (/webshop/kereses?q=…). Kártyás lista a kategóriaoldal kártyáival, sima lapozó-linkekkel. --}}
@section('title', __('webshop::catalog.search.page_title', ['query' => $searchValue]))

@section('content')
    <div class="ws-page-container ws-search-page">
        <div class="container-xl container-fluid pb-5">
            @include('site.webshop.partials.breadcrumb', ['wsBreadcrumbTitle' => __('webshop::catalog.search.label')])

            <div class="mt-4 mb-4">
                <h1 class="h3 font-weight-bold mb-1">{{ __('webshop::catalog.search.page_heading', ['query' => $searchValue]) }}</h1>
                @if(!$tooShort)
                    <span class="text-muted fs-14">{{ trans_choice('webshop::catalog.search.page_count', $products->total(), ['count' => $products->total()]) }}</span>
                @endif
            </div>

            @if($tooShort)
                <div class="alert alert-info">{{ trans_choice('webshop::catalog.search.page_short', $minLength, ['count' => $minLength]) }}</div>
            @else
                @include('site.webshop.categories.partials.product-list', [
                    'products' => $products,
                    'viewMode' => 'card',
                    'ws' => $ws,
                    'wsHasFilters' => false,
                    'wsEmptyText' => __('webshop::catalog.search.empty'),
                ])

                <div class="mt-4">
                    @include('site.webshop.categories.partials.pagination', ['products' => $products])
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        @include('site.webshop.partials.js-i18n')
        <script src="/packages/webshop/site/js/webshop-site.js"></script>
    @endpush
@endsection
