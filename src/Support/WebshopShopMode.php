<?php

namespace Weboldalnet\WebshopAiDefault\Support;

use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * Bemutató mód (2026-11-27, Herbatár HB 3): a webshop nem árul — nincs kosár, pénztár, fizetés, fiók, összehasonlítás és
 * elállás; a termékek böngészhetők. A nézetek ebből döntenek a gombokról, az útvonalakat a ShowcaseGate zárja le.
 */
final class WebshopShopMode
{
    /**
     * A bemutató módban lezárt webshop-útvonalak névrészei (site.webshop.[nyelv.]<rész>.*). A fizetés eredmény-oldala és az
     * elállás szándékosan nincs köztük: a bemutató mód bekapcsolása előtti rendelések fizetése és elállása működjön tovább
     * (az elállás láblécbeli linkje viszont eltűnik). A fizetési szolgáltatók visszahívásai (commerce.*) nem érintettek.
     */
    public const BLOCKED_ROUTE_PARTS = ['cart', 'checkout', 'compare', 'account', 'coupon'];

    public static function showcase(): bool
    {
        return WebshopSettingsService::getBool('site_shop_showcase');
    }

    /** Árul-e a bolt (a kosár- és pénztárelemek megjelenítéséhez). */
    public static function selling(): bool
    {
        return !self::showcase();
    }

    /** Bemutató módban lezárt útvonal-e. */
    public static function isBlockedRoute(?string $routeName): bool
    {
        if (!$routeName || !str_starts_with($routeName, 'site.webshop.')) {
            return false;
        }
        $parts = explode('.', substr($routeName, strlen('site.webshop.')));
        // nyelvi előtag: site.webshop.en.checkout.index
        $first = strlen($parts[0] ?? '') === 2 && isset($parts[1]) ? $parts[1] : ($parts[0] ?? '');

        return in_array($first, self::BLOCKED_ROUTE_PARTS, true);
    }
}
