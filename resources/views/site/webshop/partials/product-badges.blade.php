{{--
    Termékjelvények (WebshopBadges, 2026-11-27). $product; $wsBadgeContext: 'card' (rövid felirat) vagy 'page'.
    Jelvény nélkül nem ír ki semmit.
--}}
@php
    $wsBadgeList = \Weboldalnet\WebshopAiDefault\Catalog\WebshopBadges::for($product, $wsBadgeContext ?? 'card');
@endphp
@if($wsBadgeList)
    <div class="ws-product-badges ws-product-badges-{{ $wsBadgeContext ?? 'card' }}">
        @foreach($wsBadgeList as $wsBadge)
            <span class="badge badge-{{ $wsBadge['tone'] }} ws-product-badge">
                @if($wsBadge['icon'])<i class="{{ $wsBadge['icon'] }} mr-1" aria-hidden="true"></i>@endif{{ ($wsBadgeContext ?? 'card') === 'card' ? $wsBadge['short'] : $wsBadge['label'] }}
            </span>
        @endforeach
    </div>
@endif
