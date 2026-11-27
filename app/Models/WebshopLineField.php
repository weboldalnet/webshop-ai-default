<?php

namespace Weboldalnet\WebshopAiDefault\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\HasWebshopTranslations;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;

/**
 * Soronkénti termékmező: a vásárló a kosárba tételkor tölti ki (pl. „Felirat a tortára”, „Új ballon / csere”).
 * Az értéke a kosársoron és a rendeléstételen él (WebshopLineFieldService), nem a terméken.
 *
 * @property int $id
 * @property string $label
 * @property string $type            text / select / checkbox
 * @property bool $is_required
 * @property int|null $max_length    szövegnél
 * @property string|null $placeholder
 * @property string|null $help
 * @property float $price_delta      jelölőnél a bepipálás felára (bruttó)
 * @property string $applies_to      all / categories / products
 * @property array|null $category_ids  a kategóriák alkategóriáira is érvényes
 * @property array|null $product_ids
 * @property int $sort_order
 * @property bool $is_active
 * @mixin \Eloquent
 */
class WebshopLineField extends Model
{
    use UsesWebshopConnection;
    use HasWebshopTranslations;

    /** WebshopTranslationService::TYPES kulcsa */
    const TRANSLATION_TYPE = 'line_field';

    const TYPE_TEXT = 'text';
    const TYPE_SELECT = 'select';
    const TYPE_CHECKBOX = 'checkbox';

    const TYPES = [
        self::TYPE_TEXT => 'Szöveg',
        self::TYPE_SELECT => 'Választó',
        self::TYPE_CHECKBOX => 'Jelölőnégyzet',
    ];

    const APPLIES_ALL = 'all';
    const APPLIES_CATEGORIES = 'categories';
    const APPLIES_PRODUCTS = 'products';

    protected $table = 'public.webshop_line_fields';

    protected $fillable = [
        'label', 'type', 'is_required', 'max_length', 'placeholder', 'help', 'price_delta',
        'applies_to', 'category_ids', 'product_ids', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'max_length' => 'integer',
        'price_delta' => 'float',
        'category_ids' => 'array',
        'product_ids' => 'array',
    ];

    public function options()
    {
        return $this->hasMany(WebshopLineFieldOption::class, 'line_field_id')->orderBy('sort_order')->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
