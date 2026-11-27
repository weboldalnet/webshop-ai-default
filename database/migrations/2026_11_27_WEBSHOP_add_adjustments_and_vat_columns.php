<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ÖSSZESÍTŐ ÉS ÁFA (2026-11-27, bővítési terv 2. lépés).
 *
 * - webshop_orders.adjustments: a szállításon, az utánvéten és a kuponon túli módosító sorok a leadás pillanatában
 *   (pl. kártyás −5%, betétdíj) — [{code, label, amount}]; az amount díjnál pozitív, kedvezménynél negatív.
 * - webshop_products.vat_key: a termék áfakulcsa (WebshopInvoiceRequestFactory::VAT_KEYS); üresen a bolt alapértéke.
 * - webshop_order_items.vat_key: a tétel áfakulcsa a leadáskor (a számla és a nettó statisztika ebből dolgozik).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public.webshop_orders') && !Schema::hasColumn('public.webshop_orders', 'adjustments')) {
            Schema::table('public.webshop_orders', fn (Blueprint $table) => $table->json('adjustments')->nullable());
        }

        if (Schema::hasTable('public.webshop_products') && !Schema::hasColumn('public.webshop_products', 'vat_key')) {
            Schema::table('public.webshop_products', fn (Blueprint $table) => $table->string('vat_key', 10)->nullable());
        }

        if (Schema::hasTable('public.webshop_order_items') && !Schema::hasColumn('public.webshop_order_items', 'vat_key')) {
            Schema::table('public.webshop_order_items', fn (Blueprint $table) => $table->string('vat_key', 10)->nullable());
        }
    }

    public function down(): void
    {
        foreach (['webshop_orders' => 'adjustments', 'webshop_products' => 'vat_key', 'webshop_order_items' => 'vat_key'] as $table => $column) {
            if (Schema::hasColumn('public.' . $table, $column)) {
                Schema::table('public.' . $table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
            }
        }
    }
};
