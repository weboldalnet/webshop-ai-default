
<div class="mb-1">
    <a class="menu-point collapsed @if(str_contains($url, 'webshop')) active @endif"
       data-toggle="collapse" href="#webshopCollapse" role="button"
    >
        <span><i class="fa-solid fa-cart-shopping mr-1"></i>Webshop</span>
        <i class="fa-solid fa-chevron-down"></i>
    </a>
    <div class="collapse collapse-box @if(str_contains($url, 'webshop')) show @endif " id="webshopCollapse">
        <div class="collapse-menu-points">
            @php
                $wsCommerce = \Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService::class;

                // Számlázás: a webshop beállításokban lévő főkapcsoló dönt, a
                // kiválasztott integráció beállítólinkje pedig a commerce-core
                // provider-nyilvántartásából jön – így egy új számlázó csomag
                // bekötéséhez ezt a menüt nem kell módosítani.
                $wsInvoicingEnabled = $wsCommerce::isInvoicingEnabled();
                $wsInvoiceProvider = $wsInvoicingEnabled ? $wsCommerce::getInvoiceProviderMeta() : null;

                // Fizetési és szállítási integrációk beállításai: csak azoké
                // jelenik meg, amelyek a pénztárban be vannak kapcsolva.
                $wsIntegrationLinks = $wsCommerce::getIntegrationSettingsLinks();
            @endphp

            <a href="/webshop/orders" class="fw-800">Rendelések</a>
            @if($wsInvoicingEnabled)
                <a href="/webshop/invoices">Számlák</a>
            @endif
            @if(class_exists(\Weboldalnet\CommerceCore\Models\Shipment::class))
                <a href="/webshop/shipments">Szállítmányok</a>
            @endif

            <a href="/webshop/withdrawals">Elállások</a>
            <a href="/webshop/statistics">Statisztika</a>

            <hr class="d-block w-fill my-1 mx-2">

            <a href="/webshop/categories">Kategóriák</a>
            <a href="/webshop/property-categories">Tulajdonságok</a>
            {{-- Termékmezők: nincs külön menüpontja, a Termékek listaoldaláról érhető el (user-kérés, 2026-11-27) --}}
            <a href="/webshop/products">Termékek</a>
            @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('admin_product_labels_enabled'))
                <a href="/webshop/labels">Címkék</a>
            @endif

            {{-- Kuponok: a kapcsoló mellett a route létezését is nézzük, mert a
                 kupon modul külön csomag – enélkül a menüpont törött linket adna
                 olyan projektben, ahol nincs telepítve. --}}
            @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('coupons_enabled')
                && \Illuminate\Support\Facades\Route::has('admin.webshop.coupons.index'))
                <a href="{{ route('admin.webshop.coupons.index') }}">Kuponok</a>
            @endif

            {{-- Vásárlók: a felhasználó modul (weboldalnet/commerce-users) bekapcsolva és telepítve --}}
            @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopUserService::isEnabled()
                && \Illuminate\Support\Facades\Route::has('admin.webshop.users.index'))
                <a href="{{ route('admin.webshop.users.index') }}">Vásárlók</a>
            @endif

            {{-- Modulok és a projekt saját menüpontjai (Extensions\WebshopAdminMenu, pl. webshop-pickup) --}}
            @foreach(\Weboldalnet\WebshopAiDefault\Extensions\WebshopAdminMenu::items() as $wsMenuItem)
                <a href="{{ $wsMenuItem['url'] }}">{{ $wsMenuItem['label'] }}</a>
            @endforeach

            {{-- Fordítások: csak többnyelvű projektben (a webshop szövegei a többi nyelven) --}}
            @if(\Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTranslationService::isMultiLanguage()
                && \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTranslationService::targetLocales()
                && \Illuminate\Support\Facades\Route::has('admin.webshop.translations.index'))
                <a href="{{ route('admin.webshop.translations.index') }}">Fordítások</a>
            @endif

            <a href="{{ route('admin.webshop.extra-settings.index') }}" class="fw-800">Webshop beállítások</a>

            @if($user->is_super)
                <hr class="d-block w-fill my-1 mx-2">
                <a href="/webshop/settings" class="fw-800">Beállítások</a>
                @foreach($wsIntegrationLinks['payment'] as $wsLink)
                    <a href="{{ $wsLink['url'] }}">{{ $wsLink['name'] }}</a>
                @endforeach
                @if($wsInvoiceProvider && !empty($wsInvoiceProvider['settings_url']))
                    <a href="{{ $wsInvoiceProvider['settings_url'] }}">{{ $wsInvoiceProvider['name'] }}</a>
                @endif
                @foreach($wsIntegrationLinks['shipping'] as $wsLink)
                    <a href="{{ $wsLink['url'] }}">{{ $wsLink['name'] }}</a>
                @endforeach
            @endif
        </div>
    </div>
</div>
