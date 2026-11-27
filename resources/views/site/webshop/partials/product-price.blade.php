{{--
    Termék ár.

    A KÜLSŐ dobozt is EZ a részlet adja, nem a hívó: ha a hívó csomagolná be, akkor
    rejtett árnál egy üres, de margós div maradna a helyén, és felesleges hézagot
    ütne a layoutba. A hívó a saját osztályait a $priceWrapClass-ban adja át.

    Akciónál az áthúzott ár az akciót megelőző 30 nap legalacsonyabb ára (Omnibusz),
    nem az alapár. A $showPriceNote (termékoldal) ezt szövegesen is kiírja.
    Opcionális: $showUnitPrice (alapértelmezés: igen) – egységár (Ft/kg, Ft/l …).
--}}
@if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::visible($product))
    <div class="ws-product-price-box ws-nowrap {{ $priceWrapClass ?? '' }}">
        @if($product->hasActiveSale())
            <span class="text-dark" style="text-decoration: line-through;" title="{{ __('webshop::product.price.reference_title') }}">{{ WsFormat::money($product->referencePrice()) }}</span>
            <span class="text-danger font-weight-bold d-block {{$priceSize ?? 'h5'}} mb-0">{{ WsFormat::money($product->sale_price) }}</span>
            @if($showPriceNote ?? false)
                <span class="d-block fs-14 ws-price-note">{{ __('webshop::product.price.reference_note') }}</span>
            @endif
        @else
            <span class="font-weight-bold d-block {{$priceSize ?? 'h5'}} mb-0">{{ WsFormat::money($product->sellingPrice()) }}</span>
        @endif
        @if($showUnitPrice ?? true)
            @include('site.webshop.partials.unit-price', ['product' => $product])
        @endif
        {{-- A fizetési mód kedvezményes ára (pl. „Kártyával 14 155 Ft (−5%)”), ha az adminban van termékoldali felirata --}}
        @if(($showPaymentOffer ?? false) && ($wsOffer = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTotalsService::productOffer($product->sellingPrice())))
            <span class="ws-payment-offer fs-14 mt-1">
                {{ __('webshop::product.price.payment_offer', ['label' => $wsOffer['label'], 'price' => WsFormat::money($wsOffer['price']), 'percent' => $wsOffer['percent']]) }}
            </span>
        @endif
    </div>
@endif
