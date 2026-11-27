<?php

namespace Weboldalnet\WebshopAiDefault\Services\Webshop;

use Illuminate\Support\Facades\Session;
use Weboldalnet\WebshopAiDefault\Events\WebshopCartUpdated;
use Weboldalnet\WebshopAiDefault\Extensions\WebshopRules;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;

class WebshopCartService
{
    private const SESSION_KEY = 'webshop_cart';

    /** Kérésen belüli gyorsítótár a tételnevekhez a kérés nyelvén: [kulcs => [termék-id => [name, sec_name]]].
     *  A sorok kulcsa a kosársor kulcsa (lásd add()), a terméket a sor `product_id`-ja adja. */
    private static array $localizedNames = [];

    /**
     * KOSÁRSOR = TERMÉK + A KITÖLTÖTT TERMÉKMEZŐK (2026-11-27). Mezők nélkül a sor kulcsa a termékazonosító (mint
     * eddig), mezőkkel „termék-lenyomat” (WebshopLineFieldService::lineKey) — ugyanaz a torta két felirattal két sor.
     *
     * @param array $fieldInput a termékmezők beküldött értékei (mezőazonosító => érték); hibás vagy hiányzó kötelező
     *                          értékkel a termék nem kerül kosárba (a vezérlő előbb üzenetet ad róla)
     * @return int a ténylegesen kosárba tett mennyiség (készlethiánynál kevesebb lehet)
     */
    public static function add(int $productId, int $quantity = 1, array $fieldInput = []): int
    {
        $cart = self::getContent();
        $product = WebshopProduct::active()->find($productId);

        if (!$product) {
            return 0;
        }

        $fields = WebshopLineFieldService::normalize($product, $fieldInput);
        if ($fields['errors']) {
            return 0;
        }
        // a projekt szabályai (WebshopRule::validateCartLine) — a vezérlő előbb üzenetet ad róla
        if (WebshopRules::cartLineError($product, $quantity, $fields['options'], $cart) !== null) {
            return 0;
        }
        $lineKey = WebshopLineFieldService::lineKey($productId, $fields['options']);

        // Készlethatár: a termék MÁR kosárban lévő mennyiségével együtt (az összes sorával) nézzük, különben
        // többszöri "Kosárba" kattintással vagy eltérő felirattal túl lehetne lépni a raktárkészletet.
        $alreadyInCart = self::productQuantity($cart, $productId);
        $allowedQuantity = WebshopStockService::acceptableQuantity($product, $alreadyInCart + $quantity);
        $quantity = max(0, $allowedQuantity - $alreadyInCart);

        if ($quantity <= 0) {
            return 0;
        }

        if (isset($cart[$lineKey])) {
            $cart[$lineKey]['quantity'] += $quantity;
        } else {
            $basePrice = (float) ($product->sellingPrice() ?? 0);

            $cart[$lineKey] = [
                'line_key' => $lineKey,
                'product_id' => $product->id,
                'name' => $product->name,
                'sec_name' => $product->secondary_name,
                // az eredeti slug: a cím nyelvét a megjelenítés dönti el (WsUrl::productById)
                'slug' => $product->untranslated('slug'),
                'quantity' => $quantity,
                // egy darab ára a termékmezők felárával együtt (bruttó)
                'price' => $basePrice + WebshopLineFieldService::priceDelta($fields['options']),
                'base_price' => $basePrice,
                'options' => $fields['options'],
                'image' => $product->primary_image,
                'image_thumb' => $product->primary_image_thumb,
                'category_id' => $product->category_id,
                'weight' => $product->weight,
            ];
        }

        self::save($cart);

        return $quantity;
    }

    /**
     * @param int|string $lineKey a kosársor kulcsa (mezők nélküli sornál a termékazonosító)
     * @return int a beallitott mennyiseg (keszlethianynal kevesebb lehet)
     */
    public static function update(int|string $lineKey, int $quantity): int
    {
        $cart = self::getContent();

        if (!isset($cart[$lineKey])) {
            return 0;
        }

        if ($quantity <= 0) {
            self::remove($lineKey);
            return 0;
        }

        // Keszlethatar: tobbet nem lehet beallitani, mint amennyi raktaron van — a termek tobbi soraval egyutt
        $productId = (int) ($cart[$lineKey]['product_id'] ?? $lineKey);
        $otherLines = self::productQuantity($cart, $productId) - (int) $cart[$lineKey]['quantity'];
        $quantity = min($quantity, WebshopStockService::acceptableQuantity(WebshopProduct::find($productId), $otherLines + $quantity) - $otherLines);

        if ($quantity <= 0) {
            self::remove($lineKey);
            return 0;
        }

        $cart[$lineKey]['quantity'] = $quantity;
        self::save($cart);

        return $quantity;
    }

    /** @param int|string $lineKey a kosársor kulcsa (mezők nélküli sornál a termékazonosító) */
    public static function remove(int|string $lineKey): void
    {
        $cart = self::getContent();
        unset($cart[$lineKey]);
        self::save($cart);
    }

    /** Egy termék összes kosárbeli darabja (több sora is lehet, pl. eltérő felirattal). */
    public static function productQuantity(array $cart, int $productId): int
    {
        $quantity = 0;
        foreach ($cart as $lineKey => $item) {
            if ((int) ($item['product_id'] ?? $lineKey) === $productId) {
                $quantity += (int) ($item['quantity'] ?? 0);
            }
        }

        return $quantity;
    }

    public static function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public static function getContent(): array
    {
        return self::localized(Session::get(self::SESSION_KEY, []));
    }

    /**
     * A tételek neve a kérés nyelvén. A munkamenetben a hozzáadáskori név van, többnyelvű site-on viszont a vásárló
     * közben nyelvet válthat — a pénztár és a rendelés tételnevei a rendelés nyelvén legyenek. Egynyelvű projektben
     * nem kérdez le semmit (a tárolt név marad); egyébként kérésenként egyszer.
     */
    private static function localized(array $cart): array
    {
        if (!$cart || !WebshopTranslationService::isMultiLanguage() || app()->runningInConsole()) {
            return $cart;
        }

        $productIds = array_values(array_unique(array_map(fn ($item) => (int) ($item['product_id'] ?? 0), $cart)));
        $key = app()->getLocale() . '|' . implode(',', $productIds);
        if (!isset(self::$localizedNames[$key])) {
            self::$localizedNames[$key] = WebshopProduct::query()
                ->whereIn('id', $productIds)
                ->get()
                ->mapWithKeys(fn ($product) => [$product->id => ['name' => $product->name, 'sec_name' => $product->secondary_name]])
                ->all();
        }

        foreach ($cart as $lineKey => $item) {
            $productId = (int) ($item['product_id'] ?? $lineKey);
            if (isset(self::$localizedNames[$key][$productId])) {
                $cart[$lineKey] = array_merge($item, self::$localizedNames[$key][$productId]);
            }
        }

        return $cart;
    }

    public static function getCount(): int
    {
        $count = 0;
        foreach (self::getContent() as $item) {
            $count += $item['quantity'];
        }
        return $count;
    }

    public static function getTotal(): float
    {
        $total = 0;
        foreach (self::getContent() as $item) {
            $total += $item['quantity'] * $item['price'];
        }
        return (float) $total;
    }

    private static function save(array $cart): void
    {
        Session::put(self::SESSION_KEY, $cart);
        event(new WebshopCartUpdated($cart));
    }
}
