{{-- Termékoldal › fülek: leírás, kötelező információk, vélemények, dokumentumok (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
<!-- Tab-page rész -->
<div class="row mt-4">
    <div class="col-lg-12">
        <div class="card shadow-sm border-0">
            {{-- Kötelező termékinformációk (GPSR, élelmiszer, CLP …): a vásárlás előtt elérhetőnek kell lenniük --}}
            @php($wsLegalHasInfo = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopProductLegalInfoService::hasInfo($product))
            <div class="card-header bg-white p-0">
                <ul class="nav nav-tabs ws-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active px-4 py-2 font-weight-bold fs-20" id="desc-tab" data-toggle="tab" href="#desc" role="tab">{{ __('webshop::product.tabs.description') }}</a>
                    </li>
                    @if($wsLegalHasInfo)
                        <li class="nav-item">
                            <a class="nav-link px-4 py-2 font-weight-bold fs-20" id="legal-info-tab" data-toggle="tab" href="#legal-info" role="tab">{{ __('webshop::product.tabs.legal_info') }}</a>
                        </li>
                    @endif
                    {{-- A Vélemények fül GOMBJA. A tartalma (tab-pane) korábban is
                         kirenderelődött, de gomb nélkül semmi nem tudta aktiválni,
                         így a vélemények szekció elérhetetlen volt. --}}
                    @if(($ws['site_product_reviews_enabled'] ?? 'false') === 'true')
                        <li class="nav-item">
                            <a class="nav-link px-4 py-2 font-weight-bold fs-20" id="reviews-tab" data-toggle="tab" href="#reviews" role="tab">
                                {{ __('webshop::product.tabs.reviews') }}
                                @php($wsReviewCount = $product->reviews()->active()->count())
                                @if($wsReviewCount)
                                    <span class="badge badge-secondary ml-1">{{ $wsReviewCount }}</span>
                                @endif
                            </a>
                        </li>
                    @endif

                    @if(($ws['product_document_upload_enabled'] ?? 'false') === 'true' && $product->productDocuments->isNotEmpty())
                        <li class="nav-item">
                            <a class="nav-link px-4 py-2 font-weight-bold fs-20" id="docs-tab" data-toggle="tab" href="#docs" role="tab">{{ __('webshop::product.tabs.documents') }}</a>
                        </li>
                    @endif
                </ul>
            </div>
            <div class="card-body tab-content p-4">
                <div class="tab-pane fade show active" id="desc" role="tabpanel">
                    {!! $product->description !!}
                </div>
                @if($wsLegalHasInfo)
                    <div class="tab-pane fade" id="legal-info" role="tabpanel">
                        @include('site.webshop.products.partials.legal-info')
                    </div>
                @endif
                @if(($ws['site_product_reviews_enabled'] ?? 'false') === 'true')
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        @include('site.webshop.products.partials.reviews')
                    </div>
                @endif
                @if(($ws['product_document_upload_enabled'] ?? 'false') === 'true' && $product->productDocuments->isNotEmpty())
                    <div class="tab-pane fade" id="docs" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ __('webshop::product.tabs.document_name') }}</th>
                                        <th style="width: 150px"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($product->productDocuments as $doc)
                                        <tr>
                                            <td class="align-middle fw-600 fs-18">{{ $doc->name }}</td>
                                            <td class="text-center">
                                                <a href="{{ $doc->type === 'link' ? $doc->url : $doc->file_path }}" target="_blank" class="btn btn-primary btn-sm">
                                                    {{ __('webshop::common.open') }} <i class="fa fa-external-link-alt ml-1"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
