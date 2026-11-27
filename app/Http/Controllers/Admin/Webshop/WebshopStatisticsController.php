<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Admin\Webshop;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistics;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatPeriod;

/**
 * Webshop › Statisztika (2026-11-27). A Webshop jog nyitja (a core a /webshop/* címeket ehhez köti); a mutatókat a
 * WebshopStatistics regiszter adja, így a projekt és a modulok saját mutatót tehetnek hozzá.
 */
class WebshopStatisticsController extends AdminExtendedController
{
    public const TABS = [
        'orders' => 'Rendelések',
        'visits' => 'Látogatások',
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'orders';
        $period = WebshopStatPeriod::fromRequest($request);
        $context = new WebshopStatContext($period);

        $cards = [];
        foreach (WebshopStatistics::forTab($tab, $context) as $statistic) {
            $cards[] = $this->card($statistic, $context);
        }

        return view('admin.webshop.statistics.index', [
            'tabs' => self::TABS,
            'tab' => $tab,
            'period' => $period,
            'presets' => $this->presets(),
            'cards' => $cards,
        ]);
    }

    /** @return array<string, mixed> */
    private function card(WebshopStatistic $statistic, WebshopStatContext $context): array
    {
        try {
            $data = $statistic->data($context);
            $error = false;
        } catch (\Throwable $e) {
            // egy hibás (pl. projektoldali) mutató ne vigye el az egész oldalt
            report($e);
            $data = [];
            $error = true;
        }

        return [
            'key' => preg_replace('/[^a-z0-9\-_]/i', '-', $statistic->key()),
            'title' => $data['title_override'] ?? $statistic->title(),
            'hint' => $statistic->hint(),
            'chart' => $statistic->chart(),
            'format' => $statistic->format(),
            'width' => max(3, min(12, $statistic->width())),
            'data' => $data,
            'error' => $error,
            'empty' => !$error && self::isEmpty($statistic->chart(), $data),
        ];
    }

    private static function isEmpty(string $chart, array $data): bool
    {
        return match ($chart) {
            WebshopStatistic::CHART_TILES => empty($data['tiles']),
            WebshopStatistic::CHART_LINE => collect($data['series'] ?? [])->flatMap(fn ($s) => (array) ($s['data'] ?? []))->filter()->isEmpty(),
            default => collect($data['values'] ?? [])->filter()->isEmpty(),
        };
    }

    /** Gyorsgombok: e hónap, előző hónap, elmúlt 30 nap, idei év, tavalyi év. */
    private function presets(): array
    {
        $today = now();

        return [
            'Ez a hónap' => [$today->copy()->startOfMonth(), $today],
            'Előző hónap' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'Elmúlt 30 nap' => [$today->copy()->subDays(29), $today],
            'Idei év' => [$today->copy()->startOfYear(), $today],
            'Tavalyi év' => [$today->copy()->subYear()->startOfYear(), $today->copy()->subYear()->endOfYear()],
        ];
    }
}
