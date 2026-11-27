<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Visits;

use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopVisitData;

/**
 * A Látogatások fül csempéi (2026-11-27): látogatók, oldalletöltések, rendelések, bevétel, konverzió, robotok —
 * az előző ugyanilyen hosszú időszakhoz mérve.
 */
class VisitSummaryStatistic extends WebshopStatistic
{
    public function key(): string
    {
        return 'visits-summary';
    }

    public function title(): string
    {
        return 'Látogatások összesítése';
    }

    public function chart(): string
    {
        return self::CHART_TILES;
    }

    public function tab(): string
    {
        return 'visits';
    }

    public function sort(): int
    {
        return 0;
    }

    public function visible(WebshopStatContext $context): bool
    {
        return WebshopVisitData::available();
    }

    public function data(WebshopStatContext $context): array
    {
        $current = self::figures($context);
        $previous = self::figures($context->previous());

        $tile = fn (string $key, string $label, string $format, string $icon, ?string $hint = null, ?string $tone = null) => [
            'key' => $key, 'label' => $label, 'value' => $current[$key], 'previous' => $previous[$key],
            'format' => $format, 'icon' => $icon, 'hint' => $hint, 'tone' => $tone,
        ];

        return ['tiles' => [
            $tile('visitors', 'Egyedi látogatók', self::FORMAT_COUNT, 'fa-solid fa-users', 'Egy munkamenet egy látogató; robotok nélkül'),
            $tile('pageviews', 'Oldalletöltések', self::FORMAT_COUNT, 'fa-solid fa-file-lines', 'Frissítéssel együtt; robotok nélkül'),
            $tile('pages_per_visitor', 'Oldal / látogató', self::FORMAT_DECIMAL, 'fa-solid fa-layer-group'),
            $tile('orders', 'Rendelések', self::FORMAT_COUNT, 'fa-solid fa-bag-shopping', 'Lemondott és sikertelen nélkül'),
            $tile('total', 'Rendelések végösszege', self::FORMAT_MONEY, 'fa-solid fa-sack-dollar'),
            $tile('conversion', 'Konverziós arány', self::FORMAT_PERCENT, 'fa-solid fa-bullseye', 'Rendelések / egyedi látogatók'),
            $tile('revenue_per_visitor', 'Bevétel látogatónként', self::FORMAT_MONEY, 'fa-solid fa-coins'),
            $tile('bot_pageviews', 'Robotok oldalletöltései', self::FORMAT_COUNT, 'fa-solid fa-robot', 'Keresőrobotok és egyéb automaták (2026-11-27 óta jelölve)'),
        ]];
    }

    /** @return array<string, float|int> */
    public static function figures(WebshopStatContext $context): array
    {
        $totals = $context->visits()->totals();
        $orders = $context->validOrders();
        $count = $orders->count();
        $revenue = round((float) $orders->sum('total'), 2);
        $visitors = $totals['visitors'];

        return [
            'visitors' => $visitors,
            'pageviews' => $totals['pageviews'],
            'pages_per_visitor' => $visitors ? round($totals['pageviews'] / $visitors, 1) : 0,
            'orders' => $count,
            'total' => $revenue,
            'conversion' => $visitors ? round($count / $visitors * 100, 2) : 0,
            'revenue_per_visitor' => $visitors ? round($revenue / $visitors, 0) : 0,
            'bot_pageviews' => $totals['bot_pageviews'],
        ];
    }
}
