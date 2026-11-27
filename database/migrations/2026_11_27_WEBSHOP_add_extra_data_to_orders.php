<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RENDELÉS-EXTRÁK (2026-11-27, bővítési terv 3. lépés): a szabályok és a modulok saját adata a rendelésen
 * (WebshopRule::orderExtraData), pl. az átvétel helye, napja és idősávja. A megjelenítendő elemek
 * `{label, value}` alakúak; a nyers adat a `data` kulcsban.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public.webshop_orders') && !Schema::hasColumn('public.webshop_orders', 'extra_data')) {
            Schema::table('public.webshop_orders', fn (Blueprint $table) => $table->json('extra_data')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('public.webshop_orders', 'extra_data')) {
            Schema::table('public.webshop_orders', fn (Blueprint $table) => $table->dropColumn('extra_data'));
        }
    }
};
