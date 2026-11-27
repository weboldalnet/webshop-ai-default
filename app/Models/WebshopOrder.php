<?php

namespace Weboldalnet\WebshopAiDefault\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * @property int $id
 * @property string $order_number
 * @property string $status
 * @property string $type
 * @property string|null $customer_name
 * @property string|null $customer_email
 * @property string|null $customer_phone
 * @property string|null $customer_company
 * @property string|null $customer_tax_number
 * @property array|null $billing_data
 * @property array|null $shipping_data
 * @property float $total_price
 * @property string $currency
 * @property string|null $note
 * @property bool $is_completed
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property string|null $admin_note
 * @property string|null $payment_method
 * @property string $payment_status
 * @property string $invoice_status
 * @property string|null $shipping_method
 * @property string $shipping_status
 * @property int|null $commerce_payment_transaction_id
 * @property int|null $commerce_invoice_document_id
 * @property int|null $commerce_shipment_id
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon|null $confirmation_mail_sent_at
 * @property \Illuminate\Support\Carbon|null $invoiced_at
 * @property \Illuminate\Support\Carbon|null $shipped_at
 * @property-read \Illuminate\Database\Eloquent\Collection $items
 * @mixin \Eloquent
 */
class WebshopOrder extends Model
{
    use UsesWebshopConnection;

    use SoftDeletes;

    protected $table = 'public.webshop_orders';

    // Rendelés státuszok
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SHIPPED = 'shipped';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_FAILED = 'failed';

    // Rendelés típusok
    const TYPE_ORDER = 'order';
    const TYPE_QUOTE = 'quote';

    // Fizetési státuszok
    const PAYMENT_STATUS_UNPAID = 'unpaid';
    const PAYMENT_STATUS_PENDING = 'pending';
    const PAYMENT_STATUS_PAID = 'paid';
    const PAYMENT_STATUS_FAILED = 'failed';
    const PAYMENT_STATUS_CANCELLED = 'cancelled';
    const PAYMENT_STATUS_REFUNDED = 'refunded';

    // Számla státuszok
    const INVOICE_STATUS_NOT_REQUIRED = 'not_required';
    const INVOICE_STATUS_PENDING = 'pending';
    const INVOICE_STATUS_INVOICED = 'invoiced';
    const INVOICE_STATUS_FAILED = 'failed';
    const INVOICE_STATUS_VOIDED = 'voided';

    // Szállítási státuszok
    const SHIPPING_STATUS_NOT_REQUIRED = 'not_required';
    const SHIPPING_STATUS_PENDING = 'pending';
    const SHIPPING_STATUS_PREPARED = 'prepared';
    const SHIPPING_STATUS_SHIPPED = 'shipped';
    const SHIPPING_STATUS_DELIVERED = 'delivered';
    const SHIPPING_STATUS_FAILED = 'failed';

    // Kódkészlet + magyar felirat; a nyelvfüggő felirat: typeLabels(), statusLabels() … és a *_label accessorok
    const TYPES = [
        self::TYPE_ORDER => 'Rendelés',
        self::TYPE_QUOTE => 'Ajánlatkérés',
    ];

    const STATUSES = [
        self::STATUS_PENDING => 'Függőben',
        self::STATUS_PROCESSING => 'Feldolgozás alatt',
        self::STATUS_SHIPPED => 'Kiszállítva',
        self::STATUS_COMPLETED => 'Teljesítve',
        self::STATUS_CANCELLED => 'Törölve',
        self::STATUS_FAILED => 'Sikertelen',
    ];

    const PAYMENT_STATUSES = [
        self::PAYMENT_STATUS_UNPAID => 'Fizetetlen',
        self::PAYMENT_STATUS_PENDING => 'Fizetés folyamatban',
        self::PAYMENT_STATUS_PAID => 'Fizetve',
        self::PAYMENT_STATUS_FAILED => 'Fizetés sikertelen',
        self::PAYMENT_STATUS_CANCELLED => 'Fizetés törölve',
        self::PAYMENT_STATUS_REFUNDED => 'Visszatérítve',
    ];

    const INVOICE_STATUSES = [
        self::INVOICE_STATUS_NOT_REQUIRED => 'Nem szükséges',
        self::INVOICE_STATUS_PENDING => 'Számlázás folyamatban',
        self::INVOICE_STATUS_INVOICED => 'Számlázva',
        self::INVOICE_STATUS_FAILED => 'Számlázás sikertelen',
        self::INVOICE_STATUS_VOIDED => 'Számla érvénytelenítve',
    ];

