<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Orders;

use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;

/**
 * A legtöbbet eladott termékek (bevétel vagy darab szerint) és kategóriák (bevétel szerint) az időszakban (2026-11-27).
 */
class TopSellersStatistic extends WebshopStatistic
{
    public const BY_PRODUCT_REVENUE = 'product-revenue';
    public const BY_PRODUCT_QUANTITY = 'product-quantity';
    public const BY_CATEGORY_REVENUE = 'category-revenue';

    private const LIMIT = 10;

    private const TITLES = [
        self::BY_PRODUCT_REVENUE => 'Legtöbb bevételt hozó termékek',
        self::BY_PRODUCT_QUANTITY => 'Legtöbbet eladott termékek (darab)',
        self::BY_CATEGORY_REVENUE => 'Kategóriák bevétel szerint',
    ];

    public function __construct(private readonly string $mode = self::BY_PRODUCT_REVENUE, private readonly int $sortOrder = 40)
    {
    }

    public function key(): string
    {
        return 'top-' . $this->mode;
    }

    public function title(): string
    {
        return self::TITLES[$this->mode];
    }

    public function hint(): ?string
    {
        return $this->mode === self::BY_PRODUCT_QUANTITY
            ? 'Az első ' . self::LIMIT . ', eladott darabszám szerint'
            : 'Az első ' . self::LIMIT . ', a tételek bruttó összegéből';
    }

    public function chart(): string
    {
        return self::CHART_BAR;
    }

    public function format(): string
    {
        return $this->mode === self::BY_PRODUCT_QUANTITY ? self::FORMAT_COUNT : self::FORMAT_MONEY;
    }

    public function sort(): int
    {
        return $this->sortOrder;
    }

    public function data(WebshopStatContext $context): array
    {
        $items = $context->items();
        $totals = [];

        if ($this->mode === self::BY_CATEGORY_REVENUE) {
            $names = WebshopCategory::withTrashed()
                ->whereIn('id', $items->pluck('category_id')->filter()->unique()->values())
                ->pluck('name_singular', 'id');
            foreach ($items as $item) {
                $label = $item['category_id'] ? (string) ($names[$item['category_id']] ?? 'Törölt kategória') : 'Kategória nélkül';
                $totals[$label] = ($totals[$label] ?? 0) + $item['gross'];
            }
        } else {
            // termékenként (azonosító szerint; a név a legutóbbi tétel neve)
            $byProduct = [];
            foreach ($items as $item) {
                $key = $item['product_id'] ?: 'name:' . $item['product_name'];
                $byProduct[$key]['label'] = $item['product_name'];
                $byProduct[$key]['value'] = ($byProduct[$key]['value'] ?? 0)
                    + ($this->mode === self::BY_PRODUCT_QUANTITY ? $item['quantity'] : $item['gross']);
            }
            foreach ($byProduct as $row) {
                $label = $row['label'];
                // azonos nevű, különböző termékek ne olvadjanak össze
                while (isset($totals[$label])) {
                    $label .= ' ';
                }
                $totals[$label] = $row['value'];
            }
        }

        arsort($totals);
        $totals = array_slice($totals, 0, self::LIMIT, true);

        return [
            'labels' => array_map(fn ($label) => rtrim((string) $label), array_keys($totals)),
            'values' => array_map(fn ($v) => round((float) $v, 0), array_values($totals)),
        ];
    }
}
