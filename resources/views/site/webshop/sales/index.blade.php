@extends('site.layouts.layout')

{{-- Akciós termékek oldala (2026-11-27, HB 7; site_sales_page_enabled). A kategóriaoldal szerkezete: szűrő-oszlop,
     rendezés, darabszám/oldal, AJAX-lista (WebshopSalesController@products), szép URL (/webshop/akciok;sort-price_asc). --}}
@section('title', __('webshop::catalog.sales.title'))
@section('description', __('webshop::catalog.sales.meta_description'))

@section('content')
    @include('site.webshop.partials.sticky-categories')

    <div class="ws-page-container ws-categories-show ws-sales-page">
        <div class="container-xl container-fluid pb-5">
            @include('site.webshop.partials.breadcrumb', ['wsBreadcrumbTitle' => __('webshop::catalog.sales.title')])

            <div class="row mt-4">
                @if($wsHasFilters)
                    <div class="col-lg-3 ws-filter-sidebar">
                        @include('site.webshop.categories.partials.filter-sidebar', ['category' => null])
                    </div>
                @endif

                <div class="{{ $wsHasFilters ? 'col-lg-9' : 'col-12' }} ws-product-list-wrapper">
                    <div class="row mb-3 align-items-center ws-toolbar">
                        <div class="col-md-12 d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <h1 class="h3 font-weight-bold mb-0">{{ __('webshop::catalog.sales.title') }}</h1>
                                <span class="text-muted fs-14">{{ trans_choice('webshop::catalog.sales.count', $wsProductCount, ['count' => $wsProductCount]) }}</span>
                            </div>

                            <div class="d-flex align-items-center mt-2 mt-md-0">
                                @if(($ws['site_category_view_switcher_enabled'] ?? 'false') === 'true')
                                    <div class="btn-group btn-group-sm mr-2 ws-view-switcher" role="group">
                                        <button type="button" class="btn btn-outline-dark @if(($ws['site_product_list_default_view'] ?? 'card') == 'card') active @endif js-view-mode" data-mode="card" title="{{ __('webshop::catalog.list.view_card') }}"><i class="fa fa-th-large"></i></button>
                                        <button type="button" class="btn btn-outline-dark @if(($ws['site_product_list_default_view'] ?? 'card') == 'table') active @endif js-view-mode" data-mode="table" title="{{ __('webshop::catalog.list.view_table') }}"><i class="fa fa-list"></i></button>
                                    </div>
                                @endif

                                <select class="form-control form-control-sm w-auto mr-2 js-sort-select" aria-label="{{ __('webshop::catalog.sort.label') }}">
                                    @foreach(\Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalog::sorts() as $wsSortKey => $wsSortLabel)
                                        <option value="{{ $wsSortKey }}" @if(request('sort') == $wsSortKey) selected @endif>{{ $wsSortLabel }}</option>
                                    @endforeach
                                </select>

                                <select class="form-control form-control-sm w-auto js-per-page-select px-1">
                                    <option value="30" @if(request('per_page') == '30') selected @endif>{{ __('webshop::catalog.list.per_page', ['count' => 30]) }}</option>
                                    <option value="60" @if(request('per_page') == '60') selected @endif>{{ __('webshop::catalog.list.per_page', ['count' => 60]) }}</option>
                                    <option value="90" @if(request('per_page') == '90') selected @endif>{{ __('webshop::catalog.list.per_page', ['count' => 90]) }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="product-list-container">
                        <div class="text-center p-5">
                            <i class="fa fa-spinner fa-spin fa-3x"></i>
                        </div>
                    </div>

                    <div id="pagination-container" class="mt-4">
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        @include('site.webshop.partials.js-i18n')
        <script src="/packages/webshop/site/js/webshop-site.js"></script>
        <script>
            $(function() {
                WebshopSite.initProductList('{{ WsUrl::route('site.webshop.sales.products') }}', {
                    view_mode: '{{ $ws['site_product_list_default_view'] ?? 'card' }}',
                    sort: '{{ request('sort', 'newest') }}',
                    per_page: '{{ request('per_page', '30') }}'
                });
            });
        </script>
        @include('site.webshop.partials.tracking-scripts', ['pageType' => 'product_list'])
    @endpush
@endsection
