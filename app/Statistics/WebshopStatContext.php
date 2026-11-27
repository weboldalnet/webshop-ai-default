<?php

namespace Weboldalnet\WebshopAiDefault\Statistics;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrderItem;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopInvoiceRequestFactory;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * A STATISZTIKA KÖZÖS ADATKÖRE (2026-11-27): az időszak rendelései EGY lekérdezéssel (tételösszeggel együtt), a tételek
 * és a havi összesítő — a mutatók ebből számolnak, így egy oldalbetöltés néhány lekérdezés marad.
 *
 * Mi számít rendelésnek a bevételi mutatókban: `type = order`, és nem lemondott vagy sikertelen (a lemondottak és
 * sikertelenek külön csempén látszanak). Az ajánlatkérés (`type = quote`) csak a darabszámában és a típus szerinti
 * megoszlásban szerepel. A törölt (soft delete) rendelések kimaradnak.
 */
class WebshopStatContext
{
    /** Ezek a státuszok nem számítanak bele a bevételbe. */
    public const EXCLUDED_STATUSES = [WebshopOrder::STATUS_CANCELLED, WebshopOrder::STATUS_FAILED];

    private ?Collection $orders = null;

    private ?Collection $items = null;

    private ?array $monthly = null;

    private ?array $firstOrderAt = null;

    private ?self $previous = null;

    /** @var array<string, bool> */
    private static array $columns = [];

    public function __construct(public readonly WebshopStatPeriod $period)
    {
    }

    /** Az időszakban létrehozott összes (nem törölt) rendelés lekérdezése — saját mutatókhoz is. */
    public function ordersQuery(?WebshopStatPeriod $period = null): Builder
    {
        $period ??= $this->period;

        return WebshopOrder::query()->whereBetween('created_at', [$period->from, $period->to]);
    }

    /**
     * Az időszak összes rendelése könnyű sorokként (tömbök), a bontáshoz szükséges mezőkkel.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function orders(): Collection
    {
        return $this->orders ??= $this->loadOrders();
    }

    /** A bevételbe számító rendelések: `type = order`, nem lemondott és nem sikertelen. */
    public function validOrders(): Collection
    {
        return $this->orders()->filter(fn (array $o) => self::isValid($o))->values();
    }

    public static function isValid(array $order): bool
    {
        return $order['type'] === WebshopOrder::TYPE_ORDER && !in_array($order['status'], self::EXCLUDED_STATUSES, true);
    }

    /**
     * A bevételbe számító rendelések tételei: termék, kategória, darab, bruttó és nettó összeg.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function items(): Collection
    {
        return $this->items ??= $this->loadItems();
    }

    private ?WebshopVisitData $visits = null;

    /** A látogatási adatok (core látogatásnapló) az időszakra; régebbi core-on üres (WebshopVisitData::available). */
    public function visits(): WebshopVisitData
    {
        return $this->visits ??= new WebshopVisitData($this->period);
    }

    /** Az előző, ugyanilyen hosszú időszak adatköre (a csempék összevetéséhez). */
    public function previous(): self
    {
        return $this->previous ??= new self($this->period->previous());
    }

    /**
     * Havi rendelésszám és végösszeg az időszak végéig tartó 12 hónapra (bevételbe számító rendelések).
     *
     * @return array<string, array{count: int, total: float}>
     */
    public function monthly(): array
    {
        if ($this->monthly !== null) {
            return $this->monthly;
        }

        $months = $this->period->months();
        $from = Carbon::createFromFormat('Y-m-d', array_key_first($months) . '-01')->startOfDay();
        $rows = WebshopOrder::query()
            ->whereBetween('created_at', [$from, $this->period->to])
            ->where('type', WebshopOrder::TYPE_ORDER)
            ->whereNotIn('status', self::EXCLUDED_STATUSES)
            ->selectRaw("to_char(created_at, 'YYYY-MM') as ym, count(*) as cnt, coalesce(sum(total_price), 0) as total")
            ->groupBy('ym')
            ->get();

        $result = array_fill_keys(array_keys($months), ['count' => 0, 'total' => 0.0]);
        foreach ($rows as $row) {
            if (isset($result[$row->ym])) {
                $result[$row->ym] = ['count' => (int) $row->cnt, 'total' => (float) $row->total];
            }
        }

        return $this->monthly = $result;
    }

    /**
     * Az időszak vásárlóinak (e-mail-címeinek) legelső rendelése bármikor — az új / visszatérő bontáshoz.
     *
     * @return array<string, string> kisbetűs e-mail => első rendelés ideje
     */
    public function firstOrderAt(): array
    {
        if ($this->firstOrderAt !== null) {
            return $this->firstOrderAt;
        }

        $emails = $this->validOrders()->pluck('email')->filter()->unique()->values()->all();
        $first = [];
        foreach (array_chunk($emails, 500) as $chunk) {
            WebshopOrder::query()
                ->where('type', WebshopOrder::TYPE_ORDER)
                ->whereNotIn('status', self::EXCLUDED_STATUSES)
                ->whereIn(WebshopConnection::db()->raw('lower(customer_email)'), $chunk)
                ->selectRaw('lower(customer_email) as email, min(created_at) as first_at')
                ->groupBy(WebshopConnection::db()->raw('lower(customer_email)'))
                ->get()
                ->each(function ($row) use (&$first) {
                    $first[$row->email] = (string) $row->first_at;
                });
        }

        return $this->firstOrderAt = $first;
    }

