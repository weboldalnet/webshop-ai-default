{{-- A séma szám-, szöveg- vagy választómezője; a súgó az input alatt ($wsEntry, $wsValue). --}}
@if($wsEntry['type'] === 'select')
    <select class="form-control form-control-sm" id="{{ $wsEntry['key'] }}" name="{{ $wsEntry['key'] }}">
        @foreach($wsEntry['options'] as $wsOptionValue => $wsOptionLabel)
            <option value="{{ $wsOptionValue }}" @if((string) $wsValue === (string) $wsOptionValue) selected @endif>{{ $wsOptionLabel }}</option>
        @endforeach
    </select>
@else
    <input type="{{ $wsEntry['type'] === 'number' ? 'number' : 'text' }}" class="form-control form-control-sm"
           id="{{ $wsEntry['key'] }}" name="{{ $wsEntry['key'] }}" value="{{ $wsValue }}" @if($wsEntry['type'] === 'number') min="0" @endif>
@endif
@if($wsEntry['hint'])
    <span class="text-muted fs-14 d-block">{{ $wsEntry['hint'] }}</span>
@endif
