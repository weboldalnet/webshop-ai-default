<?php

namespace Weboldalnet\WebshopAiDefault\Settings;

/**
 * A BEÁLLÍTÁS-SÉMA (2026-11-27, bővítési terv 6. lépés): egy új beállításhoz egy bejegyzés elég — az admin
 * (Beállítások, a megadott fülön a „További beállítások” kártya) ebből rajzolja a mezőt, a mentés ebből tudja a típusát,
 * az alapérték is innen jön. A régi, kézzel írt kapcsolók maradnak; minden új kapcsoló ide kerül. Modulok és projektek:
 *
 *     WebshopSettingsSchema::add('checkout', 'pickup_note_required', 'Megjegyzés kötelező', 'toggle', false, 'Súgószöveg.');
 *
 * Fülek: products, categories, storefront, checkout, invoicing, users. Típusok: toggle | number | text | select.
 */
class WebshopSettingsSchema
{
    public const TABS = ['products', 'categories', 'storefront', 'checkout', 'invoicing', 'users'];
    public const TYPES = ['toggle', 'number', 'text', 'select'];

    /** @var array<string, array{tab: string, key: string, label: string, type: string, default: mixed, hint: ?string, options: array, icon: ?string, sort: int, parent: ?string}> */
    private static array $entries = [];

    public static function add(
        string $tab,
        string $key,
        string $label,
        string $type = 'toggle',
        mixed $default = false,
        ?string $hint = null,
        array $options = [],
        ?string $icon = null,
        int $sort = 500,
        ?string $parent = null,
    ): void {
        self::$entries[$key] = [
            'tab' => in_array($tab, self::TABS, true) ? $tab : 'storefront',
            'key' => $key,
            'label' => $label,
            'type' => in_array($type, self::TYPES, true) ? $type : 'toggle',
            'default' => $default,
            'hint' => $hint,
            'options' => $options,
            'icon' => $icon,
            'sort' => $sort,
            'parent' => $parent,
        ];
    }

    /** Teszteknek: a futás közben felvettek törlése (a beépítettek maradnak). */
    public static function flush(): void
    {
        self::$entries = [];
    }

    /** @return array<string, array> minden bejegyzés kulcs szerint */
    public static function all(): array
    {
        return array_merge(self::builtIn(), self::$entries);
    }

