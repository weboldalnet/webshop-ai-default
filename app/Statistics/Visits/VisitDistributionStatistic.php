<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Visits;

use Weboldalnet\WebshopAiDefault\Helpers\WebshopUrl;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopVisitData;

/**
 * A látogatások megoszlása (2026-11-27): a hét napjai és az órák szerint, oldaltípus, érkezési forrás, eszköz és
 * robottípus szerint. A robot-megoszlás a robotok sorait, a többi a valódi látogatókét mutatja.
 */
class VisitDistributionStatistic extends WebshopStatistic
{
    private const MAX_SLICES = 8;

    private const TITLES = [
        'weekday' => 'Oldalletöltések a hét napjai szerint',
        'hour' => 'Oldalletöltések órák szerint (0–23)',
        'page_type' => 'Oldalletöltések oldaltípus szerint',
        'source' => 'Látogatók érkezés szerint',
        'device' => 'Látogatók eszköz szerint',
        'bot' => 'Robotok oldalletöltései típus szerint',
    ];

    private const HINTS = [
        'source' => 'A munkamenet első érkezése (2026-11-27 óta rögzítve)',
        'device' => 'A böngésző azonosítója alapján (2026-11-27 óta rögzítve)',
        'bot' => 'A böngésző azonosítója alapján (2026-11-27 óta jelölve)',
    ];

    private const WEEKDAYS = [1 => 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap'];

    public function __construct(private readonly string $dimension = 'weekday', private readonly int $sortOrder = 20)
    {
    }

    public function key(): string
    {
        return 'visits-by-' . str_replace('_', '-', $this->dimension);
    }

    public function title(): string
    {
        return self::TITLES[$this->dimension] ?? $this->dimension;
    }

    public function hint(): ?string
    {
        return self::HINTS[$this->dimension] ?? null;
    }

    public function chart(): string
    {
        return match ($this->dimension) {
            'weekday', 'hour' => self::CHART_COLUMN,
            'page_type', 'source' => self::CHART_BAR,
            default => self::CHART_PIE,
        };
    }

    public function tab(): string
    {
        return 'visits';
    }

    public function sort(): int
    {
        return $this->sortOrder;
    }

    public function visible(WebshopStatContext $context): bool
    {
        return WebshopVisitData::available();
    }

    public function data(WebshopStatContext $context): array
    {
        $visits = $context->visits();

        switch ($this->dimension) {
            case 'weekday':
                $counts = [];
                foreach ($visits->byWeekday() as $day => $count) {
                    $counts[self::WEEKDAYS[$day]] = $count;
                }

                return self::shape($counts);
            case 'hour':
                $counts = [];
                foreach ($visits->byHour() as $hour => $count) {
                    $counts[(string) $hour] = $count;
                }

                return self::shape($counts);
            case 'page_type':
                $counts = [];
                foreach ($visits->byPath() as $path => $count) {
                    $type = self::pageType((string) $path);
                    $counts[$type] = ($counts[$type] ?? 0) + $count;
                }
                arsort($counts);

                return self::shape($counts);
            case 'source':
                return self::shape(self::top($visits->visitorsBySource(), 10));
            case 'device':
                return self::shape(self::top($visits->visitorsByDevice(), self::MAX_SLICES));
            case 'bot':
                return self::shape(self::top($visits->botPageviews(), self::MAX_SLICES));
        }

        return self::shape([]);
    }

    /** Egy útvonal oldaltípusa (a nyelvi előtag nélkül; a webshop útszavai nyelvenként a configból). */
    public static function pageType(string $path): string
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
        $locale = WebshopUrl::defaultLocale();
        if ($segments && $segments[0] !== $locale && in_array($segments[0], WebshopUrl::locales(), true)) {
            $locale = array_shift($segments);
        }
        if (!$segments) {
            return 'Kezdőoldal';
        }

        $accountPrefix = (string) (config('commerce-users.route_prefix', 'fiok') ?: 'fiok');
        if ($segments[0] === $accountPrefix || $segments[0] === 'account') {
            return 'Vásárlói fiók';
        }
        if ($segments[0] !== WebshopUrl::word('webshop', $locale)) {
            return 'Egyéb oldal';
        }

        $second = $segments[1] ?? null;

        return match (true) {
            $second === null => 'Webshop főoldal',
            $second === WebshopUrl::word('product', $locale) => 'Termékoldal',
            $second === WebshopUrl::word('category', $locale) => 'Kategóriaoldal',
            $second === WebshopUrl::word('search', $locale) => 'Keresés',
            $second === 'checkout' => 'Pénztár',
            $second === 'compare' => 'Összehasonlítás',
            default => 'Egyéb webshop-oldal',
        };
    }

    private static function top(array $counts, int $max): array
    {
        arsort($counts);
        if (count($counts) > $max) {
            $top = array_slice($counts, 0, $max - 1, true);
            $top['Egyéb'] = array_sum(array_slice($counts, $max - 1));

            return $top;
        }

        return $counts;
    }

    private static function shape(array $counts): array
    {
        return ['labels' => array_map('strval', array_keys($counts)), 'values' => array_values($counts)];
    }
}
