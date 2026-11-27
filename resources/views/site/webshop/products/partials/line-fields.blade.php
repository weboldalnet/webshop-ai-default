{{--
    Soronkénti termékmezők a termékoldal vásárlási részén (2026-11-27): a vásárló a kosárba tételkor tölti ki őket
    (pl. „Felirat a tortára”). A Kosárba gomb a `.js-line-fields` mezőit is elküldi (webshop-site.js); hiba esetén
    a mező alatti `.js-line-field-error` mutatja az üzenetet. A `.js-line-fields` egyben a termékoldal jelölője
    (`line_fields_page=1`): enélkül a szerver kártyás kérésnek venné, és a termékoldalra irányítana.
--}}
@php($wsLineFieldService = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopLineFieldService::class)
@php($wsLineFields = $wsLineFieldService::fieldsFor($product))
@if($wsLineFields->isNotEmpty())
    <div class="ws-line-fields js-line-fields mb-4">
        @foreach($wsLineFields as $wsLineField)
            @php($wsLineFieldId = 'ws-line-field-' . $wsLineField->id)
            <div class="form-group js-line-field" data-field-id="{{ $wsLineField->id }}">
                @if($wsLineField->type === 'checkbox')
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="{{ $wsLineFieldId }}" name="line_options[{{ $wsLineField->id }}]" value="1">
                        <label class="custom-control-label" for="{{ $wsLineFieldId }}">
                            {{ $wsLineField->label }}
                            @if($wsDelta = $wsLineFieldService::priceDeltaLabel((float) $wsLineField->price_delta))
                                <span class="text-muted">({{ $wsDelta }})</span>
                            @endif
                        </label>
                    </div>
                @else
                    <label class="font-weight-bold" @if($wsLineField->type === 'text') for="{{ $wsLineFieldId }}" @endif>
                        {{ $wsLineField->label }}
                        @unless($wsLineField->is_required)
                            <span class="font-weight-normal text-muted">({{ __('webshop::product.line_fields.optional') }})</span>
                        @endunless
                    </label>
                    @if($wsLineField->type === 'select')
                        <div class="ws-line-choices">
                            @foreach($wsLineField->options as $wsLineOption)
                                <div class="custom-control custom-radio">
                                    <input type="radio" class="custom-control-input" id="{{ $wsLineFieldId }}-{{ $wsLineOption->id }}"
                                           name="line_options[{{ $wsLineField->id }}]" value="{{ $wsLineOption->id }}">
                                    <label class="custom-control-label" for="{{ $wsLineFieldId }}-{{ $wsLineOption->id }}">
                                        {{ $wsLineOption->label }}
                                        @if($wsDelta = $wsLineFieldService::priceDeltaLabel((float) $wsLineOption->price_delta))
                                            <span class="text-muted">({{ $wsDelta }})</span>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <input type="text" class="form-control" id="{{ $wsLineFieldId }}" name="line_options[{{ $wsLineField->id }}]"
                               @if($wsLineField->max_length) maxlength="{{ $wsLineField->max_length }}" @endif
                               @if($wsLineField->placeholder) placeholder="{{ $wsLineField->placeholder }}" @endif>
                    @endif
                @endif
                {{-- a hibát a JS osztálycserével mutatja (d-block): a `hidden` attribútumot a Bootstrap d-block !important-ja felülírná --}}
                <div class="invalid-feedback js-line-field-error"></div>
                @if($wsLineField->help)
                    <span class="text-muted fs-14">{{ $wsLineField->help }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
