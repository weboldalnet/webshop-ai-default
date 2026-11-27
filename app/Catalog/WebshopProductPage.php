<?php

namespace Weboldalnet\WebshopAiDefault\Catalog;

use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopProductLegalInfoService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * A TERMÉKOLDAL SZAKASZAI ÉS BESZÚRÁSI PONTJAI (2026-11-27, bővítési terv 6. lépés).
 *
 * Szakaszok helyenként (`products/sections/*`): top (címsor), main (a három oszlop: galéria, tulajdonságok, vásárlás —
 * saját oszlop-osztállyal), after_main (ragadós kosársáv), wide (a lap teljes szélességében: másodlagos galéria),
 * bottom (fülek, kapcsolódó és hasonló termékek). A projekt a `WebshopServiceProvider`-éből:
 *
 *     WebshopProductPage::section('allergens', 'webshop.product.allergens', 'bottom', 15); // új szakasz a fülek után
 *     WebshopProductPage::replace('details', 'webshop.product.details');                   // saját nézet egy szakaszra
 *     WebshopProductPage::remove('similar');
 *     WebshopProductPage::slot('buy.after_price', 'webshop-pickup::product.earliest');      // beszúrás egy szakaszba
 *
 * Beszúrási pontok: heading.after, buy.after_price, buy.before_actions, buy.after_actions. A szakaszok és a
 * beszúrt nézetek a termékoldal összes változóját látják ($product, $ws, …).
 *
 * FÜLEK (2026-11-27): a fülsor (`tabs` szakasz) is regiszterből épül — a beépített négy fül (desc, legal-info, reviews,
 * docs) mellé saját fül tehető, egy fül cserélhető vagy kivehető, a fülsor lemásolása nélkül:
 *
 *     WebshopProductPage::tab('faq', 'Gyakori kérdések', 'webshop.product.faq-tab', 25,
 *         fn ($product) => $product->category_id === 5);                               // új fül a Termékinformációk után
 *     WebshopProductPage::replaceTab('legal-info', 'webshop.product.legal-info');      // saját tartalom egy fülre
 *     WebshopProductPage::removeTab('docs');
 *
 * A fül nézete a termékoldal összes változóját látja. A projekt saját termékoldala (árnyék) is a `tabs($product)`
 * listából rajzolhat, így a modulok fülei ott is megjelennek.
 */
class WebshopProductPage
{
    public const REGIONS = ['top', 'main', 'after_main', 'wide', 'bottom'];

    /** A beépített szakaszok: kulcs => [nézet, hely, sorrend, oszlop-osztály (main)] */
    private const BUILT_IN = [
        'heading' => ['site.webshop.products.sections.heading', 'top', 10, ''],
        'gallery' => ['site.webshop.products.sections.gallery', 'main', 10, 'col-lg-4 col-md-6 mb-4 order-1'],
        'details' => ['site.webshop.products.sections.details', 'main', 20, 'col-lg-4 col-md-12 mb-4 order-3 order-lg-2'],
        'buy' => ['site.webshop.products.sections.buy', 'main', 30, 'col-lg-4 col-md-6 mb-4 order-2 order-lg-3'],
        'sticky_buy' => ['site.webshop.products.sections.sticky-buy', 'after_main', 10, ''],
        'extra_gallery' => ['site.webshop.products.sections.extra-gallery', 'wide', 10, ''],
        'tabs' => ['site.webshop.products.sections.tabs', 'bottom', 10, ''],
        'related' => ['site.webshop.products.sections.related', 'bottom', 20, ''],
        'similar' => ['site.webshop.products.sections.similar', 'bottom', 30, ''],
    ];

    /** @var array<string, array{view: string, region: string, sort: int, width: string, visible: ?\Closure}> */
    private static array $custom = [];

    /** @var array<string, true> */
    private static array $removed = [];

    /** @var array<string, array<int, array{view: string, sort: int, visible: ?\Closure}>> */
    private static array $slots = [];

    /** @var array<string, array{label: string|\Closure, view: string, sort: int, visible: ?\Closure, badge: ?\Closure}> */
    private static array $customTabs = [];

    /** @var array<string, true> */
    private static array $removedTabs = [];

    /** Új vagy cserélt szakasz (azonos kulcs lecseréli a beépítettet). */
    public static function section(string $key, string $view, string $region = 'bottom', int $sort = 500, string $width = '', ?\Closure $visible = null): void
    {
        self::$custom[$key] = ['view' => $view, 'region' => in_array($region, self::REGIONS, true) ? $region : 'bottom', 'sort' => $sort, 'width' => $width, 'visible' => $visible];
        unset(self::$removed[$key]);
    }

    /** Egy beépített szakasz nézetének cseréje (a helye és a sorrendje marad). */
    public static function replace(string $key, string $view): void
    {
        $current = self::all()[$key] ?? null;
        self::section($key, $view, $current['region'] ?? 'bottom', $current['sort'] ?? 500, $current['width'] ?? '', $current['visible'] ?? null);
    }

    public static function remove(string $key): void
    {
        self::$removed[$key] = true;
    }

    /** Nézet egy beszúrási pontra (pl. 'buy.after_price'); a láthatóság a terméktől függhet. */
    public static function slot(string $slot, string $view, int $sort = 100, ?\Closure $visible = null): void
    {
        self::$slots[$slot][] = ['view' => $view, 'sort' => $sort, 'visible' => $visible];
    }

