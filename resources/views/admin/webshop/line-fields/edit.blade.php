@extends('admin.layouts.layout')
@section('title', 'Termékmező szerkesztése')

@section('content')
    <div class="container-fluid ws-editor mt-3 mb-150" style="max-width: 900px">
        @include('admin.webshop.partials.alerts')
        @include('admin.webshop.partials.form-errors')

        <div class="ws-editor-head">
            <div>
                <span class="ws-editor-kicker">Termékmező</span>
                <h2 class="ws-editor-title mb-0">{{ $lineField->label }}</h2>
            </div>
            <div class="ws-editor-head-actions">
                <a href="{{ route('admin.webshop.line-fields.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left"></i> Termékmezők
                </a>
            </div>
        </div>

        @include('admin.webshop.translations.partials.record-bar', ['type' => 'line_field', 'record' => $lineField])

        <form method="POST" action="{{ route('admin.webshop.line-fields.update', $lineField) }}">
            @csrf @method('PUT')
            @include('admin.webshop.line-fields.form')

            <div class="admin-save-box">
                <div class="admin-save-btn-container mx-auto">
                    <button type="submit" class="btn btn-primary fs-18 fw-600"><i class="fa fa-save"></i> Mentés</button>
                    <a href="{{ route('admin.webshop.line-fields.index') }}" class="btn btn-secondary fs-18">Vissza</a>
                </div>
            </div>
        </form>
    </div>
    <link rel="stylesheet" href="/packages/webshop/admin/css/webshop-admin.css">
@endsection
