{{-- Termékoldal › ragadós kosársáv mobilon (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
{{--
    RAGADÓS KOSÁRSÁV mobilra (#d01bfe21).

    Az oszlopsorrend átrendezése után a Vásárlás doboz a kép alá került, de egy
    telefonon a kép (a szélességéből adódó magassággal) és a fejléc után a gomb így
    is a hajtás alá eshet — kis kijelzőn szükségszerűen. Ez a sáv garantálja, hogy
    a vásárlás MINDIG egy mozdulatra legyen.

    Nem duplikálja a logikát: a gombja a VALÓDI „Kosárba rakom" gombot nyomja meg,
    így a mennyiség, a variációk és a készletkezelés változatlanul érvényes. És nem
    is lóg feleslegesen a képernyőn: csak akkor jelenik meg, ha a valódi gomb épp
    NEM látszik (IntersectionObserver).
--}}
@if(($wsStock === null || $wsStock > 0) && \Weboldalnet\WebshopAiDefault\Support\WebshopShopMode::selling())
    <div class="ws-sticky-buy d-lg-none" hidden aria-hidden="true">
        <div class="ws-sticky-buy__info">
            <span class="ws-sticky-buy__name">{{ $product->name }}</span>
            @include('site.webshop.partials.product-price', [
                'product' => $product,
                'priceWrapClass' => 'ws-sticky-buy__price',
                'priceSize' => 'h6',
                'showUnitPrice' => false,
            ])
        </div>
        <button type="button" class="btn btn-primary font-weight-bold ws-sticky-buy__btn">
            <i class="fa fa-shopping-cart mr-2"></i> {{ __('webshop::product.actions.add_to_cart') }}
        </button>
    </div>
@endif
