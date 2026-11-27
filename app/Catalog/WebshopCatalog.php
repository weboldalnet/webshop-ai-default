<?php

namespace Weboldalnet\WebshopAiDefault\Catalog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Weboldalnet\WebshopAiDefault\Catalog\Filters\PriceFilter;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * A KATEGÓRIAOLDAL SZŰRŐ- ÉS RENDEZÉS-REGISZTERE (2026-11-27, bővítési terv 6. lépés).
 *
 *     WebshopCatalog::filter(\App\Webshop\Catalog\LeadTimeFilter::class);        // saját szűrő a szűrő-oszlopba
 *     WebshopCatalog::sort('lead_time', 'Előrendelési idő szerint', fn ($q) => $q->orderBy(...)); // saját rendezés
 *     WebshopCatalog::removeSort('name_desc');
 *
 * Beépített szűrő: ár (site_filter_price_enabled). Beépített rendezések: legújabb, ár szerint, név szerint, és
 * kapcsolhatóan népszerűség szerint (site_sort_popular_enabled: az elmúlt 90 nap eladott darabszáma).
 */
class WebshopCatalog
{
    /** @var array<int, class-string<WebshopCatalogFilter>|WebshopCatalogFilter> */
    private static array $filters = [];

    /** @var array<string, array{label: string, apply: \Closure, sort: int, visible: ?\Closure}> */
    private static array $sorts = [];

    /** @var array<string, true> */
    private static array $removedSorts = [];

    /** @var array<string, true> */
    private static array $removedFilters = [];

    public static function filter(string|WebshopCatalogFilter $filter): void
    {
        self::$filters[] = $filter;
    }

    public static function removeFilter(string $key): void
    {
        self::$removedFilters[$key] = true;
    }

    public static function sort(string $key, string $label, \Closure $apply, int $sort = 500, ?\Closure $visible = null): void
    {
        self::$sorts[$key] = ['label' => $label, 'apply' => $apply, 'sort' => $sort, 'visible' => $visible];
        unset(self::$removedSorts[$key]);
    }

    public static function removeSort(string $key): void
    {
        self::$removedSorts[$key] = true;
    }

    /** Teszteknek. */
    public static function flush(): void
    {
        self::$filters = [];
        self::$sorts = [];
        self::$removedSorts = [];
        self::$removedFilters = [];
    }

    /**
     * A kategória látható saját szűrői sorrendben.
     *
     * @return array<int, WebshopCatalogFilter>
     */
    public static function filters(?WebshopCategory $category = null): array
    {
        $byKey = [];
        foreach (array_merge([PriceFilter::class], (array) config('webshop.catalog_filters', []), self::$filters) as $entry) {
            $filter = is_string($entry) && class_exists($entry) ? app($entry) : $entry;
            if ($filter instanceof WebshopCatalogFilter && !isset(self::$removedFilters[$filter->key()])) {
                $byKey[$filter->key()] = $filter;
            }
        }

        $list = array_values(array_filter($byKey, fn (WebshopCatalogFilter $filter) => !$category || $filter->visible($category)));
        usort($list, fn ($a, $b) => $a->sort() <=> $b->sort());

        return $list;
    }

    /**
     * A szűrő-oszlop saját szűrői: kategórián a kategóriában láthatók, kategória nélküli listán (akciók, HB 7) a
     * kategóriától független szűrők.
     *
     * @return array<int, WebshopCatalogFilter>
     */
    public static function listingFilters(?WebshopCategory $category = null): array
    {
        if ($category) {
            return self::filters($category);
        }

        return array_values(array_filter(self::filters(), fn (WebshopCatalogFilter $filter) => $filter->visibleWithoutCategory()));
    }

    /** A saját szűrők alkalmazása a termék-lekérdezésre. */
    public static function applyFilters(Builder|Relation $query, array $filters, ?WebshopCategory $category = null): void
    {
        foreach (self::filters($category) as $filter) {
            $filter->apply($query, $filters);
        }
    }

    /**
     * A választható rendezések sorrendben, kulcs => felirat.
     *
     * @return array<string, string>
     */
    public static function sorts(): array
    {
        $sorts = array_filter(self::definitions(), fn ($def, $key) => !isset(self::$removedSorts[$key]) && (!$def['visible'] || ($def['visible'])()), ARRAY_FILTER_USE_BOTH);
        uasort($sorts, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return array_map(fn ($def) => $def['label'], $sorts);
    }

    /** A rendezés alkalmazása; ismeretlen kulcsnál a legújabb elöl. */
    public static function applySort(Builder|Relation $query, ?string $key): void
    {
        $definitions = self::definitions();
        $definition = $definitions[$key ?? ''] ?? null;
        if (!$definition || isset(self::$removedSorts[$key]) || ($definition['visible'] && !($definition['visible'])())) {
            $definition = $definitions['newest'];
        }

        ($definition['apply'])($query);
    }

    /** @return array<string, array{label: string, apply: \Closure, sort: int, visible: ?\Closure}> */
    private static function definitions(): array
    {
        $builtIn = [
            'newest' => ['label' => __('webshop::catalog.sort.newest'), 'apply' => fn ($q) => $q->orderBy('created_at', 'desc'), 'sort' => 10, 'visible' => null],
            'popular' => [
                'label' => __('webshop::catalog.sort.popular'),
                'apply' => fn ($q) => $q->orderByRaw(self::popularitySql() . ' DESC')->orderBy('created_at', 'desc'),
                'sort' => 15,
                'visible' => fn () => WebshopSettingsService::getBool('site_sort_popular_enabled'),
            ],
            'price_asc' => ['label' => __('webshop::catalog.sort.price_asc'), 'apply' => fn ($q) => $q->orderByRaw('COALESCE(sale_price, price) ASC'), 'sort' => 20, 'visible' => null],
            'price_desc' => ['label' => __('webshop::catalog.sort.price_desc'), 'apply' => fn ($q) => $q->orderByRaw('COALESCE(sale_price, price) DESC'), 'sort' => 30, 'visible' => null],
            'name_asc' => ['label' => __('webshop::catalog.sort.name_asc'), 'apply' => fn ($q) => $q->orderBy('name', 'asc'), 'sort' => 40, 'visible' => null],
            'name_desc' => ['label' => __('webshop::catalog.sort.name_desc'), 'apply' => fn ($q) => $q->orderBy('name', 'desc'), 'sort' => 50, 'visible' => null],
            // a régi URL-ek kedvéért (a választóban nem szerepel)
            'oldest' => ['label' => '', 'apply' => fn ($q) => $q->orderBy('created_at', 'asc'), 'sort' => 999, 'visible' => fn () => false],
        ];

        return array_merge($builtIn, self::$sorts);
    }

    /** Az elmúlt 90 nap eladott darabszáma termékenként (lemondott és sikertelen rendelés nélkül). */
    private static function popularitySql(): string
    {
        $since = now()->subDays(90)->format('Y-m-d H:i:s');

        return "(SELECT COALESCE(SUM(i.quantity), 0) FROM public.webshop_order_items i"
            . " JOIN public.webshop_orders o ON o.id = i.order_id"
            . " WHERE i.product_id = public.webshop_products.id AND o.deleted_at IS NULL AND o.type = 'order'"
            . " AND o.status NOT IN ('cancelled', 'failed') AND o.created_at >= '" . $since . "')";
    }
}
