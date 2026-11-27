<?php
    /** @var \Weboldalnet\WebshopAiDefault\Models\WebshopProduct $product */
?>
<div class="table-responsive">
    <table class="table ws-product-table align-middle">
        <thead class="thead-light lh-1">
        <tr>
            <th>{{ __('webshop::catalog.list.image') }}</th>
            <th>{{ __('webshop::catalog.list.name') }}</th>
            @php
                $cardProps = $products->first() ? $products->first()->category->propertyCategories()
                    ->wherePivot('show_on_product_card', true)
                    ->orderByPivot('sort_order')
                    ->get() : [];
            @endphp
            @foreach($cardProps as $pc)
                <th>{{ $pc->name }}</th>
            @endforeach
            @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::anyVisible())
                <th>{{ __('webshop::catalog.list.price') }}</th>
            @endif
            <th class="text-right"></th>
        </tr>
        </thead>
        <tbody>
        @foreach($products as $product)
            <tr>
                <td style="width: 90px;" class="p-1">
                    <a href="{{ WsUrl::product($product) }}">
                        @if($product->primary_image)
                            <img src="{{ $product->primary_image_thumb ?? $product->primary_image }}" alt="{{ $product->name }}" class="" style="max-height: 82px;">
                        @else
                            <i class="fa fa-image text-muted"></i>
                        @endif
                    </a>
                </td>
                <td class="ws-product-table-name py-1 align-middle">
                    @if(($ws['product_secondary_name_enabled'] ?? 'false') === 'true' && $product->secondary_name)
                        <a href="{{ WsUrl::product($product) }}" class="sec-title text-dark font-weight-bold">
                            {{ $product->name }}
                        </a>
                        <div class="ws-product-card-sec-title fs-14 text-muted lh-12 mb-1">{{ $product->secondary_name }}</div>
                    @else
                        <a href="{{ WsUrl::product($product) }}" class="text-dark font-weight-bold">
                            {{ $product->name }}
                        </a>
                    @endif
                    <div class="d-flex align-items-center">
                        @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::visible($product) && $product->sale_price && $product->discount_percentage > 0)
                            <div class=" badge badge-danger mr-1" style="font-size: 0.7rem; vertical-align: middle;">
                                -{{ $product->discount_percentage }}%
                            </div>
                        @endif
                        @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('admin_product_labels_enabled') && $product->label)
                            <div  class="badge d-block" style="background-color: {{ $product->label->bg_color }}; color: {{ $product->label->text_color }}; font-size: 0.7rem; vertical-align: middle;">
                                {{ $product->label->name }}
                            </div>
                        @endif
                    </div>
                </td>
                @foreach($cardProps as $pc)
                    <td class="ws-product-table-property">
                        @php
                            $pProps = $product->productProperties()->where('property_category_id', $pc->id)->get();
                        @endphp
                        @foreach($pProps as $pp)
                            @if($pp->property)
                                <div class="small">{{ $pp->property->name }}</div>
                            @elseif($pp->number_value !== null)
                                <div class="small">{{ $pc->formatNumberValue($pp->number_value) }}</div>
                            @endif
                        @endforeach
                    </td>
                @endforeach
                @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::anyVisible())
                    <td class="ws-nowrap">
                        {{-- Áthúzott ár: az akciót megelőző 30 nap legalacsonyabb ára (Omnibusz) --}}
                        @if($product->hasActiveSale())
                            <div class="text-muted small" style="text-decoration: line-through;" title="{{ __('webshop::product.price.reference_title') }}">{{ WsFormat::money($product->referencePrice()) }}</div>
                            <div class="text-danger font-weight-bold">{{ WsFormat::money($product->sale_price) }}</div>
                        @elseif(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::allVisible())
                            <div class="font-weight-bold">{{ WsFormat::money($product->sellingPrice()) }}</div>
                        @endif
                        @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::visible($product))
                            @include('site.webshop.partials.unit-price', ['product' => $product])
                        @endif
                    </td>
                @endif
                <td class="text-right ws-nowrap">
                    {{-- bemutató módban (HB 3) nincs kosár és összehasonlítás --}}
                    @if(\Weboldalnet\WebshopAiDefault\Support\WebshopShopMode::selling())
                    <div class="d-flex flex-column align-items-end">
                        <button type="button" class="btn btn-sm btn-primary js-add-to-cart" data-id="{{ $product->id }}">
                            <i class="fa fa-shopping-cart"></i> {{ __('webshop::product.actions.add_to_cart') }}
                        </button>
                        @if(($ws['site_product_compare_enabled'] ?? 'false') === 'true')
                            <button type="button" class="btn mt-1 btn-sm btn-outline-info js-add-to-compare" data-id="{{ $product->id }}" title="{{ __('webshop::product.actions.compare') }}">
                                <i class="fa fa-scale-balanced"></i>
                            </button>
                        @endif
                    </div>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
