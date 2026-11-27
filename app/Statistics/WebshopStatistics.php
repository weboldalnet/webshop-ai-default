<?php

namespace Weboldalnet\WebshopAiDefault\Statistics;

use Weboldalnet\WebshopAiDefault\Statistics\Orders\OrderBreakdownStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Orders\OrdersOverTimeStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Orders\OrderSummaryStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Orders\TopSellersStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Visits\SourceConversionStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Visits\VisitDistributionStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Visits\VisitsOverTimeStatistic;
use Weboldalnet\WebshopAiDefault\Statistics\Visits\VisitSummaryStatistic;

/**
 * A STATISZTIKA MUTATÓINAK REGISZTERE (2026-11-27). A csomag beépített mutatói, a `config/webshop.php` › `statistics`
 * listája és a `register()`-rel bejegyzettek együtt; a projekt a saját `WebshopServiceProvider`-éből bővít:
 *
 *     WebshopStatistics::register(\App\Webshop\Statistics\PickupByShopStatistic::class);
 *
 * Azonos kulcsú mutató felülírja a korábbit (így egy beépített is kicserélhető), a `remove()` kivesz egyet.
 */
class WebshopStatistics
{
    /** @var array<int, class-string<WebshopStatistic>|WebshopStatistic> */
    private static array $registered = [];

    /** @var array<int, string> */
    private static array $removed = [];

    /** @param class-string<WebshopStatistic>|WebshopStatistic $statistic */
    public static function register(string|WebshopStatistic $statistic): void
    {
        self::$registered[] = $statistic;
    }

    public static function remove(string $key): void
    {
        self::$removed[] = $key;
    }

    /** Teszteknek: a futás közben bejegyzettek törlése. */
    public static function flush(): void
    {
        self::$registered = [];
        self::$removed = [];
    }

    /** @return array<int, WebshopStatistic> */
    public static function builtIn(): array
    {
        return [
            new OrderSummaryStatistic(),

            new OrdersOverTimeStatistic(OrdersOverTimeStatistic::MEASURE_COUNT, 'month', 10),
            new OrdersOverTimeStatistic(OrdersOverTimeStatistic::MEASURE_COUNT, 'day', 11),
            new OrdersOverTimeStatistic(OrdersOverTimeStatistic::MEASURE_TOTAL, 'month', 12),
            new OrdersOverTimeStatistic(OrdersOverTimeStatistic::MEASURE_TOTAL, 'day', 13),
            new OrdersOverTimeStatistic(OrdersOverTimeStatistic::MEASURE_AVERAGE, 'month', 14),
            new OrdersOverTimeStatistic(OrdersOverTimeStatistic::MEASURE_AVERAGE, 'day', 15),

            new OrderBreakdownStatistic('shipping', 20),
            new OrderBreakdownStatistic('payment', 21),
            new OrderBreakdownStatistic('country', 22),
            new OrderBreakdownStatistic('county', 23),
            new OrderBreakdownStatistic('city', 24),
            new OrderBreakdownStatistic('customer_type', 25),
            new OrderBreakdownStatistic('registration', 26),
            new OrderBreakdownStatistic('returning', 27),
            new OrderBreakdownStatistic('status', 28),
            new OrderBreakdownStatistic('type', 29),
            new OrderBreakdownStatistic('locale', 30),
            new OrderBreakdownStatistic('source', 31),
            new OrderBreakdownStatistic('source_total', 32),

            new TopSellersStatistic(TopSellersStatistic::BY_PRODUCT_REVENUE, 40),
            new TopSellersStatistic(TopSellersStatistic::BY_PRODUCT_QUANTITY, 41),
            new TopSellersStatistic(TopSellersStatistic::BY_CATEGORY_REVENUE, 42),

            // Látogatások fül (a core látogatásnaplójából; régebbi core-on rejtve)
            new VisitSummaryStatistic(),
            new VisitsOverTimeStatistic(VisitsOverTimeStatistic::MEASURE_VISITORS, 'month', 10),
            new VisitsOverTimeStatistic(VisitsOverTimeStatistic::MEASURE_VISITORS, 'day', 11),
            new VisitsOverTimeStatistic(VisitsOverTimeStatistic::MEASURE_PAGEVIEWS, 'month', 12),
            new VisitsOverTimeStatistic(VisitsOverTimeStatistic::MEASURE_PAGEVIEWS, 'day', 13),
            new VisitDistributionStatistic('weekday', 20),
            new VisitDistributionStatistic('hour', 21),
            new VisitDistributionStatistic('page_type', 22),
            new VisitDistributionStatistic('source', 23),
            new VisitDistributionStatistic('device', 24),
            new VisitDistributionStatistic('bot', 25),
            new SourceConversionStatistic(SourceConversionStatistic::MODE_RATE, 30),
            new SourceConversionStatistic(SourceConversionStatistic::MODE_REVENUE, 31),
        ];
    }

    /**
     * Egy fül mutatói sorrendben (azonos kulcsnál a később bejegyzett nyer).
     *
     * @return array<int, WebshopStatistic>
     */
    public static function forTab(string $tab, WebshopStatContext $context): array
    {
        $byKey = [];
        foreach (array_merge(self::builtIn(), (array) config('webshop.statistics', []), self::$registered) as $entry) {
            $statistic = self::resolve($entry);
            if ($statistic && !in_array($statistic->key(), self::$removed, true)) {
                $byKey[$statistic->key()] = $statistic;
            }
        }

        $list = array_values(array_filter($byKey, fn (WebshopStatistic $s) => $s->tab() === $tab && $s->visible($context)));
        usort($list, fn (WebshopStatistic $a, WebshopStatistic $b) => $a->sort() <=> $b->sort());

        return $list;
    }

    private static function resolve(mixed $entry): ?WebshopStatistic
    {
        if ($entry instanceof WebshopStatistic) {
            return $entry;
        }
        if (is_string($entry) && class_exists($entry) && is_subclass_of($entry, WebshopStatistic::class)) {
            return app($entry);
        }

        return null;
    }
}
