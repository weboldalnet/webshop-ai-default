<?php

namespace Weboldalnet\WebshopAiDefault\Support;

use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * Látszik-e egy termék ára (2026-11-27, Herbatár HB 4): a régi kapcsoló (site_product_prices_visible) mellett harmadik
 * állapot — „csak az akciós ár látszik” (site_product_prices_sale_only): rejtett árú boltban az akciós termék ára mégis.
 * A termékkártya, a termékoldal, a kereső, az összehasonlítás és a kapcsolódó termékek ablaka ezt kérdezi.
 */
final class WebshopPriceVisibility
{
    public static function visible(?WebshopProduct $product = null): bool
    {
        if (self::allVisible()) {
            return true;
        }

        return $product !== null && self::saleOnly() && $product->hasActiveSale();
    }

    /** Minden ár látszik (a régi kapcsoló). */
    public static function allVisible(): bool
    {
        return WebshopSettingsService::getBool('site_product_prices_visible', true);
    }

    /** Lehet-e egyáltalán ár a listában (oszlopfejléc, sor): minden ár, vagy legalább az akciósak. */
    public static function anyVisible(): bool
    {
        return self::allVisible() || self::saleOnly();
    }

    private static function saleOnly(): bool
    {
        return WebshopSettingsService::getBool('site_product_prices_sale_only');
    }
}
