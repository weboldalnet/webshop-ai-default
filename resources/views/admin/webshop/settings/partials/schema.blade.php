{{--
    A beállítás-séma mezői egy fülön (Settings\WebshopSettingsSchema, 2026-11-27). $wsSchemaTab: a fül kulcsa.
    A `schema_present[fül]` jelölő mondja meg a mentésnek, hogy ennek a fülnek a kapcsolói az űrlapon voltak.
--}}
@php
    $wsSchemaEntries = \Weboldalnet\WebshopAiDefault\Settings\WebshopSettingsSchema::forTab($wsSchemaTab);
    $wsSchemaValue = fn (array $entry) => $ws[$entry['key']] ?? \Weboldalnet\WebshopAiDefault\Settings\WebshopSettingsSchema::defaultValue($entry['key']);
    $wsSchemaChildren = collect($wsSchemaEntries)->whereNotNull('parent')->groupBy('parent');
@endphp
@if($wsSchemaEntries)
    <input type="hidden" name="schema_present[{{ $wsSchemaTab }}]" value="1">
    <div class="ws-card">
        <header class="ws-card-head">
            <span class="ws-card-icon"><i class="fa-solid fa-puzzle-piece"></i></span>
            <div class="ws-card-heading">
                <h3 class="ws-card-title">További beállítások</h3>
                <span class="ws-card-lead">Bekapcsolható funkciók és a modulok beállításai.</span>
            </div>
        </header>
        <div class="ws-toggle-grid">
            @foreach($wsSchemaEntries as $wsEntry)
                @continue($wsEntry['parent'])
                @php($wsOnValue = $wsSchemaValue($wsEntry) === 'true')
                <div class="ws-toggle-tile @if($wsEntry['type'] === 'toggle' && $wsOnValue) is-on @endif">
                    @if($wsEntry['type'] === 'toggle')
                        @include('admin.webshop.settings.partials.toggle', [
                            'name' => $wsEntry['key'], 'label' => $wsEntry['label'], 'icon' => $wsEntry['icon'] ?? 'fa-toggle-on',
                            'hint' => e((string) $wsEntry['hint']), 'checked' => $wsOnValue,
                        ])
                    @else
                        <div class="form-group mb-0">
                            <label for="{{ $wsEntry['key'] }}" class="font-weight-bold">{{ $wsEntry['label'] }}</label>
                            @include('admin.webshop.settings.partials.schema-input', ['wsEntry' => $wsEntry, 'wsValue' => $wsSchemaValue($wsEntry)])
                        </div>
                    @endif

                    @foreach($wsSchemaChildren->get($wsEntry['key'], collect()) as $wsChild)
                        <div class="mt-2" data-ws-show-when="#{{ $wsEntry['key'] }}">
                            @if($wsChild['type'] === 'toggle')
                                @include('admin.webshop.settings.partials.toggle', [
                                    'name' => $wsChild['key'], 'label' => $wsChild['label'], 'sub' => true,
                                    'hint' => e((string) $wsChild['hint']), 'checked' => $wsSchemaValue($wsChild) === 'true',
                                ])
                            @else
                                <label for="{{ $wsChild['key'] }}" class="fs-14 font-weight-bold mb-1">{{ $wsChild['label'] }}</label>
                                @include('admin.webshop.settings.partials.schema-input', ['wsEntry' => $wsChild, 'wsValue' => $wsSchemaValue($wsChild)])
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif
