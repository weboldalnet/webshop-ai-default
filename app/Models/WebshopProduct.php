<?php

namespace Weboldalnet\WebshopAiDefault\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopPriceHistoryService;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;
use Weboldalnet\WebshopAiDefault\Models\Concerns\HasWebshopTranslations;

/**
 * @property int $id
 * @property int $category_id
 * @property int|null $label_id
 * @property string $name
 * @property string $secondary_name
 * @property string $slug
 * @property string|null $description
 * @property string|null $og_title SEO/megosztási cím — üresen a termék neve
 * @property string|null $og_description Meta és OG leírás — üresen a rövid leírásból
 * @property string|null $og_img Megosztási kép (1200x630) — üresen az elsődleges kép
 * @property string|null $primary_image
 * @property string|null $primary_image_thumb
 * @property string|null $sku
 * @property bool $stock_enabled
 * @property int|null $stock_quantity
 * @property float|null $price
 * @property float|null $sale_price
 * @property float|null $sale_reference_price Az akciót megelőző 30 nap legalacsonyabb ára (Omnibusz)
 * @property \Illuminate\Support\Carbon|null $sale_started_at
 * @property bool $is_active
 * @property int $sort_order
 * @property-read \Weboldalnet\WebshopAiDefault\Models\WebshopCategory $category
 * @property-read \Weboldalnet\WebshopAiDefault\Models\WebshopProductLabel|null $label
 * @property-read \Illuminate\Database\Eloquent\Collection $reviews
 * @mixin \Eloquent
 */
class WebshopProduct extends Model
{
    use UsesWebshopConnection;
    use HasWebshopTranslations;

    /** WebshopTranslationService::TYPES kulcsa */
    const TRANSLATION_TYPE = 'product';

    use SoftDeletes;

    protected $table = 'public.webshop_products';

    /**
     * Az alapnyelvi termékcím ({product:slug}) nyelvi slugot is felold: ha egy projekt-sablon sima route()-tal kéri a
     * címet egy idegen nyelvű oldalon, a $product->slug ott a fordítás — a link így sem törik.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $product = parent::resolveRouteBinding($value, $field);
        if ($product || ($field ?? $this->getRouteKeyName()) !== 'slug') {
            return $product;
        }

        $id = WebshopTranslation::query()
            ->where(['type' => self::TRANSLATION_TYPE, 'field' => 'slug', 'value' => (string) $value])
            ->value('record_id');

        return $id ? static::query()->find($id) : null;
    }

    protected $fillable = [
        'category_id', 'label_id', 'name', 'slug', 'description', 'short_desc', 'secondary_name', 'crm_identifier',
        'og_title', 'og_description', 'og_img',
        'primary_image', 'primary_image_thumb', 'sku',
        'stock_enabled', 'stock_quantity', 'price', 'sale_price', 'is_active', 'sort_order', 'weight',
        'unit_quantity', 'unit_measure', 'legal_info',
        // áfakulcs (WebshopInvoiceRequestFactory::VAT_KEYS); üresen a bolt alapértéke
        'vat_key',
        // az akció utolsó napja (HB 1, webshop:expire-sales)
        'sale_ends_at',
    ];

    protected $casts = [
        'category_id' => 'integer', 'label_id' => 'integer', 'stock_enabled' => 'boolean', 'stock_quantity' => 'integer',
        'price' => 'float', 'sale_price' => 'float', 'is_active' => 'boolean', 'sort_order' => 'integer',
        'sale_reference_price' => 'float', 'sale_started_at' => 'datetime', 'sale_ends_at' => 'date',
        'unit_quantity' => 'float', 'legal_info' => 'array',
    ];

    protected static function booted()
    {
        // Ártörténet az akciós „korábbi ár” (Omnibusz) számításához
        static::saving(function (self $product) {
            if (!$product->exists || $product->isDirty(['price', 'sale_price'])) {
                WebshopPriceHistoryService::syncSaleReference($product);
            }
        });

        static::saved(function (self $product) {
            if ($product->wasRecentlyCreated || $product->wasChanged(['price', 'sale_price'])) {
                WebshopPriceHistoryService::record($product);
            }
        });
    }

    public function category() { return $this->belongsTo(WebshopCategory::class, 'category_id'); }
    public function label() { return $this->belongsTo(WebshopProductLabel::class, 'label_id'); }
    public function productProperties() { return $this->hasMany(WebshopProductProperty::class, 'product_id'); }
    /*
     * A galéria képei az admin húzásos sorrendjében (sort_order, egyezésnél a feltöltés sorrendje) — 2026-11-30, a
     * vásárlói galéria eddig az adatbázis tetszőleges sorrendjét mutatta. Az összesítő lekérdezésekből (max, count)
     * a Laravel maga hagyja el az ORDER BY-t, így azok változatlanul működnek.
     */
    public function galleryImages() { return $this->hasMany(WebshopProductGalleryImage::class, 'product_id')->orderBy('sort_order')->orderBy('id'); }
    public function defaultGalleryImages() { return $this->galleryImages()->where('gallery_type', 'default'); }
    public function secondaryGalleryImages() { return $this->galleryImages()->where('gallery_type', 'secondary'); }
    public function productDocuments() { return $this->hasMany(WebshopProductDocument::class, 'product_id'); }
    public function reviews() { return $this->hasMany(WebshopProductReview::class, 'product_id'); }

