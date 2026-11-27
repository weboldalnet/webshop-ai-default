@extends('site.layouts.layout')

@php
    /*
     | Böngészőcím, meta/OG leírás és megosztási kép: az adminban megadott SEO mezők, azok
     | hiányában a termék saját adatai (név, rövid leírás, elsődleges kép).
     */
    $wsSeo = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSeoService::product($product);

    /*
     | A főkép és a bélyegkép width/height attribútumához: a mentett méret a TERMÉK
     | KATEGÓRIÁJÁBÓL jön (`primary_image_width/height`, lásd
     | WebshopProductController::saveImages), config-tartalékkal — ezért nem lehet fix
     | számot írni a markupba. A két attribútum a layout-ugrás (CLS) ellen kell: enélkül
     | a böngésző csak a kép letöltése után tudja, mennyi helyet foglaljon.
     |
     | A galériaképek (`image`, `image_thumb`) szándékosan maradnak ki: azokat a csomag
     | CSAK szélességre menti (1000, illetve 150 px), a magasság a forráskép arányából
     | adódik, tehát egy beírt magasság torzítana.
     */
    $wsImgWidth = (int) ($product->category->primary_image_width ?? config('webshop.primary_image.width', 500));
    $wsImgHeight = (int) ($product->category->primary_image_height ?? config('webshop.primary_image.height', 500));
    $wsThumbWidth = (int) config('webshop.thumbnail.width', 120);
    // A bélyegkép ugyanabból a vágott forrásból készül, tehát a főkép arányát viszi.
    $wsThumbHeight = (int) (config('webshop.thumbnail.height')
        ?: ($wsImgWidth > 0 ? round($wsThumbWidth * $wsImgHeight / $wsImgWidth) : $wsThumbWidth));

    /*
     | Készlet (null = korlátlan): a vásárlás doboz és a ragadós kosársáv is ebből dönt.
     */
    $wsStock = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopStockService::available($product);

    /*
     | A TERMÉKOLDAL SZAKASZOKBÓL (2026-11-27, WebshopProductPage): helyenként (top / main / after_main / wide /
     | bottom), sorrendben; a projekt és a modulok szakaszt cserélhetnek, kivehetnek, beszúrhatnak, és a szakaszokon
     | belüli beszúrási pontokra (pl. buy.after_price) saját nézetet tehetnek — ezt a nézetet nem kell lemásolni.
     */
    $wsLayout = \Weboldalnet\WebshopAiDefault\Catalog\WebshopProductPage::layout($product);
@endphp

@section('title', $wsSeo['title'])
@section('description', $wsSeo['description'])
@section('og_image', $wsSeo['image'])

@section('content')
    @include('site.webshop.partials.sticky-categories', ['category' => $product->category])

    <div class="ws-page-container ws-products-show">
        <div class="container-xl container-fluid">
            @include('site.webshop.partials.breadcrumb', ['category' => $product->category, 'product' => $product])

            @foreach($wsLayout['top'] as $wsPageSection)
                @include($wsPageSection['view'])
            @endforeach
            {{--
                Oszlopsorrend (#d01bfe21). A három doboz DOM-sorrendje kép → leírás → Vásárlás,
                ami asztali nézetben jó, kisebb képernyőn viszont a vásárlás a leírás MÖGÉ
                került: 390 px-en az ár és a „Kosárba rakom” csak egy képernyőnyi görgetés
                után látszott, 768 px-en pedig a Vásárlás doboz külön sorban, középen lógott.

                Ezért `order` osztályokkal átrendezzük, a DOM-sorrend érintése nélkül (így a
                képernyőolvasó és a billentyűzetes sorrend is értelmes marad):
                  mobil:  kép → VÁSÁRLÁS → leírás
                  tablet: kép (6) + VÁSÁRLÁS (6) egy sorban, alatta a leírás teljes szélességben
                  asztali: változatlan, három oszlop az eredeti sorrendben
            --}}
            <div class="row mt-2 ws-product-main">
                @foreach($wsLayout['main'] as $wsPageSection)
                    <div class="{{ $wsPageSection['width'] }}">
                        @include($wsPageSection['view'])
                    </div>
                @endforeach
            </div>

            @foreach($wsLayout['after_main'] as $wsPageSection)
                @include($wsPageSection['view'])
            @endforeach

        </div>{{-- /container: a széles szakaszok (pl. a másodlagos galéria) a lap teljes szélességében futnak --}}

        @foreach($wsLayout['wide'] as $wsPageSection)
            @include($wsPageSection['view'])
        @endforeach

        <div class="container-xl container-fluid pb-5">
            @foreach($wsLayout['bottom'] as $wsPageSection)
                @include($wsPageSection['view'])
            @endforeach
        </div>
    </div>
    @include('site.webshop.modals.review-form')

    @push('scripts')
        @include('site.webshop.partials.js-i18n')
        <script src="/packages/webshop/site/js/webshop-site.js"></script>
        <script type="application/ld+json">
            {!! (new \Weboldalnet\WebshopAiDefault\Services\Webshop\ProductSchemaService())->generateJson($product) !!}
        </script>
        @include('site.webshop.partials.tracking-scripts', ['pageType' => 'product'])

        {{-- Ragadós kosársáv (#d01bfe21): csak akkor látszik, ha a VALÓDI kosárgomb nincs
             a képernyőn, és azt a gombot nyomja meg — így a mennyiség és a variációk
             kezelése egy helyen marad. --}}
        <script>
            (function () {
                var sav = document.querySelector('.ws-sticky-buy');
                var gomb = document.querySelector('.js-add-to-cart');
                if (!sav || !gomb) return;

                sav.querySelector('.ws-sticky-buy__btn').addEventListener('click', function () {
                    gomb.click();
                });

                /*
                    Görgetés-alapú láthatóság, NEM IntersectionObserver. Azért így:
                    az IO visszahívása háttérben lévő lapon nem fut le, ezért sem
                    automatizált ellenőrzéssel, sem háttérfülön nem kiszámítható a
                    viselkedés. Ez a változat mindig ugyanazt csinálja, és egy
                    requestAnimationFrame-mel szabályozott, passzív figyelő elég hozzá.
                */
                var varakozik = false;

                function frissit() {
                    varakozik = false;

                    var r = gomb.getBoundingClientRect();
                    var latszik = r.bottom > 0 && r.top < (window.innerHeight || 0);

                    if (sav.hidden !== latszik) {
                        sav.hidden = latszik;
                        sav.setAttribute('aria-hidden', latszik ? 'true' : 'false');
                    }
                }

                function utemez() {
                    if (varakozik) return;
                    varakozik = true;
                    window.requestAnimationFrame(frissit);
                }

                window.addEventListener('scroll', utemez, { passive: true });
                window.addEventListener('resize', utemez);
                frissit();
            })();
        </script>
    @endpush
@endsection
