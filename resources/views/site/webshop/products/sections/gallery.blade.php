{{-- Termékoldal › galéria (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
<div class="ws-product-gallery card shadow-sm">
    <div class="ws-main-image p-2 text-center gallery">
        @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('admin_product_labels_enabled') && $product->label)
            <div class="ws-product-label-badge badge position-absolute"
                 style="background-color: {{ $product->label->bg_color }}; color: {{ $product->label->text_color }};
top: {{ (\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::visible($product) && $product->sale_price && $product->discount_percentage > 0) ? '45px' : '10px' }};">
                {{ $product->label->name }}
            </div>
        @endif

        @if($product->primary_image)
            <a href="{{ $product->primary_image }}">
                <img src="{{ $product->primary_image }}" id="ws-main-img" alt="{{ $product->name }}"
                     width="{{ $wsImgWidth }}" height="{{ $wsImgHeight }}"
                     class="img-fluid" style="max-height: 100%;">
            </a>
        @else
            <i class="fa fa-image fa-5x text-muted opacity-25"></i>
        @endif

        @if($product->defaultGalleryImages->isNotEmpty())
            @foreach($product->defaultGalleryImages as $img)
                <a href="{{ $img->image }}"></a>
            @endforeach
        @endif
    </div>
    @if($product->defaultGalleryImages->isNotEmpty())
        <div class="ws-thumbnails p-2 d-flex flex-wrap border-top">
            <div class="ws-thumb p-1" style="width: 25%; cursor: pointer;">
                <img src="{{ $product->primary_image_thumb }}" alt="{{ $product->name }}"
                     width="{{ $wsThumbWidth }}" height="{{ $wsThumbHeight }}"
                     class="img-fluid border rounded js-thumb active" data-src="{{ $product->primary_image }}">
            </div>
            @foreach($product->defaultGalleryImages as $img)
                <div class="ws-thumb p-1" style="width: 25%; cursor: pointer;">
                    <img src="{{ $img->image_thumb }}" class="img-fluid border rounded js-thumb" data-src="{{ $img->image }}" alt="{{ $img->alt }}">
                </div>
            @endforeach
        </div>
    @endif
</div>
