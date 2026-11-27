<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AZ AKCIÓ UTOLSÓ NAPJA (2026-11-27, Herbatár HB 1): a termék akciós ára ezen a napon még él, a következő nap elején
 * a webshop:expire-sales magától törli (Beállítások › Termékek › „Akció lejárata” kapcsoló).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('public.webshop_products', 'sale_ends_at')) {
            Schema::table('public.webshop_products', function (Blueprint $table) {
                $table->date('sale_ends_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('public.webshop_products', 'sale_ends_at')) {
            Schema::table('public.webshop_products', function (Blueprint $table) {
                $table->dropColumn('sale_ends_at');
            });
        }
    }
};
