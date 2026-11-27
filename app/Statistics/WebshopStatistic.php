<?php

namespace Weboldalnet\WebshopAiDefault\Statistics;

/**
 * EGY STATISZTIKAI MUTATÓ (2026-11-27) — Webshop › Statisztika. Egy mutató egy osztály: cím, megjelenítés (csempék,
 * vonal-, kör- vagy oszlopdiagram) és egy `data()`, ami a közös adatkörből (WebshopStatContext) számol.
 *
 * A projekt vagy egy modul saját mutatót a `WebshopStatistics::register()`-rel vagy a `config/webshop.php` ›
 * `statistics` listájával jegyez be — a csomag módosítása nélkül (pl. a cukrászdánál átvétel üzletenként).
 *
 * A `data()` alakja a megjelenítés szerint:
 *  - tiles: ['tiles' => [['label' => …, 'value' => float|int, 'format' => count|money|percent, 'previous' => ?float,
 *            'hint' => ?string, 'icon' => ?string, 'tone' => ?good|warn|bad], …]]
 *  - line:  ['categories' => [felirat, …], 'series' => [['name' => …, 'data' => [szám, …]], …]]
 *  - pie:   ['labels' => [felirat, …], 'values' => [szám, …]]
 *  - bar:   ['labels' => [felirat, …], 'values' => [szám, …]] (vízszintes oszlopok; column: ugyanez függőlegesen)
 * Üres adatnál (`values` csupa nulla vagy üres) a kártya „Nincs adat az időszakban” feliratot mutat.
 */
abstract class WebshopStatistic
{
    public const CHART_TILES = 'tiles';
    public const CHART_LINE = 'line';
    public const CHART_PIE = 'pie';
    public const CHART_BAR = 'bar';
    /** Függőleges oszlopok (pl. órák szerint) — ugyanaz az adatalak, mint a bar-é. */
    public const CHART_COLUMN = 'column';

    public const FORMAT_COUNT = 'count';
    public const FORMAT_MONEY = 'money';
    public const FORMAT_PERCENT = 'percent';
    /** Tizedes szám mértékegység nélkül (pl. oldal / látogató). */
    public const FORMAT_DECIMAL = 'decimal';

    /** Egyedi kulcs (a mutató HTML-azonosítója is). */
    abstract public function key(): string;

    abstract public function title(): string;

    /** @return array<string, mixed> */
    abstract public function data(WebshopStatContext $context): array;

    public function chart(): string
    {
        return self::CHART_PIE;
    }

    /** Az értékek formája a tengelyen és a súgóban. */
    public function format(): string
    {
        return self::FORMAT_COUNT;
    }

    /** Melyik fülön jelenik meg: orders (Rendelések) vagy visits (Látogatások). */
    public function tab(): string
    {
        return 'orders';
    }

    /** Szélesség a 12 oszlopos rácsban (asztali nézet): 12 teljes, 6 fél, 4 harmad. */
    public function width(): int
    {
        return match ($this->chart()) {
            self::CHART_TILES => 12,
            self::CHART_LINE, self::CHART_BAR, self::CHART_COLUMN => 6,
            default => 4,
        };
    }

    /** Sorrend a fülön belül (kisebb előbb). */
    public function sort(): int
    {
        return 500;
    }

    /** Rövid magyarázat a kártya címe alatt (nem kötelező). */
    public function hint(): ?string
    {
        return null;
    }

    /** Megjelenjen-e (pl. csak többnyelvű boltban a nyelvi megoszlás). */
    public function visible(WebshopStatContext $context): bool
    {
        return true;
    }
}
