@php
    /*
     * TERMÉKMEZŐ ŰRLAPJA (2026-11-27). A típus dönti el, mely beállítások látszanak (szöveg: hossz és helyőrző;
     * választó: opciók felárral; jelölő: felár); a hatókör a kategóriák vagy a termékek listáját nyitja.
     */
    $wsLf = \Weboldalnet\WebshopAiDefault\Models\WebshopLineField::class;

    $isEdit = isset($lineField) && $lineField;
    $wsType = old('type', $isEdit ? $lineField->type : $wsLf::TYPE_TEXT);
    $wsAppliesTo = old('applies_to', $isEdit ? $lineField->applies_to : $wsLf::APPLIES_ALL);
    $wsCategoryIds = array_map('intval', (array) old('category_ids', $isEdit ? (array) $lineField->category_ids : []));
    $wsProductIds = array_map('intval', (array) old('product_ids', $isEdit ? (array) $lineField->product_ids : []));
    $wsOptions = old('options', $isEdit
        ? $lineField->options->map(fn ($option) => ['id' => $option->id, 'label' => $option->label, 'price_delta' => (float) $option->price_delta])->all()
        : [['id' => null, 'label' => '', 'price_delta' => 0]]);
    $wsTypeHints = [
        $wsLf::TYPE_TEXT => 'A vásárló szöveget ír be, pl. a tortára kért feliratot.',
        $wsLf::TYPE_SELECT => 'A vásárló a felsorolt lehetőségek közül választ egyet; mindegyiknek lehet felára.',
        $wsLf::TYPE_CHECKBOX => 'A vásárló bepipálhatja, pl. ajándékcsomagolás; a bepipálásnak lehet felára.',
    ];

    // a kategóriák fába rendezve, behúzással
    $wsCategoryTree = [];
    $wsChildren = $categories->groupBy(fn ($category) => (int) $category->parent_id);
    $wsWalk = function (int $parentId, int $depth) use (&$wsWalk, &$wsCategoryTree, $wsChildren) {
        foreach ($wsChildren->get($parentId, collect()) as $category) {
            $wsCategoryTree[] = ['category' => $category, 'depth' => $depth];
            $wsWalk((int) $category->id, $depth + 1);
        }
    };
    $wsWalk(0, 0);
@endphp

<div class="ws-card">
    <header class="ws-card-head">
        <span class="ws-card-icon"><i class="fa-solid fa-pen-to-square"></i></span>
        <div class="ws-card-heading"><h3 class="ws-card-title">Alapadatok</h3></div>
    </header>

    <div class="form-group">
        <label for="label">Címke <span class="ws-req">*</span></label>
        <input type="text" class="form-control" id="label" name="label" value="{{ old('label', $isEdit ? $lineField->label : '') }}" required>
        <span class="ws-hint">A termékoldalon a mező fölött áll, és a rendelésen is ezzel a névvel látszik, pl. Felirat a tortára.</span>
    </div>

    <div class="form-row">
        <div class="form-group col-md-7">
            <label for="type">Típus <span class="ws-req">*</span></label>
            <select class="form-control js-line-field-type" id="type" name="type" required>
                @foreach($wsLf::TYPES as $wsTypeKey => $wsTypeLabel)
                    <option value="{{ $wsTypeKey }}" @if($wsType === $wsTypeKey) selected @endif>{{ $wsTypeLabel }}</option>
                @endforeach
            </select>
            @foreach($wsTypeHints as $wsTypeKey => $wsHint)
                <span class="ws-hint js-type-hint" data-type="{{ $wsTypeKey }}" @if($wsType !== $wsTypeKey) style="display:none" @endif>{{ $wsHint }}</span>
            @endforeach
        </div>
        <div class="form-group col-md-5 d-flex align-items-center">
            <div class="custom-control custom-switch mt-md-4">
                <input type="checkbox" class="custom-control-input" id="is_required" name="is_required" value="1"
                       @if(old('is_required', $isEdit ? $lineField->is_required : false)) checked @endif>
                <label class="custom-control-label" for="is_required">Kötelező kitölteni</label>
            </div>
        </div>
    </div>

    <div class="form-row js-type-section" data-type="{{ $wsLf::TYPE_TEXT }}" @if($wsType !== $wsLf::TYPE_TEXT) style="display:none" @endif>
        <div class="form-group col-md-4">
            <label for="max_length">Max. hossz</label>
            <input type="number" min="1" max="1000" class="form-control" id="max_length" name="max_length" value="{{ old('max_length', $isEdit ? $lineField->max_length : '') }}">
            <span class="ws-hint">Karakterben; üresen nincs korlát. Pl. 30.</span>
        </div>
        <div class="form-group col-md-8">
            <label for="placeholder">Helyőrző szöveg</label>
            <input type="text" class="form-control" id="placeholder" name="placeholder" value="{{ old('placeholder', $isEdit ? $lineField->placeholder : '') }}">
            <span class="ws-hint">Halványan a mezőben áll, amíg üres, pl. Boldog születésnapot, Anna!</span>
        </div>
    </div>

    <div class="form-row js-type-section" data-type="{{ $wsLf::TYPE_CHECKBOX }}" @if($wsType !== $wsLf::TYPE_CHECKBOX) style="display:none" @endif>
        <div class="form-group col-md-4">
            <label for="price_delta">Felár</label>
            <div class="input-group">
                <input type="number" step="1" class="form-control" id="price_delta" name="price_delta" value="{{ old('price_delta', $isEdit ? (float) $lineField->price_delta : 0) }}">
                <div class="input-group-append"><span class="input-group-text">Ft</span></div>
            </div>
            <span class="ws-hint">Bruttó, darabonként; 0 = ingyenes.</span>
        </div>
    </div>

    <div class="form-group mb-0">
        <label for="help">Súgó a vásárlónak</label>
        <textarea class="form-control" id="help" name="help" rows="2">{{ old('help', $isEdit ? $lineField->help : '') }}</textarea>
        <span class="ws-hint">A mező alatt jelenik meg, pl. „A feliratot csokoládéval írjuk a torta tetejére.”</span>
    </div>
</div>

{{-- Választó opciói --}}
<div class="ws-card js-type-section" data-type="{{ $wsLf::TYPE_SELECT }}" @if($wsType !== $wsLf::TYPE_SELECT) style="display:none" @endif>
    <header class="ws-card-head">
        <span class="ws-card-icon"><i class="fa-solid fa-list-ul"></i></span>
        <div class="ws-card-heading">
            <h3 class="ws-card-title">Opciók</h3>
            <span class="ws-card-lead">A vásárló ezek közül választ egyet. A felár a termék árához adódik (negatív is lehet).</span>
        </div>
    </header>

    <div class="js-option-rows">
        @foreach(array_values($wsOptions) as $wsIndex => $wsOption)
            <div class="form-row align-items-start js-option-row">
                <input type="hidden" name="options[{{ $wsIndex }}][id]" value="{{ $wsOption['id'] ?? '' }}">
                <div class="form-group col-7">
                    <input type="text" class="form-control" name="options[{{ $wsIndex }}][label]" value="{{ $wsOption['label'] ?? '' }}" placeholder="pl. Új ballon">
                </div>
                <div class="form-group col-4">
                    <div class="input-group">
                        <input type="number" step="1" class="form-control" name="options[{{ $wsIndex }}][price_delta]" value="{{ (float) ($wsOption['price_delta'] ?? 0) }}">
                        <div class="input-group-append"><span class="input-group-text">Ft</span></div>
                    </div>
                </div>
                <div class="form-group col-1 text-right">
                    <button type="button" class="btn btn-outline-danger js-option-remove" title="Opció törlése"><i class="fa fa-trash-alt"></i></button>
                </div>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-outline-primary js-option-add"><i class="fa fa-plus"></i> Opció</button>
</div>

