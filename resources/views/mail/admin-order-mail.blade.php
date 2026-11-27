{{--
    Új rendelés az adminnak (WebshopAdminOrderMail, 2026-11-27): a vevő, a fizetés és a szállítás, a rendelés-extrák
    (pl. átvétel), a tételek a termékmezőkkel, a bontás, és link az admin rendelésnézetre.
--}}
@extends('mail/layouts/mail_layout')

@section('content')
    @php($wsBreakdown = $order->priceBreakdown())
    <tr>
        <td colspan="2">
            <div style="padding: 15px 20px 35px 20px; font-size: 14px; color: #333;">
                <p style="font-size: 18px; color: #000; font-weight: bold; margin: 0 0 12px;">Új rendelés érkezett: {{ $order->order_number }}</p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 0 0 16px; border-collapse: collapse;">
                    <tr><td style="padding: 3px 8px 3px 0; color: #555; width: 140px;">Vevő:</td><td style="padding: 3px 0; font-weight: bold;">{{ $order->customer_name }}</td></tr>
                    <tr><td style="padding: 3px 8px 3px 0; color: #555;">E-mail:</td><td style="padding: 3px 0;">{{ $order->customer_email }}</td></tr>
                    @if($order->customer_phone)
                        <tr><td style="padding: 3px 8px 3px 0; color: #555;">Telefon:</td><td style="padding: 3px 0;">{{ $order->customer_phone }}</td></tr>
                    @endif
                    @if($order->customer_company)
                        <tr><td style="padding: 3px 8px 3px 0; color: #555;">Cég:</td><td style="padding: 3px 0;">{{ $order->customer_company }}@if($order->customer_tax_number) ({{ $order->customer_tax_number }})@endif</td></tr>
                    @endif
                    @if($order->payment_method)
                        <tr><td style="padding: 3px 8px 3px 0; color: #555;">Fizetés:</td><td style="padding: 3px 0;">{{ \Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService::getPaymentMethodLabel($order->payment_method) }}</td></tr>
                    @endif
                    @if($order->shipping_method)
                        <tr><td style="padding: 3px 8px 3px 0; color: #555;">Szállítás:</td><td style="padding: 3px 0;">{{ \Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService::getShippingMethodLabel($order->shipping_method) }}</td></tr>
                    @endif
                    @if($order->note)
                        <tr><td style="padding: 3px 8px 3px 0; color: #555; vertical-align: top;">Megjegyzés:</td><td style="padding: 3px 0;">{{ $order->note }}</td></tr>
                    @endif
                </table>

                @include('site.webshop.partials.order-extras', ['wsExtrasOrder' => $order, 'wsExtrasStyle' => 'mail', 'wsExtrasAdmin' => true])

                <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
                    @foreach($order->items as $item)
                        <tr>
                            <td style="border-bottom: 1px solid #eee; padding: 6px 0;">
                                {{ $item->quantity }} × {{ $item->product_name }}
                                @if($item->optionsDescription() !== '')
                                    <br><small style="color: #555;">{{ $item->optionsDescription() }}</small>
                                @endif
                            </td>
                            <td style="border-bottom: 1px solid #eee; padding: 6px 0; text-align: right; white-space: nowrap;">{{ WsFormat::number($item->total_price) }} {{ $order->currency }}</td>
                        </tr>
                    @endforeach
                    @if($wsBreakdown['shipping'] > 0)
                        <tr><td style="padding: 4px 0; color: #555;">Szállítási díj</td><td style="padding: 4px 0; text-align: right;">{{ WsFormat::number($wsBreakdown['shipping']) }} {{ $order->currency }}</td></tr>
                    @endif
                    @if($wsBreakdown['cod'] > 0)
                        <tr><td style="padding: 4px 0; color: #555;">Utánvét díja</td><td style="padding: 4px 0; text-align: right;">{{ WsFormat::number($wsBreakdown['cod']) }} {{ $order->currency }}</td></tr>
                    @endif
                    @if($wsBreakdown['discount'] > 0)
                        <tr><td style="padding: 4px 0; color: #555;">Kuponkedvezmény @if($order->coupon_code)({{ $order->coupon_code }})@endif</td><td style="padding: 4px 0; text-align: right;">-{{ WsFormat::number($wsBreakdown['discount']) }} {{ $order->currency }}</td></tr>
                    @endif
                    @foreach($wsBreakdown['adjustments'] as $wsAdjustment)
                        <tr><td style="padding: 4px 0; color: #555;">{{ $wsAdjustment['label'] }}</td><td style="padding: 4px 0; text-align: right;">{{ $wsAdjustment['amount'] < 0 ? '-' : '' }}{{ WsFormat::number(abs($wsAdjustment['amount'])) }} {{ $order->currency }}</td></tr>
                    @endforeach
                    <tr><td style="padding: 8px 0; font-weight: bold; border-top: 2px solid #333;">Végösszeg</td><td style="padding: 8px 0; text-align: right; font-weight: bold; border-top: 2px solid #333;">{{ WsFormat::number($order->total_price) }} {{ $order->currency }}</td></tr>
                </table>

                @if($order->source)
                    <p style="margin: 0 0 16px; color: #555;">Érkezés: {{ $order->source === '(direct)' ? 'közvetlen' : $order->source }}@if($order->campaign) · kampány: {{ $order->campaign }}@endif</p>
                @endif

                @if($adminUrl)
                    <p style="margin: 0;"><a href="{{ $adminUrl }}" style="color: #0b5ed7;">A rendelés megnyitása az adminban</a></p>
                @endif
            </div>
        </td>
    </tr>
@endsection
