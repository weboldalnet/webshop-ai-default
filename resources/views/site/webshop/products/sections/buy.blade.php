{{-- Termékoldal › vásárlás: ár, készlet, termékmezők, mennyiség, kosár; a beszúrási pontok: buy.after_price, buy.before_actions, buy.after_actions (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
@php($wsSelling = \Weboldalnet\WebshopAiDefault\Support\WebshopShopMode::selling())
<div class="card shadow-sm bg-light">
    <div class="card-body d-flex flex-column">
        <h4 class="font-weight-bold mb-4 border-bottom pb-2 text-primary">{{ $wsSelling ? __('webshop::product.show.buy') : __('webshop::product.show.showcase') }}</h4>

        @include('site.webshop.partials.product-price', [
            'product' => $product,
            'priceWrapClass' => 'mb-4',
            'showPriceNote' => true,
            'showPaymentOffer' => true,
        ])

        {{-- beszúrási pont: pl. az átvételi modul „Legkorábbi átvétel” doboza --}}
        @include('site.webshop.products.partials.slot', ['wsSlot' => 'buy.after_price'])

        {{-- Készlet-állapot.

             A $wsStock null, ha a termék korlátlan (nincs
             készletkezelés, vagy a terméken nincs bekapcsolva) –
             ilyenkor semmit nem írunk ki, hogy a nem készletezett
             boltok látképe ne változzon. --}}
        @php($wsStock = $wsStock ?? \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopStockService::available($product))

        @if($wsStock !== null)
            <div class="ws-product-stock mb-3">
                @if($wsStock <= 0)
                    <span class="badge badge-danger px-3 py-2 fs-14">
                        <i class="fa fa-circle-xmark mr-1"></i> {{ __('webshop::product.stock.out_of_stock') }}
                    </span>
                @elseif($wsStock <= 5)
                    <span class="badge badge-warning px-3 py-2 fs-14">
                        <i class="fa fa-triangle-exclamation mr-1"></i>
                        {{ trans_choice('webshop::product.stock.last_items', $wsStock, ['count' => $wsStock]) }}
                    </span>
                @else
                    <span class="badge badge-success px-3 py-2 fs-14">
                        <i class="fa fa-circle-check mr-1"></i> {{ __('webshop::product.stock.in_stock') }}
                    </span>
                @endif
            </div>
        @endif

        {{-- bemutató módban (HB 3) nincs termékmező, mennyiség, kosár és összehasonlítás --}}
        @if($wsSelling)
        {{-- soronkénti termékmezők, pl. felirat a tortára (a Kosárba gomb ezeket is elküldi) --}}
        @include('site.webshop.products.partials.line-fields', ['product' => $product])

        @if($wsStock === null || $wsStock > 0)
            <div class="form-group mb-4">
                <label for="quantity" class="font-weight-bold">{{ __('webshop::product.actions.quantity') }}</label>
                <select id="quantity" class="form-control form-control w-100 js-quantity-select">
                    {{-- Legfeljebb annyi választható, amennyi raktáron van --}}
                    @php($wsMaxQuantity = $wsStock === null ? 10 : min(10, $wsStock))
                    @for($i = 1; $i <= $wsMaxQuantity; $i++)
                        <option value="{{ $i }}">{{ trans_choice('webshop::product.actions.quantity_option', $i, ['count' => $i]) }}</option>
                    @endfor
                </select>
            </div>
        @endif

        @include('site.webshop.products.partials.slot', ['wsSlot' => 'buy.before_actions'])

        <div class="mt-auto">
            @if($wsStock !== null && $wsStock <= 0)
                <button type="button" class="btn btn-secondary btn-lg btn-block font-weight-bold py-3 mb-2" disabled>
                    <i class="fa fa-circle-xmark mr-2"></i> {{ __('webshop::product.actions.unavailable') }}
                </button>
            @else
                <button type="button" class="btn btn-primary btn-lg btn-block font-weight-bold py-3 mb-2 js-add-to-cart" data-id="{{ $product->id }}" data-with-qty="true">
                    <i class="fa fa-shopping-cart mr-2"></i> {{ __('webshop::product.actions.add_to_cart_long') }}
                </button>
            @endif

            @if(($ws['site_product_compare_enabled'] ?? 'false') === 'true')
                <button type="button" class="btn btn-outline-info btn-block js-add-to-compare" data-id="{{ $product->id }}">
                    <i class="fa fa-scale-balanced mr-2"></i> {{ __('webshop::product.actions.compare') }}
                </button>
            @endif

            @include('site.webshop.products.partials.slot', ['wsSlot' => 'buy.after_actions'])
        </div>
        @endif
    </div>
</div>

@if(($ws['product_variations_enabled'] ?? 'false') === 'true')
    @include('site.webshop.products.partials.variations')
@endif
