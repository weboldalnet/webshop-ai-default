<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Site\Webshop\Concerns;

use Illuminate\Http\Request;

trait ParsesBeautyUrl
{
    /**
     * A szép URL (slug;f15;sort-price_asc;page-2) szétbontása: [slug, szűrők]. A kategóriaoldal és az akciós oldal
     * (HB 7) közös értelmezője — a site JS initProductList-je ilyen címet ír a böngésző címsorába.
     */
    protected function parseBeautyUrl($categorySlug, Request $request)
    {
        if (strpos($categorySlug, ';') === false) {
            return [$categorySlug, $request->all()];
        }

        $parts = explode(';', $categorySlug);
        $realSlug = array_shift($parts);
        $filters = [];

        foreach ($parts as $part) {
            if (empty($part)) continue;

            // Szűrő tulajdonság (pl: ferfiaknak-f15 vagy csak f15)
            if (preg_match('/(?:.*-)?f(\d+)$/', $part, $matches)) {
                $filters['f_direct'][] = $matches[1];
            } elseif (preg_match('/^n(\d+)(min|max)-(.*)$/', $part, $matches)) {
                $filters['n'][$matches[1]][$matches[2]] = $matches[3];
            } elseif (strpos($part, '-') !== false) {
                $parts2 = explode('-', $part, 2);
                $key = $parts2[0];
                $value = $parts2[1] ?? '';
                $filters[$key] = $value;
                if ($key === 'page') {
                    $request->merge(['page' => $value]);
                }
            }
        }

        // Visszaalakítás standard formátumra a kompatibilitás miatt
        if (isset($filters['f_direct'])) {
            $dbProperties = \Weboldalnet\WebshopAiDefault\Models\WebshopProperty::whereIn('id', $filters['f_direct'])->get();
            foreach ($dbProperties as $dbProp) {
                $filters['f'][$dbProp->property_category_id][] = (string)$dbProp->id;
            }
            unset($filters['f_direct']);
        }

        return [$realSlug, $filters];
    }
}
