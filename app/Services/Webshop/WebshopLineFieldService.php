<?php

namespace Weboldalnet\WebshopAiDefault\Services\Webshop;

use Illuminate\Support\Collection;
use Weboldalnet\WebshopAiDefault\Helpers\WebshopHelper;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopLineField;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * SORONKÉNTI TERMÉKMEZŐK (2026-11-27): melyik mező érvényes egy termékre, a beküldött értékek ellenőrzése, és az
 * értékek pillanatképe a kosársoron.
 *
 * Egy kosársor = termék + a kitöltött mezők. Ugyanaz a torta két különböző felirattal két sor; mezők nélkül a sor
 * kulcsa továbbra is a termékazonosító (a régi kosár és a projektek árnyék-nézetei így változatlanul működnek).
 *
 * Egy kitöltött mező pillanatképe (a kosársor és a rendeléstétel `options` tömbjének eleme):
 *   ['field_id', 'label', 'type', 'value', 'display', 'option_id', 'price_delta']
 */
class WebshopLineFieldService
{
    /** @var array<int, Collection> kategóriánként az ősök láncolata, kérésenként egyszer */
    private static array $categoryChains = [];

    private static ?Collection $allFields = null;

    private static ?bool $tableExists = null;

    /** A termékre érvényes aktív mezők sorrendben, az opcióikkal. */
    public static function fieldsFor(?WebshopProduct $product): Collection
    {
        if (!$product || !self::available()) {
            return collect();
        }

        $categoryIds = self::categoryChain((int) $product->category_id);

        return self::allFields()->filter(function (WebshopLineField $field) use ($product, $categoryIds) {
            return match ($field->applies_to) {
                WebshopLineField::APPLIES_CATEGORIES => (bool) array_intersect($categoryIds, array_map('intval', (array) $field->category_ids)),
                WebshopLineField::APPLIES_PRODUCTS => in_array((int) $product->id, array_map('intval', (array) $field->product_ids), true),
                default => true,
            };
        })->values();
    }

    /** Van-e kötelező mezője: ilyenkor a termékkártyáról nem tehető kosárba, a termékoldalra visz. */
    public static function hasRequiredFields(?WebshopProduct $product): bool
    {
        return self::fieldsFor($product)->contains(fn (WebshopLineField $field) => $field->is_required);
    }

    /**
     * A beküldött értékek ellenőrzése és pillanatképe.
     *
     * @param array $input mezőazonosító => érték (szöveg, opcióazonosító, jelölőnél '1')
     * @return array{options: array, errors: array<int, string>}
     */
    public static function normalize(?WebshopProduct $product, array $input): array
    {
        $options = [];
        $errors = [];

        foreach (self::fieldsFor($product) as $field) {
            $raw = $input[$field->id] ?? $input[(string) $field->id] ?? null;
            $raw = is_string($raw) || is_numeric($raw) ? trim((string) $raw) : '';
            $label = (string) $field->label;

            if ($field->type === WebshopLineField::TYPE_CHECKBOX) {
                if (in_array($raw, ['1', 'true', 'on'], true)) {
                    $options[] = self::snapshot($field, '1', $label, null, (float) $field->price_delta);
                } elseif ($field->is_required) {
                    $errors[$field->id] = __('webshop::cart.line_fields.required_checkbox', ['field' => $label]);
                }
                continue;
            }

            if ($raw === '') {
                if ($field->is_required) {
                    $errors[$field->id] = __('webshop::cart.line_fields.required', ['field' => $label]);
                }
                continue;
            }

            if ($field->type === WebshopLineField::TYPE_SELECT) {
                $option = $field->options->firstWhere('id', (int) $raw);
                if (!$option) {
                    $errors[$field->id] = __('webshop::cart.line_fields.invalid_option', ['field' => $label]);
                    continue;
                }
                $options[] = self::snapshot($field, (string) $option->id, (string) $option->label, (int) $option->id, (float) $option->price_delta);
                continue;
            }

            $value = strip_tags($raw);
            if ($field->max_length && mb_strlen($value) > $field->max_length) {
                $errors[$field->id] = __('webshop::cart.line_fields.too_long', ['field' => $label, 'max' => $field->max_length]);
                continue;
            }
            $options[] = self::snapshot($field, $value, $value, null, 0.0);
        }

        return ['options' => $options, 'errors' => $errors];
    }

    /** A kosársor kulcsa: mezők nélkül a termékazonosító, különben termék + az értékek lenyomata. */
    public static function lineKey(int $productId, array $options): int|string
    {
        if (!$options) {
            return $productId;
        }

        $fingerprint = array_map(fn ($option) => [(int) $option['field_id'], (string) $option['value']], $options);

        return $productId . '-' . substr(md5(json_encode($fingerprint)), 0, 10);
    }

    /** A kitöltött mezők felára összesen (egy darabra, bruttó). */
    public static function priceDelta(array $options): float
    {
        return round(array_sum(array_map(fn ($option) => (float) ($option['price_delta'] ?? 0), $options)), 2);
    }

    /** Egysoros leírás (számla tételmegjegyzése, fizetési tételsor): „Felirat a tortára: Boldog szülinapot!; …” */
    public static function describe(?array $options): string
    {
        return implode('; ', array_map(function ($option) {
            if (($option['type'] ?? null) === WebshopLineField::TYPE_CHECKBOX) {
                return (string) ($option['label'] ?? '');
            }

            return ($option['label'] ?? '') . ': ' . ($option['display'] ?? '');
        }, (array) $options));
    }

    /** Felár szövege a vásárlói felületre: „+2 800 Ft”, „−500 Ft”; 0-nál üres. */
    public static function priceDeltaLabel(float $delta): string
    {
        if (abs($delta) < 0.005) {
            return '';
        }

        return ($delta > 0 ? '+' : '−') . WebshopHelper::money(abs($delta));
    }

    /** Teszteknek és mentés után: a kérésen belüli gyorsítótár ürítése. */
    public static function flush(): void
    {
        self::$categoryChains = [];
        self::$allFields = null;
        self::$tableExists = null;
    }

    private static function snapshot(WebshopLineField $field, string $value, string $display, ?int $optionId, float $priceDelta): array
    {
        return [
            'field_id' => (int) $field->id,
            'label' => (string) $field->label,
            'type' => (string) $field->type,
            'value' => $value,
            'display' => $display,
            'option_id' => $optionId,
            'price_delta' => round($priceDelta, 2),
        ];
    }

    private static function allFields(): Collection
    {
        return self::$allFields ??= WebshopLineField::active()->ordered()->with('options')->get();
    }

    /** A kategória és az ősei (a kategóriához rendelt mező az alkategóriákra is érvényes). */
    private static function categoryChain(int $categoryId): array
    {
        if ($categoryId <= 0) {
            return [];
        }

        if (!isset(self::$categoryChains[$categoryId])) {
            $chain = [];
            $category = WebshopCategory::find($categoryId);
            while ($category && !in_array((int) $category->id, $chain, true)) {
                $chain[] = (int) $category->id;
                $category = $category->parent_id ? WebshopCategory::find($category->parent_id) : null;
            }
            self::$categoryChains[$categoryId] = collect($chain);
        }

        return self::$categoryChains[$categoryId]->all();
    }

    /** Régi sémánál (a migráció előtt) nincs mező — a webshop akkor is működik. */
    private static function available(): bool
    {
        return self::$tableExists ??= WebshopConnection::schema()->hasTable('public.webshop_line_fields');
    }
}
