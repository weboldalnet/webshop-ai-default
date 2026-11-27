<?php

namespace Weboldalnet\WebshopAiDefault\Extensions;

/**
 * Saját menüpontok a Webshop admin menüjébe (2026-11-27): a modulok (pl. webshop-pickup) és a projektek a saját admin
 * oldalaikat a csomag menüjének módosítása nélkül vehetik fel.
 *
 *     WebshopAdminMenu::add('Átvételi helyek', fn () => route('admin.webshop.pickup.locations.index'), 60);
 */
class WebshopAdminMenu
{
    /** @var array<int, array{label: string, url: string|\Closure, sort: int, visible: ?\Closure}> */
    private static array $items = [];

    /**
     * @param string|\Closure $url        cím vagy azt adó függvény (az útvonalak a regisztrációkor még nem mindig élnek)
     * @param int             $sort       sorrend a Termékek utáni blokkban (kisebb előbb)
     * @param \Closure|null   $visible    láthatóság (pl. csak bekapcsolt modulnál)
     */
    public static function add(string $label, string|\Closure $url, int $sort = 100, ?\Closure $visible = null): void
    {
        self::$items[] = ['label' => $label, 'url' => $url, 'sort' => $sort, 'visible' => $visible];
    }

    /** @return array<int, array{label: string, url: string}> */
    public static function items(): array
    {
        $items = array_filter(self::$items, fn ($item) => !$item['visible'] || ($item['visible'])());
        usort($items, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return array_map(fn ($item) => [
            'label' => $item['label'],
            'url' => $item['url'] instanceof \Closure ? (string) ($item['url'])() : $item['url'],
        ], $items);
    }

    /** Teszteknek. */
    public static function flush(): void
    {
        self::$items = [];
    }
}
