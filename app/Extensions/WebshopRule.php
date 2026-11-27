<?php

namespace Weboldalnet\WebshopAiDefault\Extensions;

use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;

/**
 * WEBSHOP-SZABÁLY (2026-11-27, bővítési terv 3. lépés): egy ügyfél egyedi kosár- és pénztárlogikája a projektben,
 * a csomag módosítása nélkül. Csak a szükséges horgokat kell felülírni, a többi nem csinál semmit.
 *
 * Bejegyzés: `config/webshop.php` › `rules` (osztálynevek), vagy a projekt saját szolgáltatójában
 * `WebshopRules::register(MyRule::class)`. A szabályt a konténer példányosítja, így függőséget is kaphat.
 *
 * Példák: Dr. Juice — „legalább 3 ballon” (validateCheckout), „ballon csak saját kiszállítással”
 * (filterShippingMethods), betétdíj (adjustments); Kisgergely — átvételi nap kapacitása (onOrderCreating).
 */
abstract class WebshopRule
{
    /**
     * Kosárba tételkor: hibaüzenet, ha a sor nem kerülhet a kosárba, különben null.
     *
     * @param array $options a sor kitöltött termékmezői (WebshopLineFieldService pillanatkép)
     * @param array $cart    a kosár a hozzáadás előtt (WebshopCartService::getContent())
     */
    public function validateCartLine(WebshopProduct $product, int $quantity, array $options, array $cart): ?string
    {
        return null;
    }

    /**
     * Módosító sorok az összesítőben (WebshopTotalsService): ['code', 'label', 'amount'], díjnál pozitív, kedvezménynél
     * negatív összeggel.
     *
     * @param array $context items, shipping, lines, cartItems, shippingMethod, paymentMethod, shippingData
     */
    public function adjustments(array $context): array
    {
        return [];
    }

    /**
     * A pénztárban választható szállítási módok szűrése (kód => felirat). Csak elvenni szabad belőle: új módot a
     * commerce-core ShippingManager-be kell bejegyezni.
     */
    public function filterShippingMethods(array $methods, array $cart): array
    {
        return $methods;
    }

    /**
     * Pénztár-ellenőrzés a rendelés előtt: hibák mezőnként (['mező' => 'üzenet']); üres tömb = rendben.
     * Az általános (mezőhöz nem köthető) hiba kulcsa lehet pl. 'cart'.
     *
     * @param array $data a beküldött pénztár-űrlap
     */
    public function validateCheckout(array $data, array $cart): array
    {
        return [];
    }

    /**
     * Extra adat a rendelésre (`webshop_orders.extra_data`). Ami megjelenítendő, az `['label' => …, 'value' => …]`
     * alakú (az admin rendelésnézet, a részletek-ablak, a levelek és a sikeres oldal kiírja); a nyers adat mehet a
     * `data` kulcsba. Pl. ['pickup' => ['label' => 'Átvétel', 'value' => 'Diósgyőr, nov. 23., 11–13', 'data' => [...]]].
     */
    public function orderExtraData(array $data, array $cart): array
    {
        return [];
    }

    /**
     * A rendelés tranzakciójában, a tételek létrehozása után (még a készletlevonás és a fizetés előtt). Itt lehet
     * zárolással foglalni (pl. átvételi nap kapacitása); WebshopCheckoutException-nel a teljes rendelés visszagörgetődik,
     * és a vásárló a kivétel üzenetét látja a mezőjénél.
     */
    public function onOrderCreating(WebshopOrder $order, array $data, array $cart): void
    {
    }
}
