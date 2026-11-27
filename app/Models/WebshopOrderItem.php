<?php

namespace Weboldalnet\WebshopAiDefault\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopInvoiceRequestFactory;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopLineFieldService;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property string $product_name
 * @property int $quantity
 * @property float $unit_price
 * @property float $total_price
 * @property array|null $options  a soronkénti termékmezők rendeléskori pillanatképe (WebshopLineFieldService)
 * @property string|null $vat_key a tétel áfakulcsa a leadáskor (WebshopInvoiceRequestFactory::VAT_KEYS)
 * @mixin \Eloquent
 */
class WebshopOrderItem extends Model
{
    use UsesWebshopConnection;

    protected $table = 'public.webshop_order_items';

    protected $fillable = ['order_id', 'product_id', 'product_name', 'quantity', 'unit_price', 'total_price', 'weight', 'options', 'vat_key'];

    protected $casts = [
        'order_id' => 'integer', 'product_id' => 'integer', 'quantity' => 'integer',
        'unit_price' => 'float', 'total_price' => 'float', 'weight' => 'float',
        'options' => 'array',
    ];

    private static ?bool $supportsOptions = null;

    private static ?bool $supportsVatKey = null;

    public function order() { return $this->belongsTo(WebshopOrder::class, 'order_id'); }
    public function product() { return $this->belongsTo(WebshopProduct::class, 'product_id'); }

    /** A kitöltött termékmezők egy sorban (számla tételmegjegyzése, levél): „Felirat a tortára: Boldog szülinapot!” */
    public function optionsDescription(): string
    {
        return WebshopLineFieldService::describe($this->options);
    }

    /** Van-e már `options` oszlop (a 2026_11_27 migráció előtt a rendelés opciók nélkül jön létre). */
    public static function supportsOptions(): bool
    {
        return self::$supportsOptions ??= WebshopConnection::schema()->hasColumn('public.webshop_order_items', 'options');
    }

    /** Van-e már `vat_key` oszlop (2026_11_27_WEBSHOP_add_adjustments_and_vat_columns). */
    public static function supportsVatKey(): bool
    {
        return self::$supportsVatKey ??= WebshopConnection::schema()->hasColumn('public.webshop_order_items', 'vat_key');
    }

    /** A termék áfakulcsa a leadáskor: a termékre beállított, különben a bolt alapértéke (a számlázó listájából). */
    public static function vatKeyFor(?int $productId): string
    {
        $productKey = $productId ? WebshopProduct::whereKey($productId)->value('vat_key') : null;

        return $productKey && array_key_exists($productKey, WebshopInvoiceRequestFactory::VAT_KEYS)
            ? $productKey
            : WebshopInvoiceRequestFactory::vatKey();
    }

    /** A tétel áfakulcsa: a mentett, régi tételnél a bolt alapértéke. */
    public function effectiveVatKey(): string
    {
        return $this->vat_key && array_key_exists($this->vat_key, WebshopInvoiceRequestFactory::VAT_KEYS)
            ? $this->vat_key
            : WebshopInvoiceRequestFactory::vatKey();
    }
}
