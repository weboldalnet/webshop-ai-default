<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HONNAN ÉRKEZETT A VÁSÁRLÓ (2026-11-27): a munkamenet első érkezésének forrása a rendelésen.
 *
 * A statisztika ebből számolja a „külső oldalról érkezett vásárlók rendeléseit és összegét”, és a látogatásnapló
 * (core public.page_visits) forrásaival együtt a forrásonkénti konverziót. Külön, indexelt oszlopok, mert ezekre
 * csoportosítunk. A meglévő rendeléseknél üres (a forrás visszamenőleg nem pótolható).
 */
return new class extends Migration
{
    private const COLUMNS = [
        'source' => 100,
        'medium' => 50,
        'campaign' => 150,
        'referrer_host' => 191,
        'landing_page' => 255,
    ];

    public function up(): void
    {
        if (!Schema::hasTable('public.webshop_orders')) {
            return;
        }

        foreach (self::COLUMNS as $column => $length) {
            if (!Schema::hasColumn('public.webshop_orders', $column)) {
                Schema::table('public.webshop_orders', function (Blueprint $table) use ($column, $length) {
                    $table->string($column, $length)->nullable();
                });
            }
        }

        if (!Schema::hasIndex('public.webshop_orders', 'webshop_orders_source_index')) {
            Schema::table('public.webshop_orders', function (Blueprint $table) {
                $table->index('source', 'webshop_orders_source_index');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('public.webshop_orders')) {
            return;
        }

        if (Schema::hasIndex('public.webshop_orders', 'webshop_orders_source_index')) {
            Schema::table('public.webshop_orders', fn (Blueprint $table) => $table->dropIndex('webshop_orders_source_index'));
        }

        foreach (array_keys(self::COLUMNS) as $column) {
            if (Schema::hasColumn('public.webshop_orders', $column)) {
                Schema::table('public.webshop_orders', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
