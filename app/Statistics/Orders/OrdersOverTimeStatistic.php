<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Orders;

use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;

/**
 * Rendelésszám, végösszeg vagy átlagos kosárérték időben (2026-11-27): havonta (az időszak végéig tartó 12 hónap)
 * vagy naponta (az időszak napjai; 93 napnál hosszabb időszakban hetente).
 */
class OrdersOverTimeStatistic extends WebshopStatistic
{
    public const MEASURE_COUNT = 'count';
    public const MEASURE_TOTAL = 'total';
    public const MEASURE_AVERAGE = 'average';

    private const TITLES = [
        self::MEASURE_COUNT => 'Rendelések',
        self::MEASURE_TOTAL => 'Rendelések végösszege',
        self::MEASURE_AVERAGE => 'Átlagos kosárérték',
    ];

    public function __construct(
        private readonly string $measure = self::MEASURE_COUNT,
        private readonly string $resolution = 'month',
        private readonly int $sortOrder = 10,
    ) {
    }

    public function key(): string
    {
        return 'orders-' . $this->measure . '-' . $this->resolution;
    }

    public function title(): string
    {
        $suffix = $this->resolution === 'month' ? 'havi' : 'napi';

        return self::TITLES[$this->measure] . ' (' . $suffix . ')';
    }

    public function chart(): string
    {
        return self::CHART_LINE;
    }

    public function format(): string
    {
        return $this->measure === self::MEASURE_COUNT ? self::FORMAT_COUNT : self::FORMAT_MONEY;
    }

    public function sort(): int
    {
        return $this->sortOrder;
    }

    public function hint(): ?string
    {
        return $this->resolution === 'month' ? 'Az időszak végéig tartó 12 hónap' : null;
    }

    public function data(WebshopStatContext $context): array
    {
        return $this->resolution === 'month' ? $this->monthly($context) : $this->daily($context);
    }

    private function monthly(WebshopStatContext $context): array
    {
        $months = $context->period->months();
        $values = [];
        foreach ($context->monthly() as $month) {
            $values[] = $this->value($month['count'], $month['total']);
        }

        return [
            'categories' => array_values($months),
            'series' => [['name' => self::TITLES[$this->measure], 'data' => $values]],
        ];
    }

    private function daily(WebshopStatContext $context): array
    {
        $period = $context->period;
        $buckets = $period->buckets();
        $counts = array_fill_keys(array_keys($buckets), 0);
        $totals = array_fill_keys(array_keys($buckets), 0.0);

        foreach ($context->validOrders() as $order) {
            $key = $period->bucketKey($order['created_at']);
            if (isset($counts[$key])) {
                $counts[$key]++;
                $totals[$key] += $order['total'];
            }
        }

        $values = [];
        foreach (array_keys($buckets) as $key) {
            $values[] = $this->value($counts[$key], $totals[$key]);
        }

        return [
            'categories' => array_values($buckets),
            'series' => [['name' => self::TITLES[$this->measure], 'data' => $values]],
            'title_override' => $period->resolution() === 'week'
                ? self::TITLES[$this->measure] . ' (heti)'
                : null,
        ];
    }

    private function value(int $count, float $total): float|int
    {
        return match ($this->measure) {
            self::MEASURE_COUNT => $count,
            self::MEASURE_TOTAL => round($total, 0),
            default => $count ? round($total / $count, 0) : 0,
        };
    }
}
