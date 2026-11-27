<?php

namespace Weboldalnet\WebshopAiDefault\Checkout;

use Illuminate\Http\Request;

/**
 * A PÉNZTÁR EGY SZAKASZA (2026-11-27, bővítési terv 4. lépés). A pénztár ezekből a szakaszokból épül fel
 * (WebshopCheckoutSections): mindegyiknek saját nézete, helye, sorrendje, láthatósága és validációs szabályai vannak.
 * A projekt vagy egy modul kicserél, kivesz, áthelyez vagy újat szúr be — a `checkout/index` lemásolása nélkül.
 *
 * Helyek (region):
 *  - top:   a rendelési űrlap ELŐTT, teljes szélességben (értesítő, kosár tartalma);
 *  - left / right: az űrlap két oszlopa (asztali nézetben egymás mellett, mobilon egymás alatt);
 *  - main:  az oszlopok alatt, saját szélességgel (`width()`), pl. kérdőív, kupon, megjegyzés, összesítő.
 * A szakasz nézete a pénztár összes változóját látja, plusz a `viewData()` elemeit, a `$checkoutSection`-t és
 * a lépés sorszámát (`$checkoutStep`, ha a szakasz lépés: `stepTitle()`).
 */
abstract class WebshopCheckoutSection
{
    public const REGION_TOP = 'top';
    public const REGION_LEFT = 'left';
    public const REGION_RIGHT = 'right';
    public const REGION_MAIN = 'main';

    /** Egyedi kulcs; azonos kulccsal bejegyzett szakasz lecseréli a korábbit. */
    abstract public function key(): string;

    /** A szakasz Blade-nézete (pl. 'site.webshop.checkout.partials.note'). */
    abstract public function view(): string;

    public function region(): string
    {
        return self::REGION_MAIN;
    }

    /** Sorrend a helyén belül (kisebb előbb). */
    public function sort(): int
    {
        return 500;
    }

    /** Bootstrap oszlop-osztály a `main` helyen (a többi helyen nem használt). */
    public function width(WebshopCheckoutContext $context): string
    {
        return 'col-12 mb-4';
    }

    public function visible(WebshopCheckoutContext $context): bool
    {
        return true;
    }

    /** A nézetnek átadott saját adatok. */
    public function viewData(WebshopCheckoutContext $context): array
    {
        return [];
    }

    /** A kérés előkészítése a validáció előtt (pl. egy mező alapértéke). Csak a látható szakaszoknál fut. */
    public function prepare(Request $request, WebshopCheckoutContext $context): void
    {
    }

    /** Laravel-validációs szabályok a beküldött pénztárra. Csak a látható szakaszoknál fut. */
    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        return [];
    }

    /** Saját hibaüzenetek a szabályokhoz (`mező.szabály` => szöveg). */
    public function messages(): array
    {
        return [];
    }

    /** Ha a szakasz egy számozott lépés (lépésjelzős pénztár), a lépés rövid címe; különben null. */
    public function stepTitle(): ?string
    {
        return null;
    }
}
