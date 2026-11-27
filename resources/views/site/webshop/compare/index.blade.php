@extends('site.layouts.layout')
@section('title', __('webshop::catalog.compare.page_title'))

@section('content')
    @include('site.webshop.partials.sticky-categories')

    <div class="ws-page-container ws-compare-index">
        <div class="container-xl container-fluid pb-5">
            <div class="row mt-4">
                <div class="col-lg-12">
                    <h1 class="mb-4 font-weight-bold"><i class="fa fa-scale-balanced mr-2"></i> {{ __('webshop::catalog.compare.title') }}</h1>
                </div>
            </div>

            <div class="content-box table-responsive shadow-sm rounded">
                <table class="table table-bordered ws-compare-table bg-white">
                    <thead>
                    <tr>
                        <th class="bg-light" style="width: 200px;"></th>
                        @foreach($products as $product)
                            <th class="text-center">
                                <div class="mb-2 mx-auto" style="height: 140px; max-width: 140px;">
                                    @if($product->primary_image)
                                        <img src="{{ $product->primary_image }}" class="img-fluid h-100" style="object-fit: contain;">
                                    @else
                                        <i class="fa fa-image fa-3x text-muted opacity-25"></i>
                                    @endif
                                </div>
                                <h5 class="fs-18 font-weight-bold">{{ $product->name }}</h5>
                                <button type="button" class="btn btn-sm btn-link text-danger js-remove-compare-item" data-id="{{ $product->id }}" data-reload="true">
                                    <i class="fa fa-trash-can mr-1"></i> {{ __('webshop::catalog.compare.remove') }}
                                </button>
                            </th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($propertyCategories as $pcId => $pc)
                        <tr>
                            <th class="bg-light">{{ $pc->name }}</th>
                            @foreach($products as $product)
                                @php
                                    $pProps = $product->productProperties->where('property_category_id', $pcId);
                                @endphp
                                <td>
                                    @forelse($pProps as $pp)
                                        @if($pp->property)
                                            <div>{{ $pp->property->name }}</div>
                                        @elseif($pp->number_value !== null || $pp->number_value === 0 || $pp->number_value === "0")
                                            <div>{{ $pc->formatNumberValue($pp->number_value) }}</div>
                                        @endif
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @endforeach

                    @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::anyVisible())
                        <tr>
                            <th class="bg-light">{{ __('webshop::catalog.compare.price') }}</th>
                            @foreach($products as $product)
                                <td class="font-weight-bold">
                                    {{-- Áthúzott ár: az akciót megelőző 30 nap legalacsonyabb ára (Omnibusz) --}}
                                    @if($product->hasActiveSale())
                                        <div class="text-muted small" style="text-decoration: line-through;" title="{{ __('webshop::product.price.reference_title') }}">{{ WsFormat::money($product->referencePrice()) }}</div>
                                        <div class="text-danger h5">{{ WsFormat::money($product->sale_price) }}</div>
                                    @elseif(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::allVisible())
                                        <div class="h5">{{ WsFormat::money($product->sellingPrice()) }}</div>
                                    @endif
                                    @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::visible($product))
                                        @include('site.webshop.partials.unit-price', ['product' => $product])
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endif

                    <tr>
                        <th class="bg-light">{{ __('webshop::catalog.compare.action') }}</th>
                        @foreach($products as $product)
                            <td class="text-center">
                                <button type="button" class="btn btn-primary btn-block js-add-to-cart ws-nowrap fs-16" data-id="{{ $product->id }}">
                                    <i class="fa fa-shopping-cart mr-2"></i> {{ __('webshop::product.actions.add_to_cart') }}
                                </button>
                            </td>
                        @endforeach
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
        @include('site.webshop.partials.js-i18n')
        <script src="/packages/webshop/site/js/webshop-site.js"></script>
    @endpush
@endsection
