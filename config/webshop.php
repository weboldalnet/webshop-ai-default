<?php

return [
    /*
     | A pénztár kérdőívéhez használt PROJEKT-modell. A csomag nem drótozza be
     | az App\ névteret; ha az osztály nincs meg, a kérdőív-funkció kikapcsolva marad.
     */
    'contact_qa_model' => \App\Models\ContactQa::class,

    'primary_image' => [
        'width' => 600,
        'height' => 450,
    ],
    'thumbnail' => [
        'width' => 120,
        'height' => null,
    ],
    'category_list_image_crop_sizes' => [
        1 => ['width' => 400, 'height' => 300],
        2 => ['width' => 620, 'height' => 300],
        3 => ['width' => 960, 'height' => 300],
        4 => ['width' => 1280, 'height' => 300],
    ],

    /*
     | Félbehagyott online fizetésű rendelések: ennyi óra után lemondja őket a webshop:cancel-unpaid-orders (a készlet
     | visszakerül, a vásárló levelet kap). 0 = kikapcsolva.
     */
    'unpaid_order_cancel_hours' => (int) env('WEBSHOP_UNPAID_ORDER_CANCEL_HOURS', 24),

    // ennél régebbi rendelésről nem megy levél (pl. az első futáskor egy régóta működő boltban) — csendben lemondja
    'unpaid_order_mail_max_age_hours' => (int) env('WEBSHOP_UNPAID_ORDER_MAIL_MAX_AGE', 72),

    /*
     | Próbához: a webshop nyelvei a core nyelvkészlete (Lang::siteLocales) helyett, pl. ['hu', 'en']. Élesben üresen
     | hagyandó — a nyelvet és az URL-előtagot a core adja; felülírva csak a webshop útvonalai és fordításai többnyelvűek.
     */
    'locales' => null,

    /*
     | Többnyelvű site: a webshop címeinek útszavai nyelvenként (/webshop/kategoria/… → /en/webshop/category/…).
     | Az alapnyelv (Lang::DEFAULT_LANG) címei előtag nélkül élnek, a többi nyelvé /{nyelv}/ előtaggal. Hiányzó nyelvnél
     | vagy kulcsnál az angol, végül a magyar szó. A fordítatlan technikai végpontok (cart, compare, checkout, payment,
     | reviews) minden nyelven ugyanazok.
     */
    'url_words' => [
        'hu' => [
            'webshop' => 'webshop',
            'category' => 'kategoria',
            'product' => 'termek',
            'search' => 'kereses',
            'coupon_activate' => 'kupon/aktivalas',
            'withdrawal' => 'elallas',
            'withdrawal_lookup' => 'elallas/kereses',
            // a vásárlói fiók (commerce-users) előtagja után: /fiok/rendeleseim
            'account_orders' => 'rendeleseim',
            'account_reorder' => 'ujrarendeles',
            // kapcsolható oldalak (2026-11-27): akciós termékek (HB 7), kosár (DJ 8)
            'sales' => 'akciok',
            'cart' => 'kosar',
        ],
        'en' => [
            'webshop' => 'webshop',
            'category' => 'category',
            'product' => 'product',
            'search' => 'search',
            'coupon_activate' => 'coupon/activate',
            'withdrawal' => 'withdrawal',
            'withdrawal_lookup' => 'withdrawal/lookup',
            'account_orders' => 'orders',
            'account_reorder' => 'reorder',
            'sales' => 'sales',
            'cart' => 'cart',
        ],
    ],

    /*
     | Ütemezett feladatok (a Laravel ütemezője futtatja; a szerveren a szokásos `schedule:run` cron kell). Érték:
     | metódusnév (daily, hourly …) vagy cron-kifejezés; üresen / false-szal kikapcsolva.
     */
    'schedule' => [
        // Google / Facebook merchant feed újragenerálása (csak bekapcsolt merchant feed beállításnál fut)
        'merchant_feeds' => env('WEBSHOP_MERCHANT_FEED_SCHEDULE', '15 3 * * *'),
        // félbehagyott online fizetésű rendelések lemondása
        'cancel_unpaid_orders' => env('WEBSHOP_UNPAID_ORDER_SCHEDULE', 'hourly'),
        // lejárt akciók megszüntetése (csak bekapcsolt „Akció lejárata” beállításnál fut)
        'expire_sales' => env('WEBSHOP_EXPIRE_SALES_SCHEDULE', '5 0 * * *'),
    ],

    /*
     | Webshop-szabályok (2026-11-27): az ügyfél egyedi kosár- és pénztárlogikája a projektben, a csomag módosítása
     | nélkül — a Weboldalnet\WebshopAiDefault\Extensions\WebshopRule osztály leszármazottai, a bejegyzés sorrendjében.
     | A projekt `app/Providers/WebshopServiceProvider.php`-jában is bejegyezhetők (`php artisan webshop:install-extensions`).
     | Pl. [\App\Webshop\Rules\MinimumBalloonsRule::class, \App\Webshop\Rules\BalloonOwnDeliveryRule::class].
     */
    'rules' => [],

    /*
     | Saját statisztikai mutatók (Webshop › Statisztika, 2026-11-27): a Weboldalnet\WebshopAiDefault\Statistics\
     | WebshopStatistic leszármazottai. Ugyanez a WebshopServiceProvider-ből: WebshopStatistics::register(…).
     | Pl. [\App\Webshop\Statistics\PickupByShopStatistic::class].
     */
    'statistics' => [],

    /*
     | A pénztár saját szakaszai (2026-11-27): a Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection leszármazottai.
     | Azonos kulcs lecseréli a beépítettet. Kivétel, áthelyezés: WebshopCheckoutSections::remove() / ::move() a
     | WebshopServiceProvider-ből. A `checkout_steps` számozott lépésjelzőt kapcsol a pénztár tetejére.
     */
    'checkout_sections' => [],
    'checkout_steps' => false,

    /*
     | A pénztárban nincs előre kijelölt szállítási mód: a vásárló választ, és csak utána, csak házhoz szállításnál kérünk
     | címet (2026-12-03). true = az első mód előre kijelölve (az 1.2-es viselkedés).
     */
    'checkout_preselect_shipping' => false,
];
