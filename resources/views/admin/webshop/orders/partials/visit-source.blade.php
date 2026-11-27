{{--
    Honnan érkezett a vásárló (a munkamenet első érkezése, 2026-11-27). Régi rendelésnél (forrás nélkül) nem jelenik meg.
    $wsSourceOrder: a rendelés; $wsSourceAsRow: táblázatsorként (részletek-ablak) vagy önálló sorként (szerkesztő).
--}}
@php
    $wsSourceMediums = [
        '(none)' => 'közvetlen', 'organic' => 'keresőből', 'social' => 'közösségi oldalról', 'referral' => 'hivatkozó oldalról',
        'cpc' => 'fizetett hirdetésből', 'paid' => 'fizetett hirdetésből', 'email' => 'e-mailből', 'newsletter' => 'hírlevélből',
    ];
    $wsSource = $wsSourceOrder->source ?? null;
    $wsSourceLabel = $wsSource === '(direct)' ? 'Közvetlen (beírt cím vagy könyvjelző)' : $wsSource;
    $wsSourceMedium = $wsSourceOrder->medium && $wsSource !== '(direct)' ? ($wsSourceMediums[$wsSourceOrder->medium] ?? $wsSourceOrder->medium) : null;
@endphp
@if($wsSource)
    @if($wsSourceAsRow ?? false)
        <tr>
            <td class="text-muted">Érkezés:</td>
            <td>
                {{ $wsSourceLabel }}@if($wsSourceMedium) <span class="text-muted">({{ $wsSourceMedium }})</span>@endif
                @if($wsSourceOrder->campaign)<br><span class="text-muted fs-14">Kampány: {{ $wsSourceOrder->campaign }}</span>@endif
            </td>
        </tr>
    @else
        <p class="fs-14 mb-3">
            <i class="fa-solid fa-route text-muted mr-1"></i>
            Érkezés: <span class="fw-600">{{ $wsSourceLabel }}</span>@if($wsSourceMedium) <span class="text-muted">({{ $wsSourceMedium }})</span>@endif
            @if($wsSourceOrder->campaign)<span class="text-muted"> · kampány: {{ $wsSourceOrder->campaign }}</span>@endif
            @if($wsSourceOrder->landing_page)<span class="text-muted"> · első oldal: {{ $wsSourceOrder->landing_page }}</span>@endif
        </p>
    @endif
@endif
