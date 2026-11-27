<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Admin\Webshop;

use App\Http\Controllers\Admin\AdminExtendedController;
use Weboldalnet\WebshopAiDefault\Mail\WebshopAdminOrderMail;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTotalsService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopUserService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopInvoiceRequestFactory;
use Illuminate\Http\Request;

class WebshopSettingController extends AdminExtendedController
{
    public function index()
    {
        return view('admin.webshop.settings.index', [
            'ws' => WebshopSettingsService::all(),
            'paymentMethods' => WebshopCommerceService::getAllPaymentMethodLabels(),
            // Fizetési és szállítási integrációk: a listák a commerce-core
            // provider-nyilvántartásából jönnek, a kikapcsolt modulokkal együtt –
            // különben nem lenne honnan visszakapcsolni őket.
            'onlinePaymentProviders' => WebshopCommerceService::getOnlinePaymentProviders(),
            'shippingGroups' => WebshopCommerceService::getShippingGroups(),
            // Számlázás: a telepített integrációk listája a commerce-core-ból jön,
            // így egy új számlázó csomag külön módosítás nélkül megjelenik.
            'invoiceProviders' => WebshopCommerceService::getAvailableInvoiceProviders(),
            'invoicingProvider' => WebshopCommerceService::getInvoicingProvider(),
            'invoicingEnabled' => WebshopCommerceService::isInvoicingEnabled(),
            // A számla extra tételei (szállítás, utánvét, kupon) – a lista a
            // factory konstansából jön, így egy új tétel itt sem igényel módosítást.
            'invoiceExtraLines' => WebshopInvoiceRequestFactory::EXTRA_LINES,
            'invoiceVatKeys' => WebshopInvoiceRequestFactory::VAT_KEYS,
            'invoiceVatKey' => WebshopInvoiceRequestFactory::vatKey(),
            // Vásárlói fiókok: telepítve van-e a felhasználó modul (a kapcsoló önmagában nem elég)
            'usersInstalled' => WebshopUserService::isInstalled(),
        ]);
    }

    public function update(Request $request)
    {
        $checkboxKeys = [
            'category_icon_enabled', 'category_parent_enabled', 'category_related_enabled',
            // Egyedi kategória menüsor (csak többszintes kategóriarendszerrel értelmes)
            'category_custom_menu_enabled',
            'category_product_card_properties_enabled', 'product_stock_enabled', 'product_related_enabled',
            'product_price_enabled', 'product_gallery_enabled', 'product_variations_enabled',
            'site_product_list_group_variations',
            'admin_product_labels_enabled',
            'site_category_view_switcher_enabled', 'site_related_products_modal_enabled',
            'site_product_reviews_enabled', 'site_product_prices_visible',
            // Vélemények kezelése és a vásárlás ellenőrzése (WebshopReviewService)
            'site_product_reviews_moderation', 'site_product_reviews_verified_only',
            'site_checkout_phone_enabled', 'site_checkout_company_enabled',
            'site_checkout_tax_number_enabled', 'site_checkout_billing_enabled',
            'site_checkout_shipping_enabled', 'site_product_compare_enabled',
            'site_header_search_enabled',
            // Checkout fizetési és szállítási lehetőségek
            'site_checkout_payment_options_enabled',
            'site_checkout_payment_online_enabled',
            'site_checkout_payment_cod_enabled',
            'site_checkout_payment_bank_transfer_enabled',
            'site_checkout_payment_on_site_enabled',
            'site_checkout_shipping_options_enabled',
            'site_checkout_shipping_home_delivery_enabled',
            'site_checkout_shipping_parcel_locker_enabled',
            'site_checkout_shipping_pickup_enabled',
            // Új beállítások
            'product_extra_gallery_enabled',
            'product_document_upload_enabled',
            'product_secondary_name_enabled',
            'product_short_desc_instead_of_properties_enabled',
            'product_crm_id_enabled',
            'category_sizing_enabled',
            'category_list_image_enabled',
            'category_merchant_feed_enabled',
            // Számlázás főkapcsoló
            'invoicing_enabled',
            // Kupon modul főkapcsoló
            'coupons_enabled',
            // Vásárlói fiókok (weboldalnet/commerce-users) — WebshopUserService
            WebshopUserService::SETTING_ENABLED,
            WebshopUserService::SETTING_LOGIN_REQUIRED,
            WebshopUserService::SETTING_ORDERS,
            WebshopUserService::SETTING_REORDER,
            WebshopUserService::SETTING_ADDRESSES,
            // Többnyelvű webshop: a fordítatlan nevű termék a nyelvi oldalon rejtve (WebshopTranslationService)
            \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTranslationService::SETTING_HIDE_UNTRANSLATED,
        ];

        // Dinamikusan hozzáadjuk az online fizetési módok checkbox kulcsait.
        // A telepített (akár épp kikapcsolt) integrációk is szerepelnek, mert a
        // beállítófelület is felkínálja őket.
        foreach (array_keys(WebshopCommerceService::getOnlinePaymentProviders()) as $code) {
            $checkboxKeys[] = 'site_checkout_payment_method_' . $code . '_enabled';
        }

        // Ugyanígy a szállítási csoportokon belüli futárszolgálatok kulcsait
        foreach (WebshopCommerceService::getShippingGroups() as $group) {
            foreach (array_keys($group['methods']) as $code) {
                $checkboxKeys[] = 'site_checkout_shipping_method_' . $code . '_enabled';
            }
        }

        // A számla extra tételei: tételenként egy be/ki kapcsoló és egy névmező.
        //
        // A kapcsolókat CSAK akkor dolgozzuk fel, ha az űrlapon ott volt a
        // jelölő mező. Egy be nem küldött checkbox ugyanis megkülönböztethetetlen
        // a kikapcsolttól: ha a blokk bármiért kimaradna a nézetből (pl. mert
        // egy feltétel köré kerül), minden mentés némán 'false'-ra állítaná
        // mind a hármat, és a számláról eltűnne a szállítási díj.
        if ($request->has('invoice_lines_present')) {
            foreach (array_keys(WebshopInvoiceRequestFactory::EXTRA_LINES) as $lineKey) {
                $checkboxKeys[] = 'invoice_line_' . $lineKey . '_enabled';
            }
        }

        $valueKeys = [
            'site_category_cards_per_row', 'site_checkout_mode', 'site_product_list_default_view',
            'admin_product_primary_image_mode',
            // Utánvét-felár: a pénztár összesítője és a rendelés végösszege is ebből dolgozik
            'site_checkout_payment_cod_fee',
            // Az extra galéria címe a terméklapon (üresen hagyva „Galéria")
            'product_extra_gallery_title',
        ];

        // Saját díjazású szállítási módok (saját futárszolgálat, MPL) díja és ingyenes-
        // szállítási értékhatára. A lista egy helyen van: WebshopCommerceService::
        // MANUALLY_PRICED_SHIPPING_METHODS – az admin nézet is abból teszi ki a mezőket.
        foreach (WebshopCommerceService::MANUALLY_PRICED_SHIPPING_METHODS as $code) {
            $valueKeys[] = 'site_checkout_shipping_' . $code . '_fee';
            $valueKeys[] = 'site_checkout_shipping_' . $code . '_free_above';
        }

        if ($request->has('invoice_lines_present')) {
            foreach (array_keys(WebshopInvoiceRequestFactory::EXTRA_LINES) as $lineKey) {
                $valueKeys[] = 'invoice_line_' . $lineKey . '_name';
            }
        }

        $settings = [];
        foreach ($checkboxKeys as $key) {
            $settings[$key] = $request->has($key) ? 'true' : 'false';
        }
        foreach ($valueKeys as $key) {
            $settings[$key] = $request->input($key);
        }

        // Az áfakulcsot NEM a $valueKeys ágon mentjük: egy ismeretlen érték
        // (elgépelés, kézzel összerakott POST) a számlázónál NÉMÁN 0% áfává
        // válna, mert a SzamlazzhuService is_numeric() vizsgálata a nem
        // numerikus kulcsot 0-nak veszi – egy "27%" 0 forint áfát adna.
        // Csak a felkínált kulcsok közül fogadunk el értéket; ismeretlennél
        // a korábbi beállítás marad érvényben.
        $vatKey = (string) $request->input(WebshopInvoiceRequestFactory::SETTING_VAT_KEY, '');
        if ($request->has('invoice_lines_present')
            && array_key_exists($vatKey, WebshopInvoiceRequestFactory::VAT_KEYS)) {
            $settings[WebshopInvoiceRequestFactory::SETTING_VAT_KEY] = $vatKey;
        }

        // Értesítés új rendelésről (WebshopAdminOrderMail): csak az érvényes e-mail-címek maradnak, vesszővel
        if ($request->has(WebshopAdminOrderMail::SETTING_RECIPIENTS)) {
            $emails = array_filter(
                array_map('trim', preg_split('/[,;\s]+/', (string) $request->input(WebshopAdminOrderMail::SETTING_RECIPIENTS)) ?: []),
                fn ($email) => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
            );
            $settings[WebshopAdminOrderMail::SETTING_RECIPIENTS] = implode(', ', array_unique($emails));
        }

        // Fizetési módonkénti kedvezmény / felár (WebshopTotalsService, 2026-11-27) — csak ha a blokk az űrlapon volt
        if ($request->has('payment_adjustments_present')) {
            $request->validate(
                ['payment_adjustments.*.percent' => 'nullable|numeric|between:-' . WebshopTotalsService::MAX_PAYMENT_PERCENT . ',' . WebshopTotalsService::MAX_PAYMENT_PERCENT],
                ['payment_adjustments.*.percent.between' => 'A fizetési mód kedvezménye vagy felára legfeljebb ' . WebshopTotalsService::MAX_PAYMENT_PERCENT . '% lehet.']
            );

            $adjustments = [];
            foreach ((array) $request->input('payment_adjustments', []) as $code => $row) {
                $percent = is_numeric($row['percent'] ?? null) ? round((float) $row['percent'], 2) : 0.0;
                $code = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $code));
                if ($percent == 0.0 || $code === '') {
                    continue;
                }
                $adjustments[$code] = [
                    'percent' => $percent,
                    'label' => mb_substr(trim(strip_tags((string) ($row['label'] ?? ''))), 0, 80) ?: null,
                    'product_label' => mb_substr(trim(strip_tags((string) ($row['product_label'] ?? ''))), 0, 40) ?: null,
                ];
            }
            $settings[WebshopTotalsService::SETTING_PAYMENT_ADJUSTMENTS] = $adjustments ? json_encode($adjustments, JSON_UNESCAPED_UNICODE) : '';
        }

        // A számlázó program rádiógombja nem érkezik be, ha egyetlen integráció
        // sincs telepítve – ilyenkor a korábbi választást ne írjuk felül null-lal.
        if ($request->filled('invoicing_provider')) {
            $settings['invoicing_provider'] = $request->input('invoicing_provider');
        }

        // A beállítás-séma mezői (Settings\WebshopSettingsSchema, 2026-11-27): csak a beküldött fülekről
        $settings = array_merge($settings, \Weboldalnet\WebshopAiDefault\Settings\WebshopSettingsSchema::valuesFromRequest($request->all()));

        WebshopSettingsService::save($settings);
        return redirect()->route('admin.webshop.settings.index')->with('success', 'Beállítások sikeresen mentve.');
    }
}