    const SHIPPING_STATUSES = [
        self::SHIPPING_STATUS_NOT_REQUIRED => 'Nem szükséges',
        self::SHIPPING_STATUS_PENDING => 'Szállítás függőben',
        self::SHIPPING_STATUS_PREPARED => 'Előkészítve',
        self::SHIPPING_STATUS_SHIPPED => 'Kiszállítva',
        self::SHIPPING_STATUS_DELIVERED => 'Kézbesítve',
        self::SHIPPING_STATUS_FAILED => 'Szállítás sikertelen',
    ];

    protected $fillable = [
        'order_number', 'status', 'type', 'customer_name', 'customer_email', 'customer_phone',
        'customer_company', 'customer_tax_number', 'billing_data', 'shipping_data',
        'total_price', 'shipping_cost', 'cod_fee', 'stock_applied', 'currency', 'is_completed', 'completed_at', 'admin_note', 'note',
        'qa_data',
        'coupon_id', 'coupon_code', 'discount_amount', 'coupon_data',
        'payment_method', 'payment_status', 'invoice_status',
        'shipping_method', 'shipping_status',
        'commerce_payment_transaction_id', 'commerce_invoice_document_id', 'commerce_shipment_id',
        'paid_at', 'invoiced_at', 'shipped_at',
        // vásárlói fiók (weboldalnet/commerce-users) — vendégrendelésnél üres
        'commerce_user_id',
        // a pénztár nyelve a leadáskor (levél, számla, fizetési oldal nyelve); üres = alapnyelv
        'locale',
        // honnan érkezett a vásárló (a munkamenet első érkezése, Support\WebshopVisitSource); régi rendelésnél üres
        'source', 'medium', 'campaign', 'referrer_host', 'landing_page',
        // módosító sorok a leadáskor, pl. kártyás −5% (WebshopTotalsService)
        'adjustments',
        // a szabályok és modulok adata, pl. az átvétel helye és ideje (WebshopRule::orderExtraData)
        'extra_data',
    ];

    protected $casts = [
        'total_price' => 'float',
        'shipping_cost' => 'float',
        // Szandekosan nincs 'float' cast: a null (= regi rendeles, meg nem tarolt)
        // es a 0.0 (= nem volt utanvet) kulonbsege szamit a bontas szamitasban.
        'cod_fee' => 'decimal:2',
        'stock_applied' => 'boolean',
        // A pénztárban kitöltött kérdőív kérdés-válasz párjai
        'qa_data' => 'array',
        // Beváltott kupon
        'coupon_id' => 'integer',
        'discount_amount' => 'float',
        'coupon_data' => 'array',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'paid_at' => 'datetime',
        'confirmation_mail_sent_at' => 'datetime',
        'invoiced_at' => 'datetime',
        'shipped_at' => 'datetime',
        'billing_data' => 'array',
        'shipping_data' => 'array',
        // a szállításon, utánvéten és kuponon túli módosító sorok (WebshopTotalsService::extraLines)
        'adjustments' => 'array',
        // a szabályok és modulok adata (WebshopRule::orderExtraData), pl. az átvétel helye és ideje
        'extra_data' => 'array',
    ];

    private static ?bool $supportsAdjustments = null;

    private static ?bool $supportsExtraData = null;

    protected static function booted(): void
    {
        // A státuszváltás eseménye (2026-11-27): bárhonnan jön (admin, fizetés, ütemezett lemondás), a projekt és a
        // modulok egy helyen figyelhetik — pl. az átvételi foglalás felszabadítása lemondáskor.
        static::updated(function (WebshopOrder $order) {
            if ($order->wasChanged('status')) {
                event(new \Weboldalnet\WebshopAiDefault\Events\WebshopOrderStatusChanged($order, $order->getOriginal('status'), (string) $order->status));
            }
        });
    }

