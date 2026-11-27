{{--
    A rendelés-extrák (2026-11-27, WebshopRule::orderExtraData), pl. „Átvétel: Diósgyőri cukrászda, nov. 23., 11–13”.
    $wsExtrasOrder: a rendelés; $wsExtrasStyle: 'list' (önálló lista — alapértelmezés), 'rows' (dt/dd párok egy
    meglévő <dl class="row">-ba, pl. a rendelés áttekintése) vagy 'mail' (inline stílus).
--}}
@php($wsExtras = $wsExtrasOrder->displayExtras($wsExtrasAdmin ?? false))
@if($wsExtras)
    @if(($wsExtrasStyle ?? 'list') === 'rows')
        @foreach($wsExtras as $wsExtra)
            <dt class="col-sm-4 py-1">{{ $wsExtra['label'] }}</dt>
            <dd class="col-sm-8 py-1">{{ $wsExtra['value'] }}</dd>
        @endforeach
    @elseif(($wsExtrasStyle ?? 'list') === 'mail')
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 0 0 16px; border-collapse: collapse;">
            @foreach($wsExtras as $wsExtra)
                <tr>
                    <td style="padding: 4px 8px 4px 0; color: #555; white-space: nowrap; vertical-align: top;">{{ $wsExtra['label'] }}:</td>
                    <td style="padding: 4px 0; font-weight: bold;">{{ $wsExtra['value'] }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <dl class="ws-order-extras row mb-3">
            @foreach($wsExtras as $wsExtra)
                <dt class="col-sm-4 font-weight-normal text-muted">{{ $wsExtra['label'] }}</dt>
                <dd class="col-sm-8 font-weight-bold mb-1">{{ $wsExtra['value'] }}</dd>
            @endforeach
        </dl>
    @endif
@endif
