<?php

/*
 * Kosár: __('webshop::cart.*').
 * Nézet: site.webshop.cart.dropdown (a fejléc kosár-lenyílója). PHP: a WebshopCartController JSON-üzenetei és a
 * WebshopUserService::reorder() részben kosárba tett tétele.
 */
return [
    // cart/dropdown.blade.php
    'dropdown' => [
        'empty' => 'A kosár jelenleg üres.',
        'total' => 'Összesen:',
        'checkout' => 'Pénztár',
        'quote' => 'Ajánlatkérés',
        // bekapcsolt kosároldalnál (DJ 8) a lenyíló gombja
        'view_cart' => 'Tovább a kosárhoz',
    ],

    // Kosároldal (cart/index, DJ 8: site_cart_page_enabled)
    'page' => [
        'title' => 'Kosár',
        'empty' => 'A kosár jelenleg üres.',
        'continue' => 'Vásárlás folytatása',
    ],

    // WebshopCartController — kosárba tétel és mennyiség-módosítás (JSON message)
    'messages' => [
        'added' => 'A termék sikeresen kosárba került.',
        'out_of_stock' => 'Ebből a termékből jelenleg nincs több a raktáron.',
        // trans_choice(): angolul egyes/többes szám
        'added_partial' => 'Készlethiány miatt csak :count db került a kosárba.',
        'update_partial' => 'Készlethiány miatt csak :count db állítható be.',
    ],

    // WebshopUserService::reorder() — újrarendelésnél csak részben kosárba tett termék
    'reorder' => [
        'partial' => ':name (:added / :quantity db)',
    ],

    // Soronkénti termékmezők (WebshopLineFieldService, 2026-11-27)
    'line_fields' => [
        'required' => 'Töltsd ki: :field.',
        'required_checkbox' => 'Jelöld be: :field.',
        'invalid_option' => 'Válassz a felsoroltak közül: :field.',
        'too_long' => ':field: legfeljebb :max karakter lehet.',
        'choose_on_product_page' => 'Ennél a terméknél a termékoldalon adhatod meg a részleteket.',
    ],
];