    /**
     * A megjelenítendő rendelés-extrák (WebshopRule::orderExtraData): a `{label, value}` alakú elemek, sorrendben.
     * Az `admin_only` jelölésű elem (pl. a nap kapacitás-figyelmeztetése) csak az adminnak látszik ($forAdmin).
     *
     * @return array<string, array{label: string, value: string}>
     */
    public function displayExtras(bool $forAdmin = false): array
    {
        $extras = [];
        foreach ((array) ($this->extra_data ?? []) as $key => $item) {
            if (!$forAdmin && is_array($item) && !empty($item['admin_only'])) {
                continue;
            }
            if (is_array($item) && isset($item['label'], $item['value']) && trim((string) $item['value']) !== '') {
                $extras[$key] = ['label' => (string) $item['label'], 'value' => (string) $item['value']];
            }
        }

        return $extras;
    }

    /** Van-e már `extra_data` oszlop (2026_11_27_WEBSHOP_add_extra_data_to_orders). */
    public static function supportsExtraData(): bool
    {
        return self::$supportsExtraData ??= WebshopConnection::schema()->hasColumn('public.webshop_orders', 'extra_data');
    }

    /**
     * A fizetendő tételes bontása.
     *
     * EZ AZ EGYETLEN FORRÁS: a pénztári összesítő, a rendelés adatlapja, az
     * admin rendeléslap, a visszaigazoló e-mail és a SZÁMLA is ebből dolgozik.
     * Korábban ugyanez a képlet három blade-ben volt lemásolva, és az egyikben
     * a kuponkedvezmény némán eltűnt.
     *
     * A pénztár képlete (WebshopTotalsService):
     *   total_price = tételek + szállítás + utánvét − kuponkedvezmény + módosító sorok
     *
     * A módosító sorok (2026-11-27: pl. kártyás −5%, betétdíj) az `adjustments` oszlopban vannak, díjnál pozitív,
     * kedvezménynél negatív összeggel. Az utánvét-felárat régebbi rendeléseknél nem tároltuk (cod_fee = null),
     * ott a végösszegből maradékként vezetjük le. Ami az ismert tételek után MÉG marad, az az 'other' – ennek új
     * rendelésnél mindig 0-nak kell lennie.
     *
     * @return array{items: float, shipping: float, cod: float, discount: float, adjustments: array<int, array{code: string, label: string, amount: float}>, other: float}
     */
    public function priceBreakdown(): array
    {
        $itemsTotal = (float) $this->items->sum('total_price');
        $shippingFee = (float) ($this->shipping_cost ?? 0);
        $discount = (float) ($this->discount_amount ?? 0);
        $adjustments = array_values(array_filter((array) ($this->adjustments ?? []), fn ($line) => is_array($line) && isset($line['amount'])));
        $adjustmentsTotal = array_sum(array_map(fn ($line) => (float) $line['amount'], $adjustments));

        // Amit a tételek, a szállítás és a módosító sorok nem magyaráznak meg
        $remainder = round((float) $this->total_price - $itemsTotal - $shippingFee + $discount - $adjustmentsTotal, 2);

        $codFee = $this->cod_fee !== null
            ? (float) $this->cod_fee
            : max(0.0, $remainder);

        return [
            'items' => round($itemsTotal, 2),
            'shipping' => round($shippingFee, 2),
            'cod' => round($codFee, 2),
            'discount' => round($discount, 2),
            'adjustments' => array_map(fn ($line) => [
                'code' => (string) ($line['code'] ?? ''),
                'label' => (string) ($line['label'] ?? ''),
                'amount' => round((float) $line['amount'], 2),
            ], $adjustments),
            'other' => round($remainder - $codFee, 2),
        ];
    }

    /** Van-e már `adjustments` oszlop (2026_11_27_WEBSHOP_add_adjustments_and_vat_columns). */
    public static function supportsAdjustments(): bool
    {
        return self::$supportsAdjustments ??= WebshopConnection::schema()->hasColumn('public.webshop_orders', 'adjustments');
    }

    // --- Relációk ---

    public function items()
    {
        return $this->hasMany(WebshopOrderItem::class, 'order_id');
    }

    public function paymentTransactions()
    {
        if (!class_exists(\Weboldalnet\CommerceCore\Models\PaymentTransaction::class)) {
            return null;
        }
        return $this->hasMany(\Weboldalnet\CommerceCore\Models\PaymentTransaction::class, 'order_id');
    }

    public function paymentTransaction()
    {
        if (!class_exists(\Weboldalnet\CommerceCore\Models\PaymentTransaction::class)) {
            return null;
        }
        return $this->belongsTo(\Weboldalnet\CommerceCore\Models\PaymentTransaction::class, 'commerce_payment_transaction_id');
    }

