<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Visits;

use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopVisitData;

/**
 * Látogatók vagy oldalletöltések időben (2026-11-27): havonta (12 hónap) vagy naponta (hosszú időszakban hetente).
 */
class VisitsOverTimeStatistic extends WebshopStatistic
{
    public const MEASURE_VISITORS = 'visitors';
    public const MEASURE_PAGEVIEWS = 'pageviews';

    private const TITLES = [
        self::MEASURE_VISITORS => 'Látogatók',
        self::MEASURE_PAGEVIEWS => 'Oldalletöltések',
    ];

    public function __construct(
        private readonly string $measure = self::MEASURE_VISITORS,
        private readonly string $resolution = 'month',
        private readonly int $sortOrder = 10,
    ) {
    }

    public function key(): string
    {
        return 'visits-' . $this->measure . '-' . $this->resolution;
    }

    public function title(): string
    {
        return self::TITLES[$this->measure] . ' (' . ($this->resolution === 'month' ? 'havi' : 'napi') . ')';
    }

    public function chart(): string
    {
        return self::CHART_LINE;
    }

    public function tab(): string
    {
        return 'visits';
    }

    public function sort(): int
    {
        return $this->sortOrder;
    }

    public function hint(): ?string
    {
        return $this->resolution === 'month' ? 'Az időszak végéig tartó 12 hónap' : null;
    }

    public function visible(WebshopStatContext $context): bool
    {
        return WebshopVisitData::available();
    }

    public function data(WebshopStatContext $context): array
    {
        $visits = $context->visits();
        $labels = $this->resolution === 'month' ? $context->period->months() : $context->period->buckets();
        $rows = $this->resolution === 'month' ? $visits->monthly() : $visits->daily();

        return [
            'categories' => array_values($labels),
            'series' => [['name' => self::TITLES[$this->measure], 'data' => array_values(array_map(fn ($row) => $row[$this->measure], $rows))]],
            'title_override' => $this->resolution !== 'month' && $context->period->resolution() === 'week'
                ? self::TITLES[$this->measure] . ' (heti)'
                : null,
        ];
    }
}
