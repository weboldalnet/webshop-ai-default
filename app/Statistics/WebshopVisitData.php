<?php

namespace Weboldalnet\WebshopAiDefault\Statistics;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * A LÁTOGATÁSI STATISZTIKA ADATAI (2026-11-27) a core látogatásnaplójából (App\Models\PageVisit, `page_visits`),
 * SQL-összesítéssel. Oldalletöltés: a sima oldalmegnyitás és a cikkolvasás sora (a gombkattintás-sorok nem); látogató:
 * egy munkamenet. A robotok (is_bot) csak a robot-mutatókban szerepelnek. IP-címet a napló nem tárol.
 *
 * Régebbi core-on (nincs PageVisit vagy nincs robotjelölés) az `available()` hamis, és a Látogatások fül üres marad.
 */
class WebshopVisitData
{
    /** A naplóban a gombkattintások sorai (nem oldalletöltések). */
    private const CLICK_TYPES = ['click_phone', 'click_email', 'click_map'];

    private static ?bool $available = null;

    /** @var array<string, mixed> */
    private array $cache = [];

    public function __construct(private readonly WebshopStatPeriod $period)
    {
    }

    public static function available(): bool
    {
        if (self::$available !== null) {
            return self::$available;
        }
        if (!class_exists(\App\Models\PageVisit::class)) {
            return self::$available = false;
        }

        try {
            $model = new \App\Models\PageVisit();

            return self::$available = Schema::connection($model->getConnectionName())->hasColumn('page_visits', 'is_bot');
        } catch (\Throwable) {
            return self::$available = false;
        }
    }

    /** Teszteknek. */
    public static function flush(): void
    {
        self::$available = null;
    }

    /** Az időszak oldalletöltései (alapból csak valódi látogatók). */
    public function query(?WebshopStatPeriod $period = null, bool $bots = false): Builder
    {
        $period ??= $this->period;

        return \App\Models\PageVisit::query()
            ->whereBetween('created_at', [$period->from, $period->to])
            ->where(fn ($q) => $q->whereNull('content_type')->orWhereNotIn('content_type', self::CLICK_TYPES))
            ->where('is_bot', $bots);
    }

    /** @return array{visitors: int, pageviews: int, bot_pageviews: int} */
    public function totals(?WebshopStatPeriod $period = null): array
    {
        $key = 'totals:' . ($period ? $period->label() : 'current');

        return $this->cache[$key] ??= (function () use ($period) {
            $row = $this->query($period)->selectRaw('count(distinct session_id) as visitors, count(*) as pageviews')->first();

            return [
                'visitors' => (int) ($row->visitors ?? 0),
                'pageviews' => (int) ($row->pageviews ?? 0),
                'bot_pageviews' => (int) $this->query($period, true)->count(),
            ];
        })();
    }

    /** @return array<string, array{visitors: int, pageviews: int}> ÉÉÉÉ-HH => …, az időszak végéig tartó 12 hónap */
    public function monthly(): array
    {
        return $this->cache['monthly'] ??= (function () {
            $months = $this->period->months();
            $from = $this->period->to->copy()->startOfMonth()->subMonths(count($months) - 1);
            $rows = \App\Models\PageVisit::query()
                ->whereBetween('created_at', [$from, $this->period->to])
                ->where(fn ($q) => $q->whereNull('content_type')->orWhereNotIn('content_type', self::CLICK_TYPES))
                ->where('is_bot', false)
                ->selectRaw("to_char(created_at, 'YYYY-MM') as bucket, count(distinct session_id) as visitors, count(*) as pageviews")
                ->groupBy('bucket')
                ->get();

            return $this->fill(array_keys($months), $rows);
        })();
    }

    /** @return array<string, array{visitors: int, pageviews: int}> napi (vagy heti) kulcs => … */
    public function daily(): array
    {
        return $this->cache['daily'] ??= (function () {
            $expression = $this->period->resolution() === 'week'
                ? "to_char(date_trunc('week', created_at), 'YYYY-MM-DD')"
                : "to_char(created_at, 'YYYY-MM-DD')";
            $rows = $this->query()
                ->selectRaw("$expression as bucket, count(distinct session_id) as visitors, count(*) as pageviews")
                ->groupBy('bucket')
                ->get();

            return $this->fill(array_keys($this->period->buckets()), $rows);
        })();
    }

    /** @return array<int, int> 1 (hétfő) … 7 (vasárnap) => oldalletöltés */
    public function byWeekday(): array
    {
        return $this->cache['weekday'] ??= $this->countBy('extract(isodow from created_at)', array_fill(1, 7, 0));
    }

    /** @return array<int, int> 0 … 23 óra => oldalletöltés */
    public function byHour(): array
    {
        return $this->cache['hour'] ??= $this->countBy('extract(hour from created_at)', array_fill(0, 24, 0));
    }

    /** @return array<string, int> útvonal => oldalletöltés */
    public function byPath(): array
    {
        return $this->cache['path'] ??= $this->query()
            ->selectRaw('page_url, count(*) as cnt')
            ->groupBy('page_url')
            ->pluck('cnt', 'page_url')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** @return array<string, int> forrás felirata => egyedi látogató */
    public function visitorsBySource(): array
    {
        return $this->cache['source'] ??= (function () {
            $result = [];
            $rows = $this->query()->selectRaw('source, count(distinct session_id) as cnt')->groupBy('source')->get();
            foreach ($rows as $row) {
                $label = self::sourceLabel($row->source);
                $result[$label] = ($result[$label] ?? 0) + (int) $row->cnt;
            }

            return $result;
        })();
    }

    /** @return array<string, int> eszköz => egyedi látogató */
    public function visitorsByDevice(): array
    {
        return $this->cache['device'] ??= (function () {
            $labels = ['desktop' => 'Asztali gép', 'tablet' => 'Tablet', 'mobile' => 'Mobil'];
            $result = [];
            $rows = $this->query()->selectRaw('device, count(distinct session_id) as cnt')->groupBy('device')->get();
            foreach ($rows as $row) {
                $label = $labels[$row->device] ?? 'Nincs adat';
                $result[$label] = ($result[$label] ?? 0) + (int) $row->cnt;
            }

            return $result;
        })();
    }

    /** @return array<string, int> robot neve => oldalletöltés */
    public function botPageviews(): array
    {
        return $this->cache['bots'] ??= $this->query(null, true)
            ->selectRaw("coalesce(nullif(bot_name, ''), 'Ismeretlen') as name, count(*) as cnt")
            ->groupBy('name')
            ->pluck('cnt', 'name')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** A forrás egységes felirata (a rendelésekével azonos): (direct) → Közvetlen, üres → Nincs adat. */
    public static function sourceLabel(?string $source): string
    {
        $source = trim((string) $source);

        return $source === '' ? 'Nincs adat' : ($source === '(direct)' ? 'Közvetlen' : $source);
    }

    private function countBy(string $expression, array $initial): array
    {
        $rows = $this->query()->selectRaw("$expression as bucket, count(*) as cnt")->groupBy('bucket')->get();
        foreach ($rows as $row) {
            $initial[(int) $row->bucket] = (int) $row->cnt;
        }

        return $initial;
    }

    private function fill(array $keys, $rows): array
    {
        $result = array_fill_keys($keys, ['visitors' => 0, 'pageviews' => 0]);
        foreach ($rows as $row) {
            if (isset($result[$row->bucket])) {
                $result[$row->bucket] = ['visitors' => (int) $row->visitors, 'pageviews' => (int) $row->pageviews];
            }
        }

        return $result;
    }
}
