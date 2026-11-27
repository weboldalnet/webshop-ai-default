{{-- Termékoldal › rövid leírás és tulajdonságok (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
<div class="card shadow-sm h-100 border-0">
    <div class="card-body">
        {{-- Rövid leírás a tulajdonságok FÖLÖTT, saját címmel.

             SZÁNDÉKOSAN nincs beállítás mögé kötve: az adminban
             kitölthető mező eddig sehol nem jelent meg a boltban,
             tehát írás-only volt. A "Terméklistán rövid leírás..."
             kapcsoló a LISTA kártyáira vonatkozik, nem erre. --}}
        @if($product->short_desc)
            <h4 class="font-weight-bold mb-2 border-bottom pb-2">{{ __('webshop::product.show.short_desc') }}</h4>
            <div class="ws-product-short-desc text-muted mb-4">{{ $product->short_desc }}</div>
        @endif

        {{-- A címet CSAK akkor írjuk ki, ha van megjeleníthető tulajdonság: üres
             listánál eddig egy cím állt a semmi fölött. --}}
        @if($product->productProperties->isNotEmpty())
            <h4 class="font-weight-bold mb-3 border-bottom pb-2">{{ __('webshop::product.show.properties') }}</h4>
        @endif
        <div class="ws-product-properties">
            @foreach($product->productProperties->groupBy('property_category_id') as $pcId => $pProps)
                @php $pc = $pProps->first()->propertyCategory; @endphp
                @if($pc)
                    <div class="mb-lg-3 mb-0">
                        <div class="font-weight-bold text-muted small">{{ $pc->name }}:</div>
                        <div class="ws-prop-values">
                            @foreach($pProps as $pp)
                                @if($pp->property)
                                    {{-- A kategórialap a ";{slug}-f{id}" alakot érti (parseBeautyUrl).
                                         A korábbi "?f[1][]=1" lekérdezés-paraméteres alakot SEM a szerver,
                                         SEM a szűrő JS nem dolgozta fel, így a link odavitt a kategóriára,
                                         de szűrés nélkül - és a böngésző Vissza gombja is emiatt viselkedett
                                         furcsán. --}}
                                    <a href="{{ WsUrl::category($product->category) }};{{ $pp->property->slug }}-f{{ $pp->property->id }}" class="badge badge-secondary mr-1">{{ $pp->property->name }}</a>
                                @elseif($pp->number_value !== null)
                                    <span class="fw-600">{{ $pc->formatNumberValue($pp->number_value) }}</span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</div>
