<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Orders;

use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;

/**
 * Összesítő csempék az időszakra, az előző ugyanilyen hosszú időszakhoz mérve (2026-11-27).
 */
class OrderSummaryStatistic extends WebshopStatistic
{
    public function key(): string
    {
        return 'orders-summary';
    }

    public function title(): string
    {
        return 'Összesítés';
    }

    public function chart(): string
    {
        return self::CHART_TILES;
    }

    public function sort(): int
    {
        return 0;
    }

    public function data(WebshopStatContext $context): array
    {
        $current = self::figures($context);
        $previous = self::figures($context->previous());

        $tile = fn (string $key, string $label, string $format, string $icon, ?string $hint = null, ?string $tone = null) => [
            'key' => $key,
            'label' => $label,
            'value' => $current[$key],
            'previous' => $previous[$key],
            'format' => $format,
            'icon' => $icon,
            'hint' => $hint,
            'tone' => $tone,
        ];

        $tiles = [
            $tile('orders', 'Rendelések száma', self::FORMAT_COUNT, 'fa-solid fa-bag-shopping', 'Lemondott és sikertelen nélkül'),
            $tile('total', 'Rendelések bruttó végösszege', self::FORMAT_MONEY, 'fa-solid fa-sack-dollar'),
            $tile('average', 'Átlagos kosárérték', self::FORMAT_MONEY, 'fa-solid fa-basket-shopping', 'Végösszeg / rendelések száma'),
            $tile('lines', 'Tételek száma', self::FORMAT_COUNT, 'fa-solid fa-list', 'Rendelési sorok'),
            $tile('quantity', 'Eladott termékek', self::FORMAT_COUNT, 'fa-solid fa-boxes-stacked', 'Darabszám összesen'),
            $tile('items_gross', 'Tételek bruttó összege', self::FORMAT_MONEY, 'fa-solid fa-receipt'),
            $tile('items_net', 'Tételek nettó összege', self::FORMAT_MONEY, 'fa-solid fa-file-invoice', 'A tételek áfakulcsa szerint'),
            $tile('shipping', 'Szállítási díj összesen', self::FORMAT_MONEY, 'fa-solid fa-truck'),
            $tile('cod', 'Kezelési költség összesen', self::FORMAT_MONEY, 'fa-solid fa-hand-holding-dollar', 'Utánvét-felár'),
            $tile('coupon_orders', 'Kuponhasználat', self::FORMAT_COUNT, 'fa-solid fa-ticket', 'Kuponnal leadott rendelések'),
            $tile('coupon_discount', 'Kuponkedvezmény összesen', self::FORMAT_MONEY, 'fa-solid fa-tags'),
            $tile('adjustments', 'Egyéb kedvezmények és díjak', self::FORMAT_MONEY, 'fa-solid fa-percent', 'Pl. kártyás kedvezmény, betétdíj (előjelesen)'),
            $tile('cancelled', 'Lemondott rendelések', self::FORMAT_COUNT, 'fa-solid fa-ban', null, 'warn'),
            $tile('failed', 'Sikertelen rendelések', self::FORMAT_COUNT, 'fa-solid fa-circle-xmark', 'Pl. elutasított online fizetés', 'bad'),
        ];

        if ($current['quotes'] > 0 || $previous['quotes'] > 0) {
            $tiles[] = $tile('quotes', 'Ajánlatkérések', self::FORMAT_COUNT, 'fa-solid fa-file-signature');
        }

        return ['tiles' => $tiles, 'previous_label' => $context->previous()->period->label()];
    }

    /** @return array<string, float|int> */
    public static function figures(WebshopStatContext $context): array
    {
        $orders = $context->orders();
        $valid = $context->validOrders();
        $items = $context->items();
        $count = $valid->count();
        $total = round((float) $valid->sum('total'), 2);

        return [
            'orders' => $count,
            'total' => $total,
            'average' => $count ? round($total / $count, 0) : 0,
            'lines' => $items->count(),
            'quantity' => (int) $items->sum('quantity'),
            'items_gross' => round((float) $items->sum('gross'), 2),
            'items_net' => round((float) $items->sum('net'), 2),
            'shipping' => round((float) $valid->sum('shipping'), 2),
            'cod' => round((float) $valid->sum('cod'), 2),
            'coupon_orders' => $valid->where('coupon', true)->count(),
            'coupon_discount' => round((float) $valid->sum('discount'), 2),
            'adjustments' => round((float) $valid->sum(fn (array $o) => array_sum(array_map(fn ($l) => (float) $l['amount'], $o['adjustments']))), 2),
            'cancelled' => $orders->where('type', WebshopOrder::TYPE_ORDER)->where('status', WebshopOrder::STATUS_CANCELLED)->count(),
            'failed' => $orders->where('type', WebshopOrder::TYPE_ORDER)->where('status', WebshopOrder::STATUS_FAILED)->count(),
            'quotes' => $orders->where('type', WebshopOrder::TYPE_QUOTE)->count(),
        ];
    }
}