    /**
     * Új vagy cserélt fül (azonos kulcs lecseréli a beépítettet). A kulcs a fül HTML-azonosítója is (#kulcs).
     *
     * @param string|\Closure $label  felirat vagy fordítási kulcs; Closure: fn (WebshopProduct $product): string
     * @param \Closure|null   $visible fn (WebshopProduct $product): bool — üresen mindig látszik
     * @param \Closure|null   $badge   fn (WebshopProduct $product): int|string|null — a felirat melletti szám (pl. vélemények)
     */
    public static function tab(string $key, string|\Closure $label, string $view, int $sort = 500, ?\Closure $visible = null, ?\Closure $badge = null): void
    {
        self::$customTabs[$key] = ['label' => $label, 'view' => $view, 'sort' => $sort, 'visible' => $visible, 'badge' => $badge];
        unset(self::$removedTabs[$key]);
    }

    /** Egy fül tartalmának cseréje (a felirata, a helye és a láthatósága marad). */
    public static function replaceTab(string $key, string $view): void
    {
        $current = self::allTabs()[$key] ?? null;
        self::tab($key, $current['label'] ?? $key, $view, $current['sort'] ?? 500, $current['visible'] ?? null, $current['badge'] ?? null);
    }

    public static function removeTab(string $key): void
    {
        self::$removedTabs[$key] = true;
    }

    /** @return array<string, array{label: string|\Closure, view: string, sort: int, visible: ?\Closure, badge: ?\Closure}> */
    public static function allTabs(): array
    {
        $tabs = array_merge(self::builtInTabs(), self::$customTabs);

        return array_diff_key($tabs, self::$removedTabs);
    }

    /**
     * A termék látható fülei sorrendben, feloldott felirattal.
     *
     * @return array<int, array{key: string, label: string, view: string, badge: int|string|null}>
     */
    public static function tabs(WebshopProduct $product): array
    {
        $tabs = self::allTabs();
        uasort($tabs, fn ($a, $b) => $a['sort'] <=> $b['sort']);
        $list = [];
        foreach ($tabs as $key => $tab) {
            if ($tab['visible'] && !($tab['visible'])($product)) {
                continue;
            }
            $label = $tab['label'] instanceof \Closure ? (string) ($tab['label'])($product) : (string) __($tab['label']);
            $badge = $tab['badge'] ? ($tab['badge'])($product) : null;
            $list[] = ['key' => $key, 'label' => $label, 'view' => $tab['view'], 'badge' => $badge === 0 || $badge === '' ? null : $badge];
        }

        return $list;
    }

    /** A beépített fülek (a régi fülsor sorrendjében és feltételeivel). */
    private static function builtInTabs(): array
    {
        $setting = fn (string $key) => WebshopSettingsService::get($key) === 'true';

        return [
            'desc' => ['label' => 'webshop::product.tabs.description', 'view' => 'site.webshop.products.tabs.description', 'sort' => 10,
                'visible' => null, 'badge' => null],
            // kötelező termékinformációk (GPSR, élelmiszer, CLP …): a vásárlás előtt elérhetőnek kell lenniük
            'legal-info' => ['label' => 'webshop::product.tabs.legal_info', 'view' => 'site.webshop.products.tabs.legal-info', 'sort' => 20,
                'visible' => fn (WebshopProduct $product) => WebshopProductLegalInfoService::hasInfo($product), 'badge' => null],
            'reviews' => ['label' => 'webshop::product.tabs.reviews', 'view' => 'site.webshop.products.tabs.reviews', 'sort' => 30,
                'visible' => fn () => $setting('site_product_reviews_enabled'),
                'badge' => fn (WebshopProduct $product) => $product->reviews()->active()->count() ?: null],
            'docs' => ['label' => 'webshop::product.tabs.documents', 'view' => 'site.webshop.products.tabs.documents', 'sort' => 40,
                'visible' => fn (WebshopProduct $product) => $setting('product_document_upload_enabled') && $product->productDocuments->isNotEmpty(),
                'badge' => null],
        ];
    }

    /** Teszteknek. */
    public static function flush(): void
    {
        self::$custom = [];
        self::$removed = [];
        self::$slots = [];
        self::$customTabs = [];
        self::$removedTabs = [];
    }

    /** @return array<string, array{view: string, region: string, sort: int, width: string, visible: ?\Closure}> */
    public static function all(): array
    {
        $sections = [];
        foreach (self::BUILT_IN as $key => [$view, $region, $sort, $width]) {
            $sections[$key] = ['view' => $view, 'region' => $region, 'sort' => $sort, 'width' => $width, 'visible' => null];
        }
        foreach (self::$custom as $key => $section) {
            $sections[$key] = $section;
        }

        return array_diff_key($sections, self::$removed);
    }

    /**
     * A termék látható szakaszai helyenként, sorrendben.
     *
     * @return array<string, array<int, array{key: string, view: string, width: string}>>
     */
    public static function layout(WebshopProduct $product): array
    {
        $regions = array_fill_keys(self::REGIONS, []);
        $sections = self::all();
        uasort($sections, fn ($a, $b) => $a['sort'] <=> $b['sort']);
        foreach ($sections as $key => $section) {
            if ($section['visible'] && !($section['visible'])($product)) {
                continue;
            }
            $regions[$section['region']][] = ['key' => $key, 'view' => $section['view'], 'width' => $section['width']];
        }

        return $regions;
    }

    /** @return array<int, string> egy beszúrási pont nézetei sorrendben */
    public static function slotViews(string $slot, ?WebshopProduct $product = null): array
    {
        $entries = self::$slots[$slot] ?? [];
        usort($entries, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return array_values(array_map(
            fn ($entry) => $entry['view'],
            array_filter($entries, fn ($entry) => !$entry['visible'] || !$product || ($entry['visible'])($product))
        ));
    }
}
