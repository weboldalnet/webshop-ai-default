<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Visits;

use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopVisitData;

/**
 * Érkezési forrásonként a konverziós arány (rendelés / látogató) vagy a látogatónkénti bevétel (2026-11-27).
 * A rendelés forrása a rendelésre mentett első érkezés, a látogatóé a naplóé — ugyanazzal a felismeréssel
 * (App\Support\VisitSource), így a két oldal ugyanazokat a feliratokat adja.
 */
class SourceConversionStatistic extends WebshopStatistic
{
    public const MODE_RATE = 'rate';
    public const MODE_REVENUE = 'revenue';

    private const LIMIT = 10;

    public function __construct(private readonly string $mode = self::MODE_RATE, private readonly int $sortOrder = 40)
    {
    }

    public function key(): string
    {
        return 'visits-source-' . $this->mode;
    }

    public function title(): string
    {
        return $this->mode === self::MODE_RATE ? 'Érkezés szerinti konverziós arány' : 'Érkezés szerinti bevétel látogatónként';
    }

    public function hint(): ?string
    {
        return $this->mode === self::MODE_RATE
            ? 'Rendelések / látogatók forrásonként (2026-11-27 óta rögzítve)'
            : 'Rendelések végösszege / látogatók forrásonként (2026-11-27 óta rögzítve)';
    }

    public function chart(): string
    {
        return self::CHART_BAR;
    }

    public function format(): string
    {
        return $this->mode === self::MODE_RATE ? self::FORMAT_PERCENT : self::FORMAT_MONEY;
    }

    public function tab(): string
    {
        return 'visits';
    }

    public function sort(): int
    {
        return $this->sortOrder;
    }

    public function visible(WebshopStatContext $context): bool
    {
        return WebshopVisitData::available();
    }

    public function data(WebshopStatContext $context): array
    {
        $visitors = $context->visits()->visitorsBySource();
        unset($visitors['Nincs adat']);

        $orders = [];
        $revenue = [];
        foreach ($context->validOrders() as $order) {
            $label = WebshopVisitData::sourceLabel($order['source']);
            $orders[$label] = ($orders[$label] ?? 0) + 1;
            $revenue[$label] = ($revenue[$label] ?? 0) + $order['total'];
        }

        $values = [];
        foreach ($visitors as $label => $count) {
            if ($count <= 0) {
                continue;
            }
            $values[$label] = $this->mode === self::MODE_RATE
                ? round(($orders[$label] ?? 0) / $count * 100, 2)
                : round(($revenue[$label] ?? 0) / $count, 0);
        }

        arsort($values);
        $values = array_slice($values, 0, self::LIMIT, true);

        return ['labels' => array_map('strval', array_keys($values)), 'values' => array_values($values)];
    }
}
