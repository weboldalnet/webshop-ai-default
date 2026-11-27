<?php

namespace Weboldalnet\WebshopAiDefault\Services\Webshop;

use Weboldalnet\WebshopAiDefault\Extensions\WebshopRules;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;

/**
 * A RENDELÉS ÖSSZESÍTŐJE EGY HELYEN (2026-11-27, bővítési terv 2. lépés).
 *
 * Tételek + szállítás + módosító sorok = végösszeg. Eddig öt helyen számolták külön (kosár, pénztár-JS, rendelés
 * mentése, admin kézi rendelés, utólagos bontás); most a pénztár összesítője (AJAX), a rendelés mentése és a
 * termékoldal kártyás ára is ebből dolgozik, a mentett rendelés bontása pedig a mentett sorokból.
 *
 * Módosító sor: ['code', 'label', 'amount'] — díjnál pozitív, kedvezménynél negatív összeg (bruttó, a rendelés
 * pénznemében). A sorrend: utánvét-felár, kuponkedvezmény, a projekt és a modulok sorai (registerAdjuster), végül a
 * fizetési mód kedvezménye vagy felára, amely az addigi összegből számol (pl. kártyás −5% a végösszegből).
 */
class WebshopTotalsService
{
    public const LINE_COD = 'cod';
    public const LINE_COUPON = 'coupon';
    public const LINE_PAYMENT = 'payment';

    /** A fizetési módonkénti kedvezmény / felár beállítása (JSON): {kód: {percent, label, product_label}} */
    public const SETTING_PAYMENT_ADJUSTMENTS = 'site_checkout_payment_adjustments';

    /** A %-os módosító határa: elírás (pl. -50 helyett -500) ne nullázhassa a végösszeget */
    public const MAX_PAYMENT_PERCENT = 50;

    /** @var array<int, callable> */
    private static array $adjusters = [];

    /**
     * Saját módosító sor (projekt, modul). A hívás a számolás állását kapja (lásd forCart: items, shipping, lines,
     * cart, shipping_method, payment_method), és sorok tömbjét adja vissza, pl.
     * ['code' => 'deposit', 'label' => 'Betétdíj', 'amount' => 5600.0].
     */
    public static function registerAdjuster(callable $adjuster): void
    {
        self::$adjusters[] = $adjuster;
    }

    /**
     * A kosár összesítője a választott szállítási és fizetési móddal.
     *
     * @param array      $cartItems    a kosár sorai (WebshopCartService::getContent())
     * @param array|null $couponResult a kupon eredménye; null = az aktuális (WebshopCouponService::currentResult())
     * @param array|null $shippingData a szállítási cím, ha már ismert (körzetes díjhoz)
     * @return array{items: float, shipping: float, lines: array<int, array{code: string, label: string, amount: float}>, total: float}
     */
    public static function forCart(array $cartItems, ?string $shippingMethod, ?string $paymentMethod, ?array $couponResult = null, ?array $shippingData = null): array
    {
        $items = 0.0;
        foreach ($cartItems as $item) {
            $items += (int) ($item['quantity'] ?? 0) * (float) ($item['price'] ?? 0);
        }
        $items = round($items, 2);

        $shipping = round(WebshopCommerceService::calculateShippingCost($shippingMethod, $items, 'HUF', $cartItems, $shippingData), 2);
        $lines = [];

        // Utánvét-felár (beállításból; 0-nál nincs sor)
        if ($paymentMethod === WebshopCheckoutService::PAYMENT_METHOD_COD) {
            $codFee = (float) WebshopSettingsService::get('site_checkout_payment_cod_fee', 0);
            if ($codFee != 0.0) {
                $lines[] = self::line(self::LINE_COD, __('webshop::checkout.summary.cod_fee'), $codFee);
            }
        }

        // Kuponkedvezmény: a termékekre vonatkozik; a kupon modul garantálja, hogy nem nagyobb a termékösszegnél
        $couponResult ??= WebshopCouponService::currentResult();
        if ($couponResult && !empty($couponResult['success']) && (float) $couponResult['discount'] > 0) {
            $lines[] = self::line(self::LINE_COUPON, __('webshop::checkout.summary.coupon_discount'), -(float) $couponResult['discount'], [
                'coupon_code' => $couponResult['coupon_code'] ?? null,
            ]);
        }

        // a webshop-szabályok (WebshopRule::adjustments), majd a közvetlenül bejegyzett módosítók
        $adjusters = array_merge([fn (array $context) => WebshopRules::adjustments($context)], self::$adjusters);
        foreach ($adjusters as $adjuster) {
            $context = compact('items', 'shipping', 'lines', 'cartItems', 'shippingMethod', 'paymentMethod', 'shippingData');
            foreach ((array) $adjuster($context) as $extra) {
                if (is_array($extra) && isset($extra['code'], $extra['amount']) && (float) $extra['amount'] != 0.0) {
                    $lines[] = self::line((string) $extra['code'], (string) ($extra['label'] ?? $extra['code']), (float) $extra['amount']);
                }
            }
        }

        // A fizetési mód kedvezménye / felára az addigi végösszegből (kártyás −5%: 20 400 Ft-ból −1 020 Ft)
        if ($rule = self::paymentAdjustment($paymentMethod)) {
            $base = $items + $shipping + self::sum($lines);
            $amount = round($base * $rule['percent'] / 100, 0);
            if ($amount != 0.0) {
                $lines[] = self::line(self::LINE_PAYMENT, $rule['label'], $amount, ['percent' => $rule['percent']]);
            }
        }

        return [
            'items' => $items,
            'shipping' => $shipping,
            'lines' => $lines,
            'total' => max(0.0, round($items + $shipping + self::sum($lines), 2)),
        ];
    }

