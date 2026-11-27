<?php

namespace Weboldalnet\WebshopAiDefault\Catalog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;

/**
 * EGY SAJÁT SZŰRŐ A KATEGÓRIAOLDALON (2026-11-27): nézet a szűrő-oszlopban (a `#ws-filter-form` mezői) és a
 * lekérdezés szűkítése a beküldött értékekből. A mezők neve egyszerű legyen (betű, szám, aláhúzás, pl. price_min):
 * így a megosztható, szép URL-be is bekerülnek (`;price_min-1000`).
 */
abstract class WebshopCatalogFilter
{
    abstract public function key(): string;

    /** A szűrő-oszlop nézete (látja: $category, $wsCatalogFilter). */
    abstract public function view(): string;

    /** A termék-lekérdezés szűkítése a beküldött szűrőkből. */
    abstract public function apply(Builder|Relation $query, array $filters): void;

    /** Megjelenjen-e ebben a kategóriában. */
    public function visible(WebshopCategory $category): bool
    {
        return true;
    }

    /**
     * Megjelenjen-e kategória nélküli terméklistán (akciós termékek oldala, HB 7). Alapból nem, mert a nézete a
     * $category-t is láthatja; a kategóriától független szűrő (pl. ár) felülírja.
     */
    public function visibleWithoutCategory(): bool
    {
        return false;
    }

    public function sort(): int
    {
        return 500;
    }
}
