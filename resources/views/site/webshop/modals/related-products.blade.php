<div class="modal fade ws-related-products-modal" id="relatedProductsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title fw-600"><i class="fa fa-check-circle mr-2"></i> {{ __('webshop::product.added_modal.title') }}</h5>
                <button type="button" class="btn btn-sm btn-light shadow-none lh-1" data-dismiss="modal" aria-label="Close">
                    <i class="fa fa-times fs-20"></i>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="py-2 px-3 bg-light border-bottom">
                    <p class="fw-600 fs-18 lh-12 mb-0">{{ __('webshop::product.added_modal.recommend') }}</p>
                </div>
                <div class="ws-related-products-scroll p-3" style="max-height: 500px; overflow-y: auto;">
                    @foreach($relatedProductsGrouped as $catId => $relProducts)
                        <div class="ws-related-category-group mb-2">
                            <h6 class="ws-related-category-title font-weight-bold text-muted text-uppercase mb-2 border-bottom pb-1">
                                {{ $relProducts->first()->category->name_plural ?? __('webshop::product.added_modal.other_products') }}
                            </h6>
                            <div class="row">
                                @foreach($relProducts as $rel)
                                    <div class="col-md-6 mb-lg-3 mb-2">
                                        <div class="ws-related-product-item d-flex align-items-center p-2 border rounded bg-white shadow-sm h-100">
                                            <div class="ws-related-product-thumb mr-3" style="width: 80px; height: 80px; flex-shrink: 0;">
                                                @if($rel->primary_image_thumb || $rel->primary_image)
                                                    <img src="{{ $rel->primary_image_thumb ?? $rel->primary_image }}" class="img-fluid rounded" style="width: 80px; height: 80px; object-fit: contain;">
                                                @else
                                                    <div class="bg-light d-flex align-items-center justify-content-center h-100 w-100 rounded">
                                                        <i class="fa fa-image text-muted opacity-25"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="ws-related-product-info flex-grow-1 min-w-0 pr-2 lh-12">
                                                <div class="ws-related-product-title fw-600 fs-14 mb-1 text-truncate" title="{{ $rel->name }}">{{ $rel->name }}</div>
                                                @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('admin_product_label_assignment_enabled') && $rel->label)
                                                    <div class="mb-1">
                                                        <span class="badge" style="background-color: {{ $rel->label->bg_color }}; color: {{ $rel->label->text_color }}; font-size: 0.7rem; padding: 0.2em 0.5em;">
                                                            {{ $rel->label->name }}
                                                        </span>
                                                    </div>
                                                @endif
                                                @if(\Weboldalnet\WebshopAiDefault\Support\WebshopPriceVisibility::visible($rel))
                                                    @include('site.webshop.partials.product-price', [
                                                        'product' => $rel,
                                                        'priceSize' => 'small',
                                                        'priceWrapClass' => 'ws-related-product-price text-primary font-weight-bold fs-14 mb-2',
                                                    ])
                                                @endif
                                                <button type="button" class="btn btn-sm btn-primary ws-related-product-cart js-add-to-cart" data-id="{{ $rel->id }}">
                                                    <i class="fa fa-shopping-cart mr-1"></i> {{ __('webshop::product.actions.add_to_cart') }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary fw-600" data-dismiss="modal">{{ __('webshop::product.added_modal.continue') }}</button>
                {{-- bekapcsolt kosároldalnál (DJ 8) a kosároldalra, különben a pénztárba --}}
                @php($wsToCartPage = ($ws['site_cart_page_enabled'] ?? 'false') === 'true')
                <a href="{{ $wsToCartPage ? WsUrl::route('site.webshop.cart.index') : WsUrl::route('site.webshop.checkout.index') }}" class="btn btn-success fw-600 px-4">
                    @if($wsToCartPage)
                        {{ __('webshop::cart.dropdown.view_cart') }}
                    @elseif(($ws['site_checkout_mode'] ?? 'order') === 'quote')
                        {{ __('webshop::product.added_modal.send_quote') }}
                    @else
                        {{ __('webshop::product.added_modal.place_order') }}
                    @endif
                    <i class="fa fa-chevron-right ml-2"></i>
                </a>
            </div>
        </div>
    </div>
</div>
