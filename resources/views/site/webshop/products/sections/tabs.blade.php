{{-- Termékoldal › fülek (2026-11-27: szakasz, WebshopProductPage). A fülek regiszterből jönnek (WebshopProductPage::tabs —
     beépített: Leírás, Termékinformációk, Vélemények, Dokumentumok; a projekt és a modulok saját fület tehetnek mellé,
     cserélhetnek vagy kivehetnek, ennek a nézetnek a lemásolása nélkül). A termékoldal összes változóját látja. --}}
@php($wsTabs = \Weboldalnet\WebshopAiDefault\Catalog\WebshopProductPage::tabs($product))
@if($wsTabs)
<!-- Tab-page rész -->
<div class="row mt-4">
    <div class="col-lg-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white p-0">
                <ul class="nav nav-tabs ws-tabs" role="tablist">
                    @foreach($wsTabs as $wsTab)
                        <li class="nav-item">
                            <a class="nav-link{{ $loop->first ? ' active' : '' }} px-4 py-2 font-weight-bold fs-20" id="{{ $wsTab['key'] }}-tab" data-toggle="tab" href="#{{ $wsTab['key'] }}" role="tab">
                                {{ $wsTab['label'] }}
                                @if($wsTab['badge'] !== null)
                                    <span class="badge badge-secondary ml-1">{{ $wsTab['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body tab-content p-4">
                @foreach($wsTabs as $wsTab)
                    <div class="tab-pane fade{{ $loop->first ? ' show active' : '' }}" id="{{ $wsTab['key'] }}" role="tabpanel">
                        @include($wsTab['view'])
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif
