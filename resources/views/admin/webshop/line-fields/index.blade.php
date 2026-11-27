@extends('admin.layouts.layout')
@section('title', 'Termékmezők')

@section('content')
    <div class="container mt-lg-4 mt-3 mb-150">
        @include('admin.webshop.partials.alerts')

        <div class="row">
            <div class="col-lg-12">
                <h2 class="header-box my-2"><i class="fa-solid fa-pen-to-square"></i> Termékmezők</h2>
                <p class="text-muted fs-14 mb-0">
                    A vásárló a kosárba tételkor tölti ki őket, és a rendelésen tételenként látszanak — pl. „Felirat a tortára”
                    vagy „Új ballon / csere” felárral. Kötelező mezős termék a terméklistából nem tehető kosárba, a gomb a termékoldalra visz.
                </p>
            </div>
        </div>

        <div class="row mt-3 mb-2">
            <div class="col-lg-12 text-center">
                <a href="{{ route('admin.webshop.products.index') }}" class="btn btn-outline-secondary fs-18 font-weight-bold mr-2">
                    <i class="fa-solid fa-arrow-left"></i> Termékek
                </a>
                <a href="{{ route('admin.webshop.line-fields.create') }}" class="btn btn-primary fs-18 font-weight-bold">
                    <i class="fa fa-plus"></i> Új termékmező
                </a>
            </div>
        </div>

        <div class="content-box table-responsive mb-3">
            <table class="table table-hover">
                <thead class="thead-dark">
                <tr>
                    <th style="width:40px"><i class="fa fa-arrows-alt"></i></th>
                    <th>Címke</th>
                    <th>Típus</th>
                    <th>Kötelező</th>
                    <th>Mely termékeken</th>
                    <th>Aktív</th>
                    <th><i class="fa fa-pen"></i></th>
                </tr>
                </thead>
                <tbody id="sortable-list">
                @forelse($lineFields as $lineField)
                    <tr>
                        <td class="ws-drag-handle"><i class="fa fa-grip-vertical text-muted"></i>
                            <input type="hidden" class="js-sort-id" value="{{ $lineField->id }}">
                        </td>
                        <td class="font-weight-bold">{{ $lineField->label }}</td>
                        <td>
                            <span class="badge badge-info">{{ \Weboldalnet\WebshopAiDefault\Models\WebshopLineField::TYPES[$lineField->type] ?? $lineField->type }}</span>
                            @if($lineField->type === \Weboldalnet\WebshopAiDefault\Models\WebshopLineField::TYPE_SELECT)
                                <span class="text-muted fs-14">{{ $lineField->options_count }} opció</span>
                            @endif
                        </td>
                        <td>@if($lineField->is_required)<span class="badge badge-warning">Igen</span>@else<span class="badge badge-secondary">Nem</span>@endif</td>
                        <td class="fs-14">
                            @switch($lineField->applies_to)
                                @case(\Weboldalnet\WebshopAiDefault\Models\WebshopLineField::APPLIES_CATEGORIES)
                                    {{ collect($lineField->category_ids)->map(fn ($id) => $categoryNames[$id] ?? '#' . $id)->implode(', ') }}
                                    @break
                                @case(\Weboldalnet\WebshopAiDefault\Models\WebshopLineField::APPLIES_PRODUCTS)
                                    {{ count((array) $lineField->product_ids) }} kiválasztott termék
                                    @break
                                @default
                                    Minden termék
                            @endswitch
                        </td>
                        <td>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input js-toggle-active" id="active{{ $lineField->id }}" data-id="{{ $lineField->id }}" data-url="{{ route('admin.webshop.line-fields.toggle-active') }}" @if($lineField->is_active) checked @endif>
                                <label class="custom-control-label" for="active{{ $lineField->id }}"></label>
                            </div>
                        </td>
                        <td class="ws-nowrap">
                            <a href="{{ route('admin.webshop.line-fields.edit', $lineField) }}" class="btn btn-sm btn-primary"><i class="fa fa-pen"></i></a>
                            <button type="button" class="btn btn-sm btn-danger js-delete-btn" data-url="{{ route('admin.webshop.line-fields.destroy', $lineField) }}"><i class="fa fa-trash-alt"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Még nincs termékmező.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('admin.webshop.modals.delete-confirm')
    <link rel="stylesheet" href="/packages/webshop/admin/css/webshop-admin.css">
    <script src="/packages/webshop/admin/js/webshop-admin.js"></script>
    <script>
        WebshopAdmin.initSortable('#sortable-list', '{{ route("admin.webshop.line-fields.sort") }}');
        WebshopAdmin.initToggleActive();
        WebshopAdmin.initDeleteConfirm();
    </script>
@endsection
