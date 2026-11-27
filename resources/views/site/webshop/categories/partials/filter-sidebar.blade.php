<div class="ws-filter-box card mb-lg-4 mb-0">
    <div class="card-header bg-dark text-white font-weight-bold">
        <i class="fa fa-filter"></i> {{ __('webshop::catalog.filter.title') }}
    </div>
    <div class="card-body">
        @php
            /*
               Csak azok a szűrő-értékek jelennek meg, amelyek a kategória legalább egy AKTÍV
               termékén szerepelnek – a döntést a WebshopProductFilterService hozza meg.
               UGYANAZT használja a kategórialap is, hogy tudja, kell-e egyáltalán bal oldali
               szűrő-oszlop; ezért nem szabad ezt a logikát itt külön leírni.
            */
            $wsFilterGroups = $wsFilterGroups
                ?? \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopProductFilterService::getVisibleFilterGroups($category);
        @endphp
        <form id="ws-filter-form">
            @foreach($wsFilterGroups as $wsFilterGroup)
                @php
                    $pc = $wsFilterGroup['group'];
                    $visibleProperties = $wsFilterGroup['properties'];
                @endphp
                <div class="ws-filter-group mb-4">
                    <h6 class="font-weight-bold border-bottom pb-2">{{ $pc->name }} @if($pc->suffix)<small class="text-muted">({{ $pc->suffix }})</small>@endif</h6>

                    @if($pc->filter_type === 'number')
                        <div class="row no-gutters">
                            <div class="col-6 pr-1">
                                <input type="number" name="n[{{ $pc->id }}][min]" class="form-control form-control-sm js-filter-input" placeholder="{{ __('webshop::catalog.filter.min') }}" value="{{ request("n.{$pc->id}.min") }}">
                            </div>
                            <div class="col-6 pl-1">
                                <input type="number" name="n[{{ $pc->id }}][max]" class="form-control form-control-sm js-filter-input" placeholder="{{ __('webshop::catalog.filter.max') }}" value="{{ request("n.{$pc->id}.max") }}">
                            </div>
                        </div>
                    @else
                        @foreach($visibleProperties as $prop)
                            <div class="custom-control custom-{{ $pc->filter_type === 'radio' ? 'radio' : 'checkbox' }} mb-1">
                                <input type="{{ $pc->filter_type === 'radio' ? 'radio' : 'checkbox' }}"
                                       class="custom-control-input js-filter-input"
                                       id="f{{ $prop->id }}"
                                       name="f[{{ $pc->id }}]{{ $pc->filter_type === 'radio' ? '' : '[]' }}"
                                       value="{{ $prop->id }}"
                                       data-slug="{{ $prop->slug }}"
                                       @if(is_array(request("f.{$pc->id}")) ? in_array($prop->id, request("f.{$pc->id}")) : request("f.{$pc->id}") == $prop->id) checked @endif
                                >
                                <label class="custom-control-label" for="f{{ $prop->id }}">{{ $prop->name }}</label>
                            </div>
                        @endforeach
                    @endif
                </div>
            @endforeach

            {{-- saját szűrők (Catalog\WebshopCatalog, 2026-11-27): pl. ár, előrendelési idő --}}
            @foreach(\Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalog::listingFilters($category ?? null) as $wsCatalogFilter)
                @include($wsCatalogFilter->view())
            @endforeach

            <button type="button" class="btn btn-outline-danger btn-sm btn-block mt-3 js-filter-clear">
                <i class="fa fa-times"></i> {{ __('webshop::catalog.filter.clear') }}
            </button>
        </form>
    </div>
</div>
