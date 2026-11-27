{{-- Termékoldal › címsor (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
<div class="">
    <h1 class="h2 mb-0 font-weight-bold">{{ $product->name }}</h1>
    @if(($ws['product_secondary_name_enabled'] ?? 'false') === 'true' && $product->secondary_name)
        <div class="h4 text-muted mt-1">{{ $product->secondary_name }}</div>
    @endif

    {{-- jelvények (WebshopBadges, pl. „2 munkanappal előre rendelhető”) és beszúrási pont --}}
    @include('site.webshop.partials.product-badges', ['product' => $product, 'wsBadgeContext' => 'page'])
    @include('site.webshop.products.partials.slot', ['wsSlot' => 'heading.after'])
</div>
