<?php

namespace Weboldalnet\WebshopAiDefault\Catalog;

use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * TERMÉKJELVÉNYEK (2026-11-27): a termékkártyán (context 'card') és a termékoldalon ('page'). Egy jelvényforrás egy
 * függvény vagy meghívható osztály, ami a termékhez jelvényeket ad:
 *
 *     WebshopBadges::register(fn (WebshopProduct $product, string $context) => [
 *         ['label' => '2 munkanappal előre rendelhető', 'short' => '2 munkanap', 'icon' => 'fa-regular fa-calendar', 'tone' => 'light'],
 *     ]);
 *
 * A kártyán a `short` (ha van), a termékoldalon a `label` látszik. Tónus: light | primary | success | warning | danger.
 * Beépített: „Népszerű” (a legtöbbet eladott termékek, kapcsolható: site_badge_popular_enabled).
 */
class WebshopBadges
{
    public const TONES = ['light', 'primary', 'success', 'warning', 'danger', 'secondary', 'info', 'dark'];

    /** @var array<int, callable|string> */
    private static array $sources = [];

    private static ?array $popularIds = null;

    public static function register(callable|string $source): void
    {
        self::$sources[] = $source;
    }

    /** Teszteknek. */
    public static function flush(): void
    {
        self::$sources = [];
        self::$popularIds = null;
    }

    /**
     * @return array<int, array{label: string, short: string, icon: ?string, tone: string}>
     */
    public static function for(WebshopProduct $product, string $context = 'card'): array
    {
        $badges = [];
        foreach (array_merge([[self::class, 'popular']], (array) config('webshop.badges', []), self::$sources) as $source) {
            if (is_string($source) && class_exists($source)) {
                $source = app($source);
            }
            if (!is_callable($source)) {
                continue;
            }
            foreach ((array) $source($product, $context) as $badge) {
                if (!is_array($badge) || trim((string) ($badge['label'] ?? '')) === '') {
                    continue;
                }
                $badges[] = [
                    'label' => (string) $badge['label'],
                    'short' => (string) ($badge['short'] ?? $badge['label']),
                    'icon' => $badge['icon'] ?? null,
                    'tone' => in_array($badge['tone'] ?? '', self::TONES, true) ? $badge['tone'] : 'light',
                ];
            }
        }

        return $badges;
    }

    /** Beépített: „Népszerű” — az elmúlt 90 nap legtöbbet eladott termékei (a beállítás szerinti darabszám). */
    public static function popular(WebshopProduct $product, string $context): array
    {
        if (!WebshopSettingsService::getBool('site_badge_popular_enabled')) {
            return [];
        }
        self::$popularIds ??= self::popularIds((int) WebshopSettingsService::get('site_badge_popular_count', 8));

        return in_array((int) $product->id, self::$popularIds, true)
            ? [['label' => __('webshop::product.badges.popular'), 'icon' => 'fa-solid fa-fire', 'tone' => 'primary']]
            : [];
    }

    /** @return array<int, int> */
    private static function popularIds(int $count): array
    {
        return WebshopConnection::db()->table('public.webshop_order_items as i')
            ->join('public.webshop_orders as o', 'o.id', '=', 'i.order_id')
            ->whereNull('o.deleted_at')
            ->whereNotIn('o.status', ['cancelled', 'failed'])
            ->where('o.type', 'order')
            ->where('o.created_at', '>=', now()->subDays(90))
            ->whereNotNull('i.product_id')
            ->groupBy('i.product_id')
            ->orderByRaw('sum(i.quantity) desc')
            ->limit(max(1, $count))
            ->pluck('i.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
