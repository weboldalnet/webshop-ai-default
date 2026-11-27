<?php

namespace Weboldalnet\WebshopAiDefault\Console\Commands;

use Illuminate\Console\Command;

/**
 * A projekt állandó webshop-bővítési fájlja (2026-11-27): `app/Providers/WebshopServiceProvider.php` a csomag
 * mintájából, és a bejegyzése a `bootstrap/providers.php`-ba. Meglévő fájlt nem ír felül.
 */
class InstallWebshopExtensions extends Command
{
    protected $signature = 'webshop:install-extensions';

    protected $description = 'A projekt webshop-bővítési szolgáltatójának létrehozása (app/Providers/WebshopServiceProvider.php)';

    private const PROVIDER_CLASS = 'App\\Providers\\WebshopServiceProvider';

    public function handle(): int
    {
        $target = app_path('Providers/WebshopServiceProvider.php');

        if (is_file($target)) {
            $this->info('Már létezik: app/Providers/WebshopServiceProvider.php — nem írtam felül.');
        } else {
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }
            copy(__DIR__ . '/../../../stubs/WebshopServiceProvider.php.stub', $target);
            $this->info('Létrehozva: app/Providers/WebshopServiceProvider.php');
        }

        $providers = base_path('bootstrap/providers.php');
        if (!is_file($providers)) {
            $this->warn('Nincs bootstrap/providers.php: a szolgáltatót kézzel kell bejegyezni (' . self::PROVIDER_CLASS . ').');

            return self::SUCCESS;
        }

        $content = file_get_contents($providers);
        if (str_contains($content, self::PROVIDER_CLASS)) {
            $this->info('Már be van jegyezve a bootstrap/providers.php-ban.');

            return self::SUCCESS;
        }

        $updated = preg_replace('/\n\];\s*$/', "\n    " . self::PROVIDER_CLASS . "::class,\n];\n", $content, 1, $count);
        if (!$count) {
            $this->warn('A bootstrap/providers.php szerkezete szokatlan: a szolgáltatót kézzel kell bejegyezni (' . self::PROVIDER_CLASS . ').');

            return self::SUCCESS;
        }

        file_put_contents($providers, $updated);
        $this->info('Bejegyezve: bootstrap/providers.php');

        return self::SUCCESS;
    }
}
