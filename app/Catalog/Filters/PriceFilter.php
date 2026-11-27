<?php

namespace Weboldalnet\WebshopAiDefault\Catalog\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalogFilter;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * Ár-szűrő (2026-11-27, Dr. Juice DJ 6): -tól / -ig a fizetendő bruttó árra (akciós ár, ha van). Kapcsoló:
 * Beállítások › Kategóriák › „Ár szerinti szűrő” (site_filter_price_enabled); rejtett árú boltban nem jelenik meg.
 */
class PriceFilter extends WebshopCatalogFilter
{
    public function key(): string
    {
        return 'price';
    }

    public function view(): string
    {
        return 'site.webshop.categories.filters.price';
    }

    public function visible(WebshopCategory $category): bool
    {
        return WebshopSettingsService::getBool('site_filter_price_enabled')
            && WebshopSettingsService::getBool('site_product_prices_visible', true);
    }

    public function visibleWithoutCategory(): bool
    {
        return WebshopSettingsService::getBool('site_filter_price_enabled')
            && WebshopSettingsService::getBool('site_product_prices_visible', true);
    }

    public function sort(): int
    {
        return 10;
    }

    public function apply(Builder|Relation $query, array $filters): void
    {
        if (!WebshopSettingsService::getBool('site_filter_price_enabled')) {
            return;
        }
        $min = $this->number($filters['price_min'] ?? null);
        $max = $this->number($filters['price_max'] ?? null);
        if ($min !== null) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [$min]);
        }
        if ($max !== null) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [$max]);
        }
    }

    private function number(mixed $value): ?float
    {
        $value = is_string($value) ? str_replace([' ', ','], ['', '.'], $value) : $value;

        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }
}