    public function invoiceDocument()
    {
        if (!class_exists(\Weboldalnet\CommerceCore\Models\InvoiceDocument::class)) {
            return null;
        }
        return $this->belongsTo(\Weboldalnet\CommerceCore\Models\InvoiceDocument::class, 'commerce_invoice_document_id');
    }

    public function shipment()
    {
        if (!class_exists(\Weboldalnet\CommerceCore\Models\Shipment::class)) {
            return null;
        }
        return $this->belongsTo(\Weboldalnet\CommerceCore\Models\Shipment::class, 'commerce_shipment_id');
    }

    // --- Cím adat helper metódusok ---

    /**
     * Számlázási adatok tömbként.
     * A billing_data oszlop 'array' cast alatt van, tehát alapesetben már tömb.
     * Toleráljuk a korábbi, sztringként (dupla kódolva) mentett értékeket is.
     */
    public function getBillingDataArray(): array
    {
        return self::normalizeJsonAttribute($this->billing_data);
    }

    /**
     * Szállítási adatok tömbként. Lásd getBillingDataArray().
     */
    public function getShippingDataArray(): array
    {
        return self::normalizeJsonAttribute($this->shipping_data);
    }

    /**
     * Tömbbé alakít egy olyan attribútumot, ami tömb vagy (régi adatoknál) JSON sztring is lehet.
     */
    protected static function normalizeJsonAttribute($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            // Dupla kódolt érték: a dekódolás után még mindig JSON sztringet kapunk.
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    // --- Fizetési státusz helper metódusok ---

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID;
    }

    public function isPaymentPending(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PENDING;
    }

    public function isPaymentFailed(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_FAILED;
    }

    public function isPaymentCancelled(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_CANCELLED;
    }

