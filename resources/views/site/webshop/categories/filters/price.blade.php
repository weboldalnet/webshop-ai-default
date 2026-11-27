{{-- Ár-szűrő a szűrő-oszlopban (Catalog\Filters\PriceFilter, 2026-11-27): -tól / -ig, a fizetendő bruttó árra. --}}
<div class="ws-filter-group mb-4">
    <h6 class="font-weight-bold border-bottom pb-2">{{ __('webshop::catalog.filter.price') }} <small class="text-muted">({{ __('webshop::catalog.filter.price_unit') }})</small></h6>
    <div class="row no-gutters">
        <div class="col-6 pr-1">
            <input type="number" min="0" step="1" name="price_min" class="form-control form-control-sm js-filter-input"
                   placeholder="{{ __('webshop::catalog.filter.min') }}" value="{{ request('price_min') }}"
                   aria-label="{{ __('webshop::catalog.filter.price') }} – {{ __('webshop::catalog.filter.min') }}">
        </div>
        <div class="col-6 pl-1">
            <input type="number" min="0" step="1" name="price_max" class="form-control form-control-sm js-filter-input"
                   placeholder="{{ __('webshop::catalog.filter.max') }}" value="{{ request('price_max') }}"
                   aria-label="{{ __('webshop::catalog.filter.price') }} – {{ __('webshop::catalog.filter.max') }}">
        </div>
    </div>
</div>
