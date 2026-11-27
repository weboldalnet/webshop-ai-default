<?php

namespace Weboldalnet\WebshopAiDefault\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\HasWebshopTranslations;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;

/**
 * Egy választó termékmező opciója (pl. „Új ballon” +2 800 Ft, „Csere ballon” 0 Ft).
 *
 * @property int $id
 * @property int $line_field_id
 * @property string $label
 * @property float $price_delta  bruttó felár (negatív is lehet)
 * @property int $sort_order
 * @mixin \Eloquent
 */
class WebshopLineFieldOption extends Model
{
    use UsesWebshopConnection;
    use HasWebshopTranslations;

    /** WebshopTranslationService::TYPES kulcsa */
    const TRANSLATION_TYPE = 'line_field_option';

    protected $table = 'public.webshop_line_field_options';

    protected $fillable = ['line_field_id', 'label', 'price_delta', 'sort_order'];

    protected $casts = [
        'price_delta' => 'float',
    ];

    public function field()
    {
        return $this->belongsTo(WebshopLineField::class, 'line_field_id');
    }
}
