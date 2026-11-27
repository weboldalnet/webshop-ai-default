{{-- Termékoldal › kapcsolódó termékek (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
@if($product->relatedProducts->isNotEmpty())
    <div class="row mt-5">
        <div class="col-lg-12"><h3 class="font-weight-bold mb-4 border-bottom pb-2">{{ __('webshop::product.show.related') }}</h3></div>
        @foreach($product->relatedProducts->take(4) as $relProd)
            <div class="col-lg-3 col-md-6 mb-4">
                @include('site.webshop.categories.partials.product-card', ['product' => $relProd, 'ws' => $ws])
            </div>
        @endforeach
    </div>
@endif