    /** Megvan-e az oszlop (régebbi telepítésen a 2026-os oszlopok hiányozhatnak). */
    public static function hasColumn(string $table, string $column): bool
    {
        return self::$columns["$table.$column"] ??= WebshopConnection::schema()->hasColumn('public.' . $table, $column);
    }

    private function loadOrders(): Collection
    {
        $optional = array_values(array_filter(
            ['commerce_user_id', 'locale', 'source', 'adjustments'],
            fn (string $column) => self::hasColumn('webshop_orders', $column)
        ));

        $columns = array_merge([
            'id', 'type', 'status', 'total_price', 'shipping_cost', 'cod_fee', 'discount_amount', 'coupon_id', 'coupon_code',
            'payment_method', 'shipping_method', 'billing_data', 'shipping_data', 'customer_email', 'customer_company',
            'customer_tax_number', 'created_at',
        ], $optional);

        $orders = $this->ordersQuery()
            ->select($columns)
            ->selectSub(
                WebshopOrderItem::query()
                    ->selectRaw('coalesce(sum(total_price), 0)')
                    ->whereColumn('order_id', 'public.webshop_orders.id'),
                'items_total'
            )
            ->orderBy('id')
            ->get();

        return $orders->map(function (WebshopOrder $order) {
            $billing = $order->getBillingDataArray();
            $shipping = $order->getShippingDataArray();
            $adjustments = array_values(array_filter(
                (array) ($order->adjustments ?? []),
                fn ($line) => is_array($line) && isset($line['amount'])
            ));
            $adjustmentsTotal = array_sum(array_map(fn ($line) => (float) $line['amount'], $adjustments));
            $itemsTotal = (float) $order->getAttribute('items_total');
            $shippingCost = (float) ($order->shipping_cost ?? 0);
            $discount = (float) ($order->discount_amount ?? 0);
            $total = (float) $order->total_price;

            // utánvét-felár: a mentett, régi rendelésnél (null) a végösszeg magyarázatlan maradéka — mint a priceBreakdown()
            $codFee = $order->cod_fee !== null
                ? (float) $order->cod_fee
                : max(0.0, round($total - $itemsTotal - $shippingCost + $discount - $adjustmentsTotal, 2));

            return [
                'id' => (int) $order->id,
                'type' => (string) $order->type,
                'status' => (string) $order->status,
                'total' => $total,
                'items_total' => $itemsTotal,
                'shipping' => $shippingCost,
                'cod' => $codFee,
                'discount' => $discount,
                'coupon' => (bool) ($order->coupon_id || $order->coupon_code),
                'adjustments' => $adjustments,
                'payment_method' => (string) ($order->payment_method ?? ''),
                'shipping_method' => (string) ($order->shipping_method ?? ''),
                'zip' => trim((string) ($billing['zip'] ?? $shipping['zip'] ?? '')),
                'city' => trim((string) ($billing['city'] ?? $shipping['city'] ?? '')),
                'country' => strtoupper(trim((string) ($billing['country'] ?? $shipping['country'] ?? $shipping['parcel_shop_country'] ?? ''))),
                'email' => mb_strtolower(trim((string) $order->customer_email)),
                'company' => trim((string) $order->customer_company) !== '' || trim((string) $order->customer_tax_number) !== ''
                    || trim((string) ($billing['tax_number'] ?? '')) !== '',
                'registered' => !empty($order->getAttribute('commerce_user_id')),
                'locale' => (string) ($order->getAttribute('locale') ?? ''),
                'source' => (string) ($order->getAttribute('source') ?? ''),
                'created_at' => $order->created_at,
            ];
        });
    }

    private function loadItems(): Collection
    {
        $orderIds = $this->validOrders()->pluck('id')->all();
        if (!$orderIds) {
            return collect();
        }

        $hasVatKey = WebshopOrderItem::supportsVatKey();
        $defaultVatKey = WebshopInvoiceRequestFactory::vatKey();
        $items = collect();
        foreach (array_chunk($orderIds, 1000) as $chunk) {
            $items = $items->concat(
                WebshopOrderItem::query()
                    ->whereIn('order_id', $chunk)
                    ->get(array_merge(['order_id', 'product_id', 'product_name', 'quantity', 'total_price'], $hasVatKey ? ['vat_key'] : []))
            );
        }

        $categories = WebshopProduct::withTrashed()
            ->whereIn('id', $items->pluck('product_id')->filter()->unique()->values())
            ->pluck('category_id', 'id');

        return $items->map(function (WebshopOrderItem $item) use ($hasVatKey, $defaultVatKey, $categories) {
            $gross = (float) $item->total_price;
            $vatKey = $hasVatKey && $item->vat_key ? (string) $item->vat_key : $defaultVatKey;

            return [
                'order_id' => (int) $item->order_id,
                'product_id' => $item->product_id ? (int) $item->product_id : null,
                'product_name' => (string) $item->product_name,
                'category_id' => $item->product_id ? ($categories[$item->product_id] ?? null) : null,
                'quantity' => (int) $item->quantity,
                'gross' => $gross,
                'net' => self::netOf($gross, $vatKey),
            ];
        })->values();
    }

    /** Bruttóból nettó az áfakulcs szerint (AAM, TAM, 0%: a bruttó maga a nettó). */
    public static function netOf(float $gross, string $vatKey): float
    {
        $rate = is_numeric($vatKey) ? (float) $vatKey : 0.0;

        return $rate > 0 ? round($gross / (1 + $rate / 100), 2) : $gross;
    }
}
