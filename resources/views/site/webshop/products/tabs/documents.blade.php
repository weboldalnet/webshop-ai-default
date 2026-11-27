{{-- Termékoldal › „Dokumentumok” fül (beépített fül: docs; bekapcsolt dokumentum-feltöltésnél, ha van dokumentum). --}}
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