    public function relatedProducts()
    {
        return $this->belongsToMany(self::class, 'public.webshop_product_related', 'product_id', 'related_product_id')->withTimestamps();
    }

    public function variations()
    {
        return $this->belongsToMany(self::class, 'public.webshop_product_variations', 'product_id', 'variation_product_id')->withTimestamps();
    }

    /**
     * Aktív termékek. Vásárlói oldalon, nem alapnyelven a „fordítatlan termék rejtve” beállítás is szűr (a
     * lefordítatlan nevű termék nem jelenik meg a listában, keresőben, feedben); adminban és alapnyelven nem.
     */
    public function scopeActive($query)
    {
        $query->where('is_active', true);

        return \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTranslationService::restrictToVisibleProducts($query);
    }

    /**
     * Hirdethető akcióban lévő termékek (2026-11-27, HB 7: akciós termékek oldala) — a hasActiveSale() SQL-megfelelője:
     * van pozitív akciós ár, és az a referenciaárnál (30 napos legalacsonyabb ár, annak hiányában a listaár) alacsonyabb.
     */
    public function scopeOnSale($query)
    {
        return $query->whereNotNull('webshop_products.sale_price')
            ->where('webshop_products.sale_price', '>', 0)
            ->whereRaw('COALESCE(NULLIF(webshop_products.sale_reference_price, 0), webshop_products.price) > webshop_products.sale_price');
    }

    /**
     * Egy variációcsoportból CSAK a képviselőt hagyja meg a listában.
     *
     * A variációk ugyanannak a terméknek a változatai (szín, méret), ezért a
     * terméklistában külön sorként felsorolva csak duplikátumnak látszanak – a
     * vásárló a termék adatlapján tud köztük váltani.
     *
     * A képviselő a csoport LEGKISEBB sort_order-ű tagja, azonos érték esetén a
     * legkisebb id. A pivot szimmetrikus (a syncVariations mindkét irányt beírja),
     * ezért nincs külön "szülő" oszlop, amire támaszkodhatnánk – így viszont a
     * választás determinisztikus, és nem ugrál lista-újratöltésenként.
     *
     * A variációval NEM rendelkező termékeket nem érinti.
     *
     * $onlyOnSale (HB 7, akciós oldal): a képviselő az akciós tagok közül kerül ki — különben egy akciós változat
     * eltűnne a listáról, ha a csoport nem akciós tagja a képviselő.
     */
    public function scopeVariationRepresentative($query, bool $onlyOnSale = false)
    {
        return $query->whereNotExists(function ($sub) use ($onlyOnSale) {
            $sub->selectRaw('1')
                ->from('public.webshop_product_variations as wpv')
                ->join('public.webshop_products as wp2', 'wp2.id', '=', 'wpv.variation_product_id')
                ->whereColumn('wpv.product_id', 'webshop_products.id')
                ->where('wp2.is_active', true)
                ->when($onlyOnSale, fn ($q) => $q->whereNotNull('wp2.sale_price')->where('wp2.sale_price', '>', 0)
                    ->whereRaw('COALESCE(NULLIF(wp2.sale_reference_price, 0), wp2.price) > wp2.sale_price'))
                ->where(function ($q) {
                    $q->whereColumn('wp2.sort_order', '<', 'webshop_products.sort_order')
                        ->orWhere(function ($q2) {
                            $q2->whereColumn('wp2.sort_order', '=', 'webshop_products.sort_order')
                                ->whereColumn('wp2.id', '<', 'webshop_products.id');
                        });
                });
        });
    }
    public function scopeOrdered($query) { return $query->orderBy('sort_order'); }
    public function scopeSearch($query, $search) { return $search ? $query->where('name', 'ILIKE', '%'.$search.'%')->orWhere('secondary_name', 'ILIKE', '%'.$search.'%') : $query; }
    public function scopeByCategory($query, $categoryId) { return $categoryId ? $query->where('category_id', $categoryId) : $query; }

    /**
     * A vásárló által fizetendő ár: az akciós ár, ha van, különben az alapár.
     */
    public function sellingPrice(): ?float
    {
        return WebshopPriceHistoryService::sellingPrice($this->price, $this->sale_price);
    }

    /**
     * Az akciós ár mellett feltüntethető korábbi ár: az akciót megelőző 30 nap
     * legalacsonyabb eladási ára (Omnibusz). Ártörténet hiányában az alapár.
     */
    public function referencePrice(): ?float
    {
        return $this->sale_reference_price ?: $this->price;
    }

    /**
     * Hirdethető-e árcsökkentésként (áthúzott ár, százalék).
     *
     * Csak ha az akciós ár ténylegesen alacsonyabb a 30 napos legalacsonyabb árnál –
     * különben az akciós ár sima eladási árként jelenik meg.
     */
    public function hasActiveSale(): bool
    {
        $reference = $this->referencePrice();

        return $this->sale_price !== null && $this->sale_price > 0
            && $reference !== null && $reference > $this->sale_price;
    }

    public function getDiscountPercentageAttribute()
    {
        if (!$this->hasActiveSale()) {
            return 0;
        }

        $reference = $this->referencePrice();

        return round((($reference - $this->sale_price) / $reference) * 100);
    }
}
