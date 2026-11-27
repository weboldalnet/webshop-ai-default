<?php

namespace Weboldalnet\WebshopAiDefault\Statistics;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * A statisztika időszaka (2026-11-27): napra kerekített kezdet és vég, és az összevetéshez az előző, ugyanilyen hosszú
 * időszak. Alapértelmezés: a folyó hónap első napjától máig.
 */
class WebshopStatPeriod
{
    /** Ennél hosszabb időszakban a „napi” grafikon heti bontásra vált, különben olvashatatlan lenne. */
    public const MAX_DAILY_DAYS = 93;

    /** A leghosszabb lekérdezhető időszak (napokban). */
    public const MAX_DAYS = 3 * 366;

    public function __construct(public readonly Carbon $from, public readonly Carbon $to)
    {
    }

    public static function make($from, $to): self
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->endOfDay();
        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }
        if ($start->diffInDays($end) > self::MAX_DAYS) {
            $start = $end->copy()->subDays(self::MAX_DAYS)->startOfDay();
        }

        return new self($start, $end);
    }

    public static function currentMonth(): self
    {
        return self::make(now()->startOfMonth(), now());
    }

    /** A `from` / `to` (ÉÉÉÉ-HH-NN) paraméterekből; hibás dátumnál a folyó hónap. */
    public static function fromRequest(Request $request): self
    {
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');
        $valid = fn (string $date) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;

        if (!$valid($from) || !$valid($to)) {
            return self::currentMonth();
        }

        return self::make($from, $to);
    }

    /** Az előző, ugyanannyi napos időszak (összevetéshez). */
    public function previous(): self
    {
        $days = $this->days();
        $end = $this->from->copy()->subDay()->endOfDay();

        return new self($end->copy()->subDays($days - 1)->startOfDay(), $end);
    }

    public function days(): int
    {
        return (int) $this->from->copy()->startOfDay()->diffInDays($this->to->copy()->startOfDay()) + 1;
    }

    /** Napi (vagy hosszú időszakban heti) bontás. */
    public function resolution(): string
    {
        return $this->days() > self::MAX_DAILY_DAYS ? 'week' : 'day';
    }

    /**
     * Az időszak napjai vagy hetei, kulcs => felirat sorrendben (a grafikon x tengelye).
     *
     * @return array<string, string>
     */
    public function buckets(): array
    {
        $buckets = [];
        $cursor = $this->from->copy()->startOfDay();
        $weekly = $this->resolution() === 'week';
        if ($weekly) {
            $cursor = $cursor->startOfWeek(Carbon::MONDAY);
        }

        while ($cursor->lte($this->to)) {
            // heti bontásnál a hét első napja (a grafikon címe jelzi, hogy heti)
            $buckets[$this->bucketKey($cursor)] = $cursor->format('m.d.');
            $weekly ? $cursor->addWeek() : $cursor->addDay();
        }

        return $buckets;
    }

    /** Egy időpont napi / heti kulcsa (ugyanaz, mint a `buckets()` kulcsai). */
    public function bucketKey($date): string
    {
        $date = Carbon::parse($date);

        return $this->resolution() === 'week' ? $date->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d') : $date->format('Y-m-d');
    }

    /**
     * Az időszak végéig tartó 12 hónap, kulcs (ÉÉÉÉ-HH) => felirat (ÉÉÉÉ.HH).
     *
     * @return array<string, string>
     */
    public function months(int $count = 12): array
    {
        $months = [];
        $cursor = $this->to->copy()->startOfMonth()->subMonths($count - 1);
        for ($i = 0; $i < $count; $i++) {
            $months[$cursor->format('Y-m')] = $cursor->format('Y.m');
            $cursor->addMonth();
        }

        return $months;
    }

    public function label(): string
    {
        return $this->from->format('Y.m.d.') . ' – ' . $this->to->format('Y.m.d.');
    }
}
