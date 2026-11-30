<?php

namespace Weboldalnet\WebshopAiDefault\Helpers;

use Carbon\Carbon;

/**
 * Nyelvfüggő formázás a vásárlói oldalra és a levelekre. Blade-ben a `WsFormat` aliasszal:
 * {{ WsFormat::money($order->total) }}, {{ WsFormat::datetime($order->created_at) }}.
 *
 * A formátum a webshop::common nyelvi fájlból jön; magyarul ugyanazt adja, mint a core hufFormat() (12 990 Ft).
 * Levélben és parancssorban a hívó állítja be a nyelvet (Mail::locale(), App::setLocale()) — ez a segéd a mindenkori
 * app()->getLocale()-t követi.
 */
class WebshopHelper
{
    public static function number($value, int $decimals = 0): string
    {
        return number_format(
            (float) $value,
            $decimals,
            __('webshop::common.decimal_separator'),
            __('webshop::common.thousands_separator')
        );
    }

    public static function money($amount, int $decimals = 0): string
    {
        return __('webshop::common.money', ['amount' => self::number($amount, $decimals)]);
    }

    /**
     * Összeg a rendelés pénznemében, a levelekhez (2026-11-30, Dr. Juice H5): forintnál (és üres pénznemnél) ugyanaz,
     * mint a money() — „13 650 Ft”, ahogy a site is írja —, más pénznemnél a szám mellé a kód kerül („1 250 EUR”).
     */
    public static function orderMoney($amount, ?string $currency = null, int $decimals = 0): string
    {
        $currency = strtoupper(trim((string) $currency));

        if ($currency === '' || $currency === 'HUF') {
            return self::money($amount, $decimals);
        }

        return self::number($amount, $decimals) . ' ' . $currency;
    }

    public static function date($value): string
    {
        return self::formatDate($value, 'date');
    }

    public static function datetime($value): string
    {
        return self::formatDate($value, 'datetime');
    }

    protected static function formatDate($value, string $format): string
    {
        if (empty($value)) {
            return '';
        }

        $date = $value instanceof \DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value);

        return $date->format(__('webshop::common.' . $format));
    }
}
