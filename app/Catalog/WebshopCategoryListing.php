<?php

namespace Weboldalnet\WebshopAiDefault\Catalog;

use Illuminate\Support\Collection;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * Mely termékek tartoznak egy kategória listájához (2026-11-27, Herbatár HB 5).
 *
 * Alapból a kategória SAJÁT termékei, és az alkategóriás kategória csak az alkategóriáit mutatja (a régi viselkedés).
 * A `category_parent_lists_products` kapcsolóval a szülő kategória is terméklista: a saját és az összes aktív
 * leszármazottja termékei, a leszármazottak szűrőivel együtt, fölötte az alkategóriák gyorsválasztója. Egy inaktív
 * alkategória a teljes ágával kimarad (az oldala is 404).
 */
final class WebshopCategoryListing
{
    public static function enabled(): bool
    {
        return WebshopSettingsService::getBool('category_parent_lists_products');
    }

    /** Listázza-e ez a kategória a leszármazottai termékeit is. */
    public static function includesDescendants(WebshopCategory $category): bool
    {
        return self::enabled() && $category->children()->active()->exists();
    }

    /** @return array<int, int> a kategória és — bekapcsolt kapcsolónál — aktív leszármazottainak azonosítói, szélességi sorrendben */
    public static function categoryIds(WebshopCategory $category): array
    {
        if (!self::enabled()) {
            return [(int) $category->id];
        }

        return self::subtreeIds($category);
    }

    /** @return array<int, int> a kategória és aktív leszármazottai a kapcsolótól függetlenül (pl. a hasonló termékek tartaléka, HB 8) */
    public static function subtreeIds(WebshopCategory $category): array
    {
        $ids = [(int) $category->id];
        $level = [(int) $category->id];
        // A mélység korlátja véd egy hibásan körbe mutató parent_id-lánc ellen.
        for ($depth = 0; $level && $depth < 10; $depth++) {
            $level = WebshopCategory::query()->whereIn('parent_id', $level)->where('is_active', true)
                ->orderBy('sort_order')->pluck('id')->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => in_array($id, $ids, true))->values()->all();
            $ids = array_merge($ids, $level);
        }

        return $ids;
    }

    /**
     * A lista termék-lekérdezése (még az active() és a szűrők előtt). Kikapcsolt kapcsolónál a régi reláció, hogy
     * a viselkedés bájtra ugyanaz maradjon.
     */
    public static function productQuery(WebshopCategory $category)
    {
        if (!self::enabled()) {
            return $category->products();
        }

        return WebshopProduct::query()->whereIn('category_id', self::categoryIds($category));
    }

    /**
     * A szűrő-oszlop tulajdonságcsoportjai: a kategória sajátjai, utána a leszármazottakéi (mindegyik egyszer, az első
     * előfordulás sorrendjében).
     *
     * @return Collection<int, \Weboldalnet\WebshopAiDefault\Models\WebshopPropertyCategory>
     */
    public static function filterPropertyCategories(WebshopCategory $category): Collection
    {
        if (!self::enabled()) {
            return $category->propertyCategories()->where('filter_enabled', true)->orderBy('sort_order')->get();
        }

        $ids = self::categoryIds($category);
        $groups = collect();
        foreach (WebshopCategory::query()->whereIn('id', $ids)->get()->sortBy(
            fn ($item) => array_search((int) $item->id, $ids, true)
        ) as $item) {
            foreach ($item->propertyCategories()->where('filter_enabled', true)->orderBy('sort_order')->get() as $group) {
                if (!$groups->has($group->id)) {
                    $groups->put($group->id, $group);
                }
            }
        }

        return $groups->values();
    }
}