    /** Egy kód sorainak összege (pl. utánvét: LINE_COD) — 0, ha nincs ilyen sor. */
    public static function amountOf(array $totals, string $code): float
    {
        return round(self::sum(array_filter($totals['lines'], fn ($line) => $line['code'] === $code)), 2);
    }

    /** A rendelés `adjustments` oszlopába kerülő sorok: minden, aminek nincs saját oszlopa (utánvét, kupon). */
    public static function extraLines(array $totals): array
    {
        return array_values(array_map(
            fn ($line) => ['code' => $line['code'], 'label' => $line['label'], 'amount' => $line['amount']],
            array_filter($totals['lines'], fn ($line) => !in_array($line['code'], [self::LINE_COD, self::LINE_COUPON], true))
        ));
    }

    /**
     * A fizetési mód kedvezménye / felára a beállításból, vagy null.
     *
     * @return array{percent: float, label: string, product_label: ?string}|null
     */
    public static function paymentAdjustment(?string $paymentMethod): ?array
    {
        if (!$paymentMethod) {
            return null;
        }

        $rule = self::paymentAdjustments()[$paymentMethod] ?? null;
        $percent = (float) ($rule['percent'] ?? 0);

        if (!$rule || $percent == 0.0 || abs($percent) > self::MAX_PAYMENT_PERCENT) {
            return null;
        }

        $sign = $percent < 0 ? '−' : '+';
        $defaultLabel = $percent < 0
            ? __('webshop::checkout.summary.payment_discount', ['percent' => $sign . self::percentText(abs($percent))])
            : __('webshop::checkout.summary.payment_fee', ['percent' => $sign . self::percentText(abs($percent))]);

        return [
            'percent' => $percent,
            'label' => trim((string) ($rule['label'] ?? '')) ?: $defaultLabel,
            'product_label' => trim((string) ($rule['product_label'] ?? '')) ?: null,
        ];
    }

    /** @return array<string, array{percent: float|string, label: ?string, product_label: ?string}> */
    public static function paymentAdjustments(): array
    {
        $value = json_decode((string) WebshopSettingsService::get(self::SETTING_PAYMENT_ADJUSTMENTS, ''), true);

        return is_array($value) ? $value : [];
    }

    /**
     * A termékoldalra kiírható fizetési ajánlat („Kártyával 14 155 Ft (−5%)”): az első olyan bekapcsolt fizetési mód,
     * amelynek kedvezménye és termékoldali felirata is van. Felár sosem kerül a termékoldalra.
     *
     * @return array{label: string, price: float, percent: string}|null
     */
    public static function productOffer(?float $price): ?array
    {
        if ($price === null || $price <= 0) {
            return null;
        }

        foreach (array_keys(WebshopCommerceService::getAvailablePaymentMethods()) as $code) {
            $rule = self::paymentAdjustment((string) $code);
            if ($rule && $rule['percent'] < 0 && $rule['product_label']) {
                return [
                    'label' => $rule['product_label'],
                    'price' => round($price * (1 + $rule['percent'] / 100), 0),
                    'percent' => '−' . self::percentText(abs($rule['percent'])) . '%',
                ];
            }
        }

        return null;
    }

    /** Teszteknek: a bejegyzett módosítók törlése. */
    public static function flushAdjusters(): void
    {
        self::$adjusters = [];
    }

    private static function line(string $code, string $label, float $amount, array $meta = []): array
    {
        return ['code' => $code, 'label' => $label, 'amount' => round($amount, 2)] + $meta;
    }

    private static function sum(array $lines): float
    {
        return array_sum(array_map(fn ($line) => (float) $line['amount'], $lines));
    }

    private static function percentText(float $percent): string
    {
        return rtrim(rtrim(number_format($percent, 2, ',', ''), '0'), ',');
    }
}
