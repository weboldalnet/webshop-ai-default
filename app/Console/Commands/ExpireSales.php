<?php

namespace Weboldalnet\WebshopAiDefault\Console\Commands;

use Illuminate\Console\Command;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * A lejárt akciók megszüntetése (2026-11-27, Herbatár HB 1): ahol az akció utolsó napja (sale_ends_at) elmúlt, az
 * akciós ár törlődik. Modellmentéssel, így az ártörténet (Omnibusz) is rögzíti. Az ütemező naponta 00:05-kor futtatja.
 */
class ExpireSales extends Command
{
    protected $signature = 'webshop:expire-sales {--dry-run : Csak kiírja, mit törölne}';

    protected $description = 'A lejárt akciós árak törlése (az akció utolsó napja után)';

    public function handle(): int
    {
        if (!WebshopConnection::schema()->hasColumn('public.webshop_products', 'sale_ends_at')) {
            $this->warn('Nincs sale_ends_at oszlop (migráció: 2026_11_27_WEBSHOP_add_sale_ends_at_to_products).');

            return self::SUCCESS;
        }
        if (!WebshopSettingsService::getBool('product_sale_end_enabled')) {
            $this->info('Az „Akció lejárata” ki van kapcsolva.');

            return self::SUCCESS;
        }

        $expired = WebshopProduct::query()
            ->whereNotNull('sale_ends_at')
            ->whereDate('sale_ends_at', '<', now()->toDateString())
            ->get();

        foreach ($expired as $product) {
            $this->line(($this->option('dry-run') ? '[próba] ' : '') . "#{$product->id} {$product->name} — akció vége: {$product->sale_ends_at->format('Y-m-d')}");
            if (!$this->option('dry-run')) {
                $product->update(['sale_price' => null, 'sale_ends_at' => null]);
            }
        }

        $this->info($expired->count() . ' lejárt akció' . ($this->option('dry-run') ? ' (próba)' : ' törölve') . '.');

        return self::SUCCESS;
    }
}
