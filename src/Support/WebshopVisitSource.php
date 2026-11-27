<?php

namespace Weboldalnet\WebshopAiDefault\Support;

use Illuminate\Http\Request;

/**
 * HONNAN ÉRKEZETT A VÁSÁRLÓ (2026-11-27): a munkamenet első érkezésének forrása a rendelésen.
 *
 * A core látogatásnaplója (App\Support\VisitSource) a munkamenet első oldalmegnyitásakor teszi el a forrást a
 * `wn_visit_source` munkamenet-kulcsba, a rendelés ezt kapja. Régebbi core-klónban (VisitSource nélkül) a webshop
 * első oldalmegnyitása rögzíti, egyszerűsítve: UTM-forrás, különben a hivatkozó domain, különben közvetlen.
 */
final class WebshopVisitSource
{
    /** Azonos a core App\Support\VisitSource::SESSION_KEY-jével: a kettő ugyanazt a kulcsot olvassa és írja. */
    public const SESSION_KEY = 'wn_visit_source';

    /** A rendelés oszlopai és a hosszuk (2026_11_27_WEBSHOP_add_visit_source_to_orders). */
    public const COLUMNS = [
        'source' => 100,
        'medium' => 50,
        'campaign' => 150,
        'referrer_host' => 191,
        'landing_page' => 255,
    ];

    /** Az első érkezés elmentése, ha a munkamenetben még nincs (a core tracker ezt általában már megtette). */
    public static function remember(Request $request): void
    {
        if (!$request->hasSession() || is_array($request->session()->get(self::SESSION_KEY))) {
            return;
        }

        if (class_exists(\App\Support\VisitSource::class)) {
            \App\Support\VisitSource::remember($request);

            return;
        }

        $ownHost = preg_replace('/^www\./', '', mb_strtolower($request->getHost()));
        $referrer = parse_url((string) $request->headers->get('referer', ''), PHP_URL_HOST);
        $referrer = $referrer ? preg_replace('/^(www|m|l|lm)\./', '', mb_strtolower($referrer)) : null;
        $referrer = $referrer === $ownHost ? null : $referrer;
        $utmSource = trim((string) $request->query('utm_source', ''));
        $utmMedium = trim((string) $request->query('utm_medium', ''));
        $utmCampaign = trim((string) $request->query('utm_campaign', ''));

        $request->session()->put(self::SESSION_KEY, [
            'source' => $utmSource !== '' ? mb_strtolower($utmSource) : ($referrer ?? '(direct)'),
            'medium' => $utmMedium !== '' ? mb_strtolower($utmMedium) : ($referrer ? 'referral' : '(none)'),
            'campaign' => $utmCampaign !== '' ? $utmCampaign : null,
            'referrer_host' => $referrer,
            'landing_page' => '/' . ltrim($request->path(), '/'),
        ]);
    }

    /**
     * A rendelés forrás-oszlopai a munkamenetből. Üres tömb, ha nincs adat, vagy a séma még a migráció előtti
     * (a rendelés akkor is létrejön).
     */
    public static function orderAttributes(): array
    {
        $source = session(self::SESSION_KEY);

        if (!is_array($source) || !WebshopConnection::schema()->hasColumn('public.webshop_orders', 'source')) {
            return [];
        }

        $attributes = [];
        foreach (self::COLUMNS as $column => $length) {
            $value = $source[$column] ?? null;
            $attributes[$column] = is_string($value) && $value !== '' ? mb_substr($value, 0, $length) : null;
        }

        return $attributes;
    }
}