    /** @return array<int, array> egy fül bejegyzései sorrendben */
    public static function forTab(string $tab): array
    {
        $entries = array_values(array_filter(self::all(), fn ($entry) => $entry['tab'] === $tab));
        usort($entries, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return $entries;
    }

    /** Az alapérték tárolt alakja (a kapcsolóké 'true' / 'false'). */
    public static function defaultValue(string $key): ?string
    {
        $entry = self::all()[$key] ?? null;
        if (!$entry) {
            return null;
        }

        return $entry['type'] === 'toggle' ? ($entry['default'] ? 'true' : 'false') : (string) $entry['default'];
    }

    /**
     * A beküldött űrlapból a séma szerinti értékek — csak azokon a füleken, amelyeknek a jelölője ott volt
     * (`schema_present[fül]`), mert egy be nem küldött jelölőnégyzet nem különböztethető meg a kikapcsolttól.
     *
     * @return array<string, string>
     */
    public static function valuesFromRequest(array $input): array
    {
        $present = array_keys((array) ($input['schema_present'] ?? []));
        $values = [];
        foreach (self::all() as $key => $entry) {
            if (!in_array($entry['tab'], $present, true)) {
                continue;
            }
            $raw = $input[$key] ?? null;
            $values[$key] = match ($entry['type']) {
                'toggle' => in_array($raw, ['1', 'on', 'true', 1, true], true) ? 'true' : 'false',
                'number' => is_numeric($raw) ? (string) (0 + $raw) : (string) self::defaultValue($key),
                'select' => array_key_exists((string) $raw, $entry['options']) ? (string) $raw : (string) self::defaultValue($key),
                default => mb_substr(trim(strip_tags((string) $raw)), 0, 500),
            };
        }

        return $values;
    }

    /** A csomag séma szerinti beállításai. */
    private static function builtIn(): array
    {
        $entry = fn (string $tab, string $key, string $label, string $type, mixed $default, ?string $hint, ?string $icon, int $sort, ?string $parent = null, array $options = []) => [
            'tab' => $tab, 'key' => $key, 'label' => $label, 'type' => $type, 'default' => $default, 'hint' => $hint,
            'options' => $options, 'icon' => $icon, 'sort' => $sort, 'parent' => $parent,
        ];

        return [
            'site_filter_price_enabled' => $entry('categories', 'site_filter_price_enabled', 'Ár szerinti szűrő', 'toggle', false,
                '-tól / -ig mezők a kategóriaoldal szűrő-oszlopában, a fizetendő árra.', 'fa-filter-circle-dollar', 10),
            'site_sort_popular_enabled' => $entry('categories', 'site_sort_popular_enabled', 'Népszerűség szerinti rendezés', 'toggle', false,
                'A rendezés-választóban: az elmúlt 90 nap eladott darabszáma szerint.', 'fa-arrow-down-wide-short', 20),
            'site_badge_popular_enabled' => $entry('products', 'site_badge_popular_enabled', '„Népszerű” jelvény', 'toggle', false,
                'A legtöbbet eladott termékek kártyáján és termékoldalán.', 'fa-fire', 10),
            'site_badge_popular_count' => $entry('products', 'site_badge_popular_count', 'Népszerű termékek száma', 'number', 8,
                'Az elmúlt 90 nap legtöbbet eladott termékei közül ennyi kapja meg.', null, 11, 'site_badge_popular_enabled'),

            // 7. lépés: kapcsolható funkciók (Herbatár HB, Dr. Juice DJ), alapból kikapcsolva
            'product_sale_end_enabled' => $entry('products', 'product_sale_end_enabled', 'Akció lejárata', 'toggle', false,
                'Az akciónak utolsó napja adható; utána az akciós ár magától megszűnik (naponta 00:05-kor).', 'fa-hourglass-end', 20),
            'category_parent_lists_products' => $entry('categories', 'category_parent_lists_products', 'Szülő kategória terméklistája', 'toggle', false,
                'Az alkategóriás kategória is listázza a leszármazottak termékeit, szűrőkkel; fölötte az alkategóriák.', 'fa-folder-tree', 30),
            'site_shop_showcase' => $entry('storefront', 'site_shop_showcase', 'Bemutató mód', 'toggle', false,
                'A webshop nem árul: nincs kosár, pénztár, fiók és összehasonlítás; a termékek böngészhetők.', 'fa-store-slash', 10),
            'site_product_prices_sale_only' => $entry('storefront', 'site_product_prices_sale_only', 'Csak az akciós ár látszik', 'toggle', false,
                'Kikapcsolt „Árak megjelenítése” mellett az akciós termékek ára mégis látszik.', 'fa-tags', 20),
            'site_sales_page_enabled' => $entry('storefront', 'site_sales_page_enabled', 'Akciós termékek oldala', 'toggle', false,
                'Az összes akciós termék egy oldalon, szűrőkkel és rendezéssel: /webshop/akciok.', 'fa-percent', 30),
            'site_search_page_enabled' => $entry('storefront', 'site_search_page_enabled', 'Keresési találati oldal', 'toggle', false,
                'A fejléc-keresőben Enterre a teljes találati lista nyílik meg.', 'fa-magnifying-glass', 40),
            'site_cart_page_enabled' => $entry('storefront', 'site_cart_page_enabled', 'Külön kosároldal', 'toggle', false,
                'A mini kosár „Kosár” gombja a pénztár előtti kosároldalra visz.', 'fa-cart-shopping', 50),
        ];
    }
}