{{-- Hatókör --}}
<div class="ws-card">
    <header class="ws-card-head">
        <span class="ws-card-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
        <div class="ws-card-heading">
            <h3 class="ws-card-title">Mely termékeken</h3>
            <span class="ws-card-lead">A kategóriához rendelt mező az alkategóriái termékein is megjelenik.</span>
        </div>
    </header>

    @foreach([$wsLf::APPLIES_ALL => 'Minden terméken', $wsLf::APPLIES_CATEGORIES => 'A kiválasztott kategóriákban', $wsLf::APPLIES_PRODUCTS => 'A kiválasztott termékeken'] as $wsScope => $wsScopeLabel)
        <div class="custom-control custom-radio">
            <input type="radio" class="custom-control-input js-applies-to" id="applies_{{ $wsScope }}" name="applies_to" value="{{ $wsScope }}" @if($wsAppliesTo === $wsScope) checked @endif>
            <label class="custom-control-label" for="applies_{{ $wsScope }}">{{ $wsScopeLabel }}</label>
        </div>
    @endforeach

    <div class="mt-3 js-scope-section" data-scope="{{ $wsLf::APPLIES_CATEGORIES }}" @if($wsAppliesTo !== $wsLf::APPLIES_CATEGORIES) style="display:none" @endif>
        <div class="ws-check-list" style="max-height: 320px; overflow-y: auto">
            @foreach($wsCategoryTree as $wsNode)
                <div class="custom-control custom-checkbox" style="margin-left: {{ $wsNode['depth'] * 22 }}px">
                    <input type="checkbox" class="custom-control-input" id="category_{{ $wsNode['category']->id }}" name="category_ids[]" value="{{ $wsNode['category']->id }}"
                           @if(in_array((int) $wsNode['category']->id, $wsCategoryIds, true)) checked @endif>
                    <label class="custom-control-label" for="category_{{ $wsNode['category']->id }}">{{ $wsNode['category']->name_singular }}</label>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-3 js-scope-section" data-scope="{{ $wsLf::APPLIES_PRODUCTS }}" @if($wsAppliesTo !== $wsLf::APPLIES_PRODUCTS) style="display:none" @endif>
        <input type="search" class="form-control mb-2 js-product-search" placeholder="Keresés a termékek között…">
        <select multiple class="form-control js-product-select" name="product_ids[]" size="10">
            @foreach($products as $wsProduct)
                <option value="{{ $wsProduct->id }}" @if(in_array((int) $wsProduct->id, $wsProductIds, true)) selected @endif>{{ $wsProduct->name }}@if($wsProduct->sku) ({{ $wsProduct->sku }})@endif</option>
            @endforeach
        </select>
        <span class="ws-hint">Több termék a Ctrl (Mac-en Cmd) nyomva tartásával jelölhető ki.</span>
    </div>
</div>

<template id="ws-option-row-template">
    <div class="form-row align-items-start js-option-row">
        <input type="hidden" name="options[__i__][id]" value="">
        <div class="form-group col-7">
            <input type="text" class="form-control" name="options[__i__][label]" value="" placeholder="pl. Csere ballon">
        </div>
        <div class="form-group col-4">
            <div class="input-group">
                <input type="number" step="1" class="form-control" name="options[__i__][price_delta]" value="0">
                <div class="input-group-append"><span class="input-group-text">Ft</span></div>
            </div>
        </div>
        <div class="form-group col-1 text-right">
            <button type="button" class="btn btn-outline-danger js-option-remove" title="Opció törlése"><i class="fa fa-trash-alt"></i></button>
        </div>
    </div>
</template>

<script>
    (function () {
        // a típus szerinti beállítások és súgó
        $(document).on('change', '.js-line-field-type', function () {
            var type = $(this).val();
            $('.js-type-section').each(function () { $(this).toggle($(this).data('type') === type); });
            $('.js-type-hint').each(function () { $(this).toggle($(this).data('type') === type); });
        });

        // hatókör: a kategóriák vagy a termékek listája
        $(document).on('change', '.js-applies-to', function () {
            var scope = $('.js-applies-to:checked').val();
            $('.js-scope-section').each(function () { $(this).toggle($(this).data('scope') === scope); });
        });

        // opció hozzáadása / törlése (a sorszám egyedi marad, a mentés a sorrendet a listából veszi)
        var optionIndex = $('.js-option-row').length;
        $(document).on('click', '.js-option-add', function () {
            var html = $('#ws-option-row-template').html().replace(/__i__/g, optionIndex++);
            $('.js-option-rows').append(html);
        });
        $(document).on('click', '.js-option-remove', function () {
            $(this).closest('.js-option-row').remove();
        });

        // termékkereső: a nem illő termékek elrejtése (a kijelöltek megmaradnak)
        $(document).on('input', '.js-product-search', function () {
            var term = $(this).val().toLowerCase();
            $('.js-product-select option').each(function () {
                $(this).toggle(!term || $(this).text().toLowerCase().indexOf(term) !== -1 || this.selected);
            });
        });
    })();
</script>
