<?php

namespace Weboldalnet\WebshopAiDefault\Statistics\Orders;

use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTranslationService;
use Weboldalnet\WebshopAiDefault\Statistics\HungarianCounty;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;

/**
 * A rendelések megoszlása egy szempont szerint (2026-11-27): szállítási és fizetési mód, ország, megye, település,
 * magánszemély / cég, regisztrált / vendég, új / visszatérő, státusz, típus, nyelv, érkezési forrás.
 * A státusz a lemondott és sikertelen rendelésekkel együtt, a típus az ajánlatkérésekkel együtt; a többi a bevételbe
 * számító rendelésekből.
 */
class OrderBreakdownStatistic extends WebshopStatistic
{
    /** Ennél több szeletnél a maradék „Egyéb” lesz. */
    private const MAX_SLICES = 8;

    private const TITLES = [
        'shipping' => 'Szállítási módok',
        'payment' => 'Fizetési módok',
        'country' => 'Országok',
        'county' => 'Megyék',
        'city' => 'Települések',
        'customer_type' => 'Magánszemély / cég',
        'registration' => 'Regisztrált / vendég',
        'returning' => 'Új / visszatérő vásárló',
        'status' => 'Rendelések státusza',
        'type' => 'Rendelés típusa',
        'locale' => 'Rendelés nyelve',
        'source' => 'Rendelések érkezési forrás szerint',
        'source_total' => 'Rendelések összege érkezési forrás szerint',
    ];

    private const HINTS = [
        'county' => 'A számlázási irányítószám alapján (megyehatárnál közelítő)',
        'city' => 'Számlázási település',
        'customer_type' => 'Cég: cégnévvel vagy adószámmal rendelt',
        'returning' => 'Visszatérő: korábban már rendelt ezzel az e-mail-címmel',
        'status' => 'Lemondott és sikertelen rendelésekkel együtt',
        'type' => 'Ajánlatkérésekkel együtt',
        'source' => 'A látogató első érkezése a munkamenetben (2026-11-27 óta rögzítve)',
        'source_total' => 'A látogató első érkezése a munkamenetben (2026-11-27 óta rögzítve)',
    ];

    private const COUNTRIES = [
        'HU' => 'Magyarország', 'AT' => 'Ausztria', 'SK' => 'Szlovákia', 'RO' => 'Románia', 'HR' => 'Horvátország',
        'SI' => 'Szlovénia', 'RS' => 'Szerbia', 'UA' => 'Ukrajna', 'DE' => 'Németország', 'CZ' => 'Csehország',
        'PL' => 'Lengyelország', 'IT' => 'Olaszország', 'FR' => 'Franciaország', 'GB' => 'Egyesült Királyság',
        'NL' => 'Hollandia', 'BE' => 'Belgium', 'ES' => 'Spanyolország', 'CH' => 'Svájc', 'US' => 'Egyesült Államok',
    ];

    public function __construct(private readonly string $dimension = 'shipping', private readonly int $sortOrder = 20)
    {
    }

    public function key(): string
    {
        return 'orders-by-' . str_replace('_', '-', $this->dimension);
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
        return in_array($this->dimension, ['source', 'source_total'], true) ? self::CHART_BAR : self::CHART_PIE;
    }

    public function format(): string
    {
        return $this->dimension === 'source_total' ? self::FORMAT_MONEY : self::FORMAT_COUNT;
    }

    public function width(): int
    {
        return $this->chart() === self::CHART_BAR ? 6 : 4;
    }

    public function sort(): int
    {
        return $this->sortOrder;
    }

    public function visible(WebshopStatContext $context): bool
    {
        return match ($this->dimension) {
            'registration' => WebshopStatContext::hasColumn('webshop_orders', 'commerce_user_id'),
            'locale' => WebshopStatContext::hasColumn('webshop_orders', 'locale') && WebshopTranslationService::isMultiLanguage(),
            'source', 'source_total' => WebshopStatContext::hasColumn('webshop_orders', 'source'),
            default => true,
        };
    }

    public function data(WebshopStatContext $context): array
    {
        $orders = match ($this->dimension) {
            'status' => $context->orders()->where('type', WebshopOrder::TYPE_ORDER),
            'type' => $context->orders(),
            default => $context->validOrders(),
        };

        $firstOrderAt = $this->dimension === 'returning' ? $context->firstOrderAt() : [];
        $counts = [];
        foreach ($orders as $order) {
            $label = $this->labelOf($order, $firstOrderAt);
            $counts[$label] = ($counts[$label] ?? 0) + ($this->dimension === 'source_total' ? $order['total'] : 1);
        }

        arsort($counts);
        if (count($counts) > self::MAX_SLICES) {
            $top = array_slice($counts, 0, self::MAX_SLICES - 1, true);
            $top['Egyéb'] = array_sum(array_slice($counts, self::MAX_SLICES - 1));
            $counts = $top;
        }

        return [
            'labels' => array_map('strval', array_keys($counts)),
            'values' => array_map(fn ($v) => is_float($v) ? round($v, 0) : $v, array_values($counts)),
        ];
    }

    private function labelOf(array $order, array $firstOrderAt): string
    {
        switch ($this->dimension) {
            case 'shipping':
                return $order['shipping_method'] !== '' ? WebshopCommerceService::getShippingMethodLabel($order['shipping_method']) : 'Nincs megadva';
            case 'payment':
                return $order['payment_method'] !== '' ? WebshopCommerceService::getPaymentMethodLabel($order['payment_method']) : 'Nincs megadva';
            case 'country':
                $code = $order['country'] !== '' ? $order['country'] : 'HU';

                return self::COUNTRIES[$code] ?? $code;
            case 'county':
                return HungarianCounty::fromZip($order['zip']) ?? 'Nincs megadva';
            case 'city':
                return self::cityLabel($order['city']);
            case 'customer_type':
                return $order['company'] ? 'Cég' : 'Magánszemély';
            case 'registration':
                return $order['registered'] ? 'Regisztrált' : 'Vendég';
            case 'returning':
                $first = $firstOrderAt[$order['email']] ?? null;

                return $first !== null && strtotime($first) < $order['created_at']->getTimestamp() ? 'Visszatérő' : 'Új vásárló';
            case 'status':
                return WebshopOrder::statusLabels()[$order['status']] ?? $order['status'];
            case 'type':
                return WebshopOrder::typeLabels()[$order['type']] ?? $order['type'];
            case 'locale':
                return strtoupper($order['locale'] !== '' ? $order['locale'] : WebshopTranslationService::defaultLocale());
            case 'source':
            case 'source_total':
                return $order['source'] !== '' ? ($order['source'] === '(direct)' ? 'Közvetlen' : $order['source']) : 'Nincs adat';
        }

        return '';
    }

    /** Egységes településnév: kisbetűs, felesleges szóközös vagy kerülettel írt változatok egy szeletbe. */
    private static function cityLabel(string $city): string
    {
        $city = trim(preg_replace('/\s+/', ' ', $city));
        if ($city === '') {
            return 'Nincs megadva';
        }
        if (preg_match('/^budapest\b/iu', $city)) {
            return 'Budapest';
        }

        return mb_convert_case(mb_strtolower($city), MB_CASE_TITLE);
    }
}
