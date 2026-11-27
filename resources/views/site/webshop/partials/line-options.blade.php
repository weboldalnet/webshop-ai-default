{{--
    Egy kosársor / rendeléstétel kitöltött termékmezői (2026-11-27), a terméknév alatt.
    $wsLineOptions: a pillanatkép tömbje (WebshopLineFieldService) — üres tömbnél semmit nem rajzol.
--}}
@if(!empty($wsLineOptions))
    <div class="ws-line-options fs-14 text-muted">
        @foreach($wsLineOptions as $wsLineOption)
            <div>
                @if(($wsLineOption['type'] ?? null) === 'checkbox')
                    {{ $wsLineOption['label'] ?? '' }}
                @else
                    {{ $wsLineOption['label'] ?? '' }}: <span class="text-body">{{ $wsLineOption['display'] ?? '' }}</span>
                @endif
                @if($wsDelta = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopLineFieldService::priceDeltaLabel((float) ($wsLineOption['price_delta'] ?? 0)))
                    ({{ $wsDelta }})
                @endif
            </div>
        @endforeach
    </div>
@endif
