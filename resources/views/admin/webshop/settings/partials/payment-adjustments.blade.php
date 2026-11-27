{{--
    Fizetési módonkénti kedvezmény vagy felár (2026-11-27, WebshopTotalsService). Pl. „Bankkártyás fizetés online”
    −5%: a pénztár összesítőjében külön sor („Kártyás kedvezmény”), és a végösszeg ennyivel kevesebb. A termékoldali
    felirattal a kedvezményes ár a termékoldalon is megjelenik („Kártyával 14 155 Ft (−5%)”).
    A mentés a `payment_adjustments_present` jelzőre figyel: ha a blokk nincs az űrlapon, a beállítás nem törlődik.
--}}
@php
    $wsAdjustments = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTotalsService::paymentAdjustments();
    $wsAdjustmentMethods = collect($onlinePaymentProviders ?? [])->map(fn ($provider) => $provider['name'])->all()
        + ['cod' => 'Utánvét', 'bank_transfer' => 'Előre utalás', 'on_site' => 'Fizetés a helyszínen'];
@endphp
<input type="hidden" name="payment_adjustments_present" value="1">
<div class="ws-check-extra mt-3">
    <label class="fw-600 mb-1">Kedvezmény vagy felár fizetési módonként</label>
    <span class="ws-hint mt-0 mb-2">
        A végösszegből számol: negatív szám kedvezmény (−5 = 5% kedvezmény), pozitív felár; üresen vagy 0-nál nincs.
        A felirat a pénztár összesítőjében áll; a termékoldali felirattal a kedvezményes ár a termékoldalon is megjelenik.
    </span>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
            <tr>
                <th>Fizetési mód</th>
                <th style="width: 110px">%</th>
                <th>Felirat az összesítőben</th>
                <th>Felirat a termékoldalon</th>
            </tr>
            </thead>
            <tbody>
            @foreach($wsAdjustmentMethods as $wsCode => $wsName)
                @php($wsRow = $wsAdjustments[$wsCode] ?? [])
                <tr>
                    <td class="align-middle">{{ $wsName }}</td>
                    <td>
                        <input type="number" step="0.5" min="-50" max="50" class="form-control form-control-sm"
                               name="payment_adjustments[{{ $wsCode }}][percent]" value="{{ $wsRow['percent'] ?? '' }}" placeholder="0">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm" maxlength="80"
                               name="payment_adjustments[{{ $wsCode }}][label]" value="{{ $wsRow['label'] ?? '' }}" placeholder="pl. Kártyás kedvezmény (−5%)">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm" maxlength="40"
                               name="payment_adjustments[{{ $wsCode }}][product_label]" value="{{ $wsRow['product_label'] ?? '' }}" placeholder="pl. Kártyával">
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
