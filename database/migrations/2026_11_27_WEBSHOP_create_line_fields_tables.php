<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SORONKÉNTI TERMÉKMEZŐK (2026-11-27, bővítési terv 1. lépés): a vásárló a termékhez a kosárba tételkor ad meg
 * adatot — pl. „Felirat a tortára” (szöveg), „Új ballon / csere” (választó, opciónként árkülönbözettel).
 *
 * - webshop_line_fields: a mező (típus, kötelező, max. hossz, hatókör: minden termék / kategóriák / termékek);
 * - webshop_line_field_options: a választó opciói (külön sor, hogy a címkéjük fordítható legyen);
 * - webshop_order_items.options: a rendeléskori értékek pillanatképe (a mező később átírható vagy törölhető).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('public.webshop_line_fields')) {
            Schema::create('public.webshop_line_fields', function (Blueprint $table) {
                $table->id();
                $table->string('label');
                $table->string('type', 20)->default('text');
                $table->boolean('is_required')->default(false);
                $table->unsignedSmallInteger('max_length')->nullable();
                $table->string('placeholder')->nullable();
                $table->text('help')->nullable();
                //-> jelölőnél a bepipálás felára (bruttó); szövegnél és választónál 0
                $table->decimal('price_delta', 12, 2)->default(0);
                $table->string('applies_to', 20)->default('all');
                $table->json('category_ids')->nullable();
                $table->json('product_ids')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('public.webshop_line_field_options')) {
            Schema::create('public.webshop_line_field_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('line_field_id')->constrained('public.webshop_line_fields')->cascadeOnDelete();
                $table->string('label');
                $table->decimal('price_delta', 12, 2)->default(0);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('public.webshop_order_items') && !Schema::hasColumn('public.webshop_order_items', 'options')) {
            Schema::table('public.webshop_order_items', function (Blueprint $table) {
                $table->json('options')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('public.webshop_order_items', 'options')) {
            Schema::table('public.webshop_order_items', fn (Blueprint $table) => $table->dropColumn('options'));
        }

        Schema::dropIfExists('public.webshop_line_field_options');
        Schema::dropIfExists('public.webshop_line_fields');
    }
};