    public function isPaymentRetryable(): bool
    {
        // lemondott / meghiúsult rendelés nem fizethető ki utólag: a készlete már felszabadult (pl. a 24 órás
        // automatikus lemondás után — webshop:cancel-unpaid-orders)
        if (in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_FAILED], true)) {
            return false;
        }

        return in_array($this->payment_status, [
            self::PAYMENT_STATUS_FAILED,
            self::PAYMENT_STATUS_CANCELLED,
            self::PAYMENT_STATUS_UNPAID,
            self::PAYMENT_STATUS_PENDING,
        ]);
    }

    public function markPaymentPending(): void
    {
        $this->update(['payment_status' => self::PAYMENT_STATUS_PENDING]);
    }

    public function markPaid(?int $transactionId = null): void
    {
        $data = ['payment_status' => self::PAYMENT_STATUS_PAID, 'paid_at' => now()];
        if ($transactionId) {
            $data['commerce_payment_transaction_id'] = $transactionId;
        }
        $this->update($data);
    }

    public function markPaymentFailed(): void
    {
        $this->update(['payment_status' => self::PAYMENT_STATUS_FAILED]);
    }

    public function markPaymentCancelled(): void
    {
        $this->update(['payment_status' => self::PAYMENT_STATUS_CANCELLED]);
    }

    // --- Számla státusz helper metódusok ---

    public function isInvoiced(): bool
    {
        return $this->invoice_status === self::INVOICE_STATUS_INVOICED;
    }

    public function markInvoicePending(): void
    {
        $this->update(['invoice_status' => self::INVOICE_STATUS_PENDING]);
    }

    public function markInvoiced(?int $documentId = null): void
    {
        $data = ['invoice_status' => self::INVOICE_STATUS_INVOICED, 'invoiced_at' => now()];
        if ($documentId) {
            $data['commerce_invoice_document_id'] = $documentId;
        }
        $this->update($data);
    }

    public function markInvoiceFailed(): void
    {
        $this->update(['invoice_status' => self::INVOICE_STATUS_FAILED]);
    }

    /**
     * A számla érvénytelenítve (sztornózva) – a bizonylat kapcsolat megmarad,
     * hogy a sztornózott számla továbbra is visszakereshető legyen.
     */
    public function markInvoiceVoided(): void
    {
        $this->update(['invoice_status' => self::INVOICE_STATUS_VOIDED]);
    }

    // --- Szállítási státusz helper metódusok ---

    public function isShipped(): bool
    {
        return in_array($this->shipping_status, [
            self::SHIPPING_STATUS_SHIPPED,
            self::SHIPPING_STATUS_DELIVERED,
        ]);
    }

    public function markShippingPending(): void
    {
        $this->update(['shipping_status' => self::SHIPPING_STATUS_PENDING]);
    }

    public function markShipped(?int $shipmentId = null): void
    {
        $data = ['shipping_status' => self::SHIPPING_STATUS_SHIPPED, 'shipped_at' => now()];
        if ($shipmentId) {
            $data['commerce_shipment_id'] = $shipmentId;
        }
        $this->update($data);
    }

    public function markShippingFailed(): void
    {
        $this->update(['shipping_status' => self::SHIPPING_STATUS_FAILED]);
    }

    // --- Scope-ok ---

    public function scopeSearch($query, $search)
    {
        return $search ? $query->where(function ($q) use ($search) {
            $q->where('order_number', 'ILIKE', '%'.$search.'%')
              ->orWhere('customer_name', 'ILIKE', '%'.$search.'%')
              ->orWhere('customer_email', 'ILIKE', '%'.$search.'%');
        }) : $query;
    }

    public function scopeByStatus($query, $status) { return $status ? $query->where('status', $status) : $query; }

    public function scopeByPaymentStatus($query, $paymentStatus) { return $paymentStatus ? $query->where('payment_status', $paymentStatus) : $query; }

    public function scopeCompleted($query, $completed)
    {
        return ($completed !== null && $completed !== '') ? $query->where('is_completed', $completed === '1' || $completed === true) : $query;
    }

    /**
     * Egy vásárlói fiók rendelései: a fiókhoz kötöttek, és a fiók NÉLKÜL (vendégként) ugyanazzal
     * az e-mail-címmel leadottak is — a cím a fiók aktiválásakor igazolt, tehát a vásárlóé.
     * A más fiókhoz kötött rendelés akkor sem jelenik meg, ha az e-mail-cím egyezik.
     */
    public function scopeForCommerceUser($query, $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('commerce_user_id', $user->id)
                ->orWhere(function ($guest) use ($user) {
                    $guest->whereNull('commerce_user_id')
                        ->whereRaw('lower(customer_email) = ?', [mb_strtolower((string) $user->email)]);
                });
        });
    }

    // --- Feliratok az aktuális nyelven ---

    /*
     * A fenti konstans tömbök a kódkészletet (validáció) és a magyar feliratot tartják; a megjelenített felirat a
     * webshop::order nyelvi fájlból jön, így a vásárlói oldalon és a levélben a kérés / levél nyelvén, az adminban az
     * admin nyelvén látszik. Kód => felirat tömbök (pl. <select>-hez):
     */
    public static function typeLabels(): array { return self::translateLabels(self::TYPES, 'type'); }
    public static function statusLabels(): array { return self::translateLabels(self::STATUSES, 'status'); }
    public static function paymentStatusLabels(): array { return self::translateLabels(self::PAYMENT_STATUSES, 'payment_status'); }
    public static function invoiceStatusLabels(): array { return self::translateLabels(self::INVOICE_STATUSES, 'invoice_status'); }
    public static function shippingStatusLabels(): array { return self::translateLabels(self::SHIPPING_STATUSES, 'shipping_status'); }

    protected static function translateLabels(array $labels, string $group): array
    {
        foreach ($labels as $code => $label) {
            $labels[$code] = __('webshop::order.' . $group . '.' . $code);
        }

        return $labels;
    }

    /** Egy kód felirata; ismeretlen kódnál maga a kód (mint korábban). */
    protected static function translateLabel(array $labels, string $group, $code)
    {
        return isset($labels[$code]) ? __('webshop::order.' . $group . '.' . $code) : $code;
    }

    // --- Attribute accessors ---

    public function getStatusLabelAttribute(): string { return self::translateLabel(self::STATUSES, 'status', $this->status); }
    public function getTypeLabelAttribute(): string { return self::translateLabel(self::TYPES, 'type', $this->type); }
    public function getPaymentStatusLabelAttribute(): string { return self::translateLabel(self::PAYMENT_STATUSES, 'payment_status', $this->payment_status); }
    public function getInvoiceStatusLabelAttribute(): string { return self::translateLabel(self::INVOICE_STATUSES, 'invoice_status', $this->invoice_status); }
    public function getShippingStatusLabelAttribute(): string { return self::translateLabel(self::SHIPPING_STATUSES, 'shipping_status', $this->shipping_status); }
}
