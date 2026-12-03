# weboldalnet/webshop-ai-default

Moduláris webshop package Laravel 11+ alkalmazásokhoz. Teljes körű termék-, kategória-, kosár-, checkout- és rendeléskezelés, beleértve a `weboldalnet/commerce-core` integrációt fizetési, számlázási és szállítási folyamatokhoz.

---

## Telepítés

```bash
composer require weboldalnet/webshop-ai-default
```

### Migráció futtatása

```bash
php artisan migrate
```

### Config publikálása

```bash
php artisan vendor:publish --tag=webshop-config
```

### Assetek publikálása

```bash
php artisan vendor:publish --tag=webshop-assets
```

### A befogadó projekt composer.json-jába felveendő

Friss telepítéskor ezeknek le kell futniuk. Vedd fel őket a projekt
`composer.json`-jában a `scripts.post-install-cmd` tömb végére – így minden új
környezet magától a helyes állapotba kerül:

```json
"post-install-cmd": [
    "@php artisan storage:link",

    "@php artisan vendor:publish --tag=webshop-config",
    "@php artisan vendor:publish --tag=webshop-assets",

    "@php artisan vendor:publish --tag=commerce-core-config",
    "@php artisan vendor:publish --tag=commerce-barion-config",
    "@php artisan vendor:publish --tag=commerce-szamlazzhu-config",
    "@php artisan vendor:publish --tag=commerce-gls-config",
    "@php artisan vendor:publish --tag=commerce-simplepay-config",
    "@php artisan vendor:publish --tag=commerce-foxpost-config",

    "@php artisan vendor:publish --tag=commerce-gls-public"
]
```

A `post-install-cmd` csak `composer install`-kor fut, `composer update`-kor nem –
pontosan ez kell, mert ezek friss telepítési lépések.

**Amit szándékosan NEM publikálunk:**

| Elem | Miért nem |
|---|---|
| `webshop-views` (és a `webshop-all`) | A csomag nézetei `addLocation()`-nel töltődnek be a vendorból, publish nélkül is működnek. Publikálva a projekt `resources/views`-jébe másolódnának, és onnantól **árnyékolnák a csomagot**: minden későbbi csomagfrissítés láthatatlan maradna, amíg valaki `--force`-szal újra nem publikál – az viszont a projekt testreszabásait írná felül. Ha egy projekten testre kell szabni egy nézetet, elég azt az **egy** fájlt bemásolni a projekt `resources/views`-jébe. |
| migrációk (`webshop-database`, `commerce-*-migrations`) | Minden érintett csomag `loadMigrationsFrom()`-mal tölti be őket, elég a `php artisan migrate`. |

**A `--force` veszélyei:**

- `webshop-assets --force` felülírja a projekt `public/packages/webshop/site/css/webshop-site.css` fájlját. Ha a projektben ez frissebb (pl. kézzel fordított SCSS-ből), a force **visszalépés**. Force előtt mindig fordítsd újra a csomag SCSS-ét, és hasonlítsd össze a két fájlt.
- `*-views --force` a projekt testreszabásait törli. Csak tételes összehasonlítás után.

Normál (force nélküli) publish biztonságos: a már létező fájlokat kihagyja.

---

## Rendelés modell – Commerce mezők

A `WebshopOrder` modell az alábbi commerce mezőkkel bővül:

| Mező | Leírás |
|------|--------|
| `payment_method` | Kiválasztott fizetési mód kódja (pl. `cod`, `bank_transfer`) |
| `payment_status` | Fizetési státusz: `unpaid`, `pending`, `paid`, `failed`, `cancelled`, `refunded` |
| `invoice_status` | Számla státusz: `not_required`, `pending`, `invoiced`, `failed`, `voided` |
| `shipping_method` | Kiválasztott szállítási mód kódja (pl. `flat_rate`, `pickup`) |
| `shipping_status` | Szállítási státusz: `not_required`, `pending`, `prepared`, `shipped`, `delivered`, `failed` |
| `commerce_payment_transaction_id` | Kapcsolódó `PaymentTransaction` ID |
| `commerce_invoice_document_id` | Kapcsolódó `InvoiceDocument` ID |
| `commerce_shipment_id` | Kapcsolódó `Shipment` ID |
| `paid_at` | Fizetés időpontja |
| `invoiced_at` | Számlázás időpontja |
| `shipped_at` | Szállítás időpontja |

### Státusz helper metódusok

```php
$order->isPaid();
$order->isPaymentPending();
$order->isPaymentFailed();
$order->isPaymentCancelled();
$order->isPaymentRetryable();
$order->markPaid($transactionId);
$order->markPaymentFailed();
$order->markPaymentCancelled();
$order->isInvoiced();
$order->markInvoiced($documentId);
$order->isShipped();
$order->markShipped($shipmentId);
```

---

## Checkout flow

### Offline fizetés (pl. utánvét, banki átutalás)

1. Vásárló kiválasztja a fizetési és szállítási módot
2. Rendelés létrejön `payment_status = unpaid`
3. `CommerceOrderProcessor` meghívódik → offline provider → nincs redirect
4. Siker oldal megjelenik

### Online fizetés

1. Vásárló kiválasztja az online payment providert
2. Rendelés létrejön `payment_status = pending`
3. `CommerceOrderProcessor` visszaad egy `redirectUrl`-t
4. Felhasználó a fizetési oldalra kerül
5. Visszatérés után `payment-result` oldal mutatja az aktuális státuszt (nem query param alapján, hanem DB-ből)
6. `PaymentSucceeded` event → `HandlePaymentSucceeded` listener → `payment_status = paid`

### Ajánlatkérési mód

- `type = quote`
- Nincs payment/invoice/shipping indítás
- Siker oldal

---

## Payment event listener működés

A service provider automatikusan regisztrálja az event listenereket, ha a commerce-core telepítve van:

| Event | Listener | Hatás |
|-------|----------|-------|
| `PaymentSucceeded` | `HandlePaymentSucceeded` | `payment_status = paid`, `paid_at = now()`, opcionálisan `CreateInvoiceForOrder` job |
| `PaymentFailed` | `HandlePaymentFailed` | `payment_status = failed` |
| `PaymentCancelled` | `HandlePaymentCancelled` | `payment_status = cancelled` |

Minden listener idempotens: ha a rendelés már `paid` státuszban van, nem dolgozza fel újra.

---

## Admin rendelés – commerce blokkok

Az admin szerkesztő oldalon az alábbi blokkok jelennek meg automatikusan, ha van payment/shipping adat:

- **Fizetés blokk**: fizetési mód, státusz, tranzakció ID, manuális "fizetve" gomb
- **Számla blokk**: számla státusz, bizonylat ID, "Számla készítése" gomb
- **Szállítás blokk**: szállítási mód, státusz, szállítmány ID, "Szállítmány létrehozása" gomb

---

## Invoice és Shipping job-ok

```php
// Számlakészítés indítása kézzel:
dispatch(new CreateInvoiceForOrder($order->id));

// Szállítmány indítása:
dispatch(new CreateShipmentForOrder($order->id));
```

A job-ok 3x próbálkoznak, és sikertelenség esetén `failed` státuszra állítják a rendelést.

---

## Hogyan lehet új commerce providert hozzáadni?

Külön package-ként, a `weboldalnet/commerce-core` interface-eket implementálva:

```php
use Weboldalnet\CommerceCore\Contracts\PaymentProviderInterface;

class MyPaymentProvider implements PaymentProviderInterface {
    public function getCode(): string { return 'my_provider'; }
    public function getName(): string { return 'My Payment'; }
    public function isOnline(): bool { return true; }
    // ...
}
```

Regisztráció a `commerce-core.php` config-ban:

```php
'payments' => [
    'providers' => [
        'my_provider' => [
            'driver' => MyPaymentProvider::class,
            'enabled' => true,
        ],
    ],
],
```

A webshop-ai-default automatikusan megtalálja és megjeleníti az engedélyezett providereket a checkout oldalon.

---

## Biztonsági megjegyzések

- **Összeget soha ne kliensből fogadj el** – mindig szerver oldalon számolódik újra a `WebshopCheckoutService`-ben
- **Callback / return alapján ne legyen automatikusan paid** – csak validált `PaymentSucceeded` event alapján
- **Idempotens event kezelés** – duplikált event nem okoz duplikált számlát/emailt
- **Érzékeny adatokat ne tárolj** – a provider payload logolása a commerce-core `ProviderLogger` feladata
- **Invoice/shipping hibák ne rontsák el a sikeres fizetést** – `payment_status = paid` marad, `invoice_status = failed` külön kezelt
- **Számlázás és szállítás queue-ban fusson** – a job-ok `ShouldQueue`-t implementálnak

---

## Commerce-core kapcsolódás

```php
// Elérhető fizetési módok lekérése:
WebshopCommerceService::getAvailablePaymentMethods();

// Elérhető szállítási módok lekérése:
WebshopCommerceService::getAvailableShippingMethods();

// Online-e egy fizetési mód:
WebshopCommerceService::isOnlinePaymentMethod('simplepay');

// Fizetés indítása:
WebshopCommerceService::processOrderPayment($order);
```

Ha a commerce-core nincs telepítve, az összes hívás gracefully degradál fallback adatokkal.

---

## Szabadszavas fejléc-kereső

Bekapcsolás: **Webshop beállítások → „Kereső a fejlécben"** (`site_header_search_enabled`).

- a mező a fejléc `global-btn-items` részletébe kerül, a kosár és összehasonlítás gombok mellé
- a találatok AJAX-szal, gépelés közben jönnek: `GET /webshop/kereses` →
  `site.webshop.products.search`
- legalább **3 karakter** kell a kereséshez, a végpont legfeljebb **5 találatot** ad vissza
- kikapcsolt kereső esetén a végpont 404-et ad, nem csak a mező tűnik el
- a keresőkifejezésben a `%` és `_` escape-elve megy a `LIKE`-ba, így egyetlen `%`
  nem listázza ki a teljes termékkészletet

### Assetek

A kereső stílusa és viselkedése a CSOMAG assetjeiben van, nem a blade-ben:

| fájl | mi van benne | hogyan kerül az oldalra |
| --- | --- | --- |
| `public/packages/webshop/site/css/webshop-site.scss` (+ `.css`) | a `.ws-search-*` szabályok | a site layout tölti be, `@isset($ws)` feltétellel – ugyanazzal, amivel a fejléc gombsora is renderelődik |
| `public/packages/webshop/site/js/webshop-search.js` | a gépelés-, lenyíló- és bezárás-kezelés | a `header-search.blade.php` `<script src>`-cel, tehát csak bekapcsolt keresőnél töltődik le |

Ezért **kell asset publish**. A projekt `post-install-cmd`-je a gyűjtő taget hívja:

```
@php artisan vendor:publish --tag=webshop-assets
```

> **Frissítéskor figyelj:** a `vendor:publish` `--force` nélkül a MÁR LÉTEZŐ
> fájlokat kihagyja. Az új `webshop-search.js` így magától kikerül, a MÓDOSÍTOTT
> `webshop-site.css` viszont NEM – a kereső ilyenkor stílus nélkül jelenne meg.
> Csomagfrissítés után tehát:
>
> ```bash
> php artisan vendor:publish --tag=webshop-assets-css --force
> ```
>
> Ha a projektben SCSS-figyelő fordítja a `webshop-site.css`-t, a `--force` publish
> felülírja a helyi fordítást – ilyenkor a `.scss`-t publikáld, és fordíttasd újra.

> **Miért külön JS fájl, és nem a `webshop-site.js` része?**
> A `webshop-site.js` nem minden webshop-oldalon töltődik be – oldalanként, kézzel
> van behúzva. A `/webshop/checkout/success/{id}` és a `/webshop/payment/{id}/result`
> oldalon például a fejléc (és benne a kereső) renderelődik, de a `webshop-site.js`
> nincs betöltve; ott a kereső némán halott lenne. Fordítva, ha a `webshop-site.js`-t
> húznánk be a fejlécbe, a többi aloldalon kétszer töltődne be és duplán kötné az
> eseménykezelőit.

---

## Kuponok

A kuponkezelést a külön `weboldalnet/commerce-coupons` csomag adja; ez a csomag a
webshop oldali bekötést hozza.

Bekapcsolás: **Webshop beállítások → „Kuponok engedélyezve"** (`coupons_enabled`).
Ez adja az admin oldalsáv „Kuponok" menüpontját és a pénztári beváltó dobozt is.
A menüpont mellett a `Route::has('admin.webshop.coupons.index')` feltétel is teljesül
kell – enélkül (ha a kupon csomag nincs telepítve) a menüpont nem jelenik meg.

### Mit ad hozzá ez a csomag

| elem | szerep |
| --- | --- |
| `WebshopCouponService` | híd a kupon modulhoz; a kosársorokat állítja elő, és a session-t kezeli |
| `POST /webshop/kupon/aktivalas` | a pénztári aktiválás AJAX végpontja |
| `checkout/partials/coupon.blade.php` | a beváltó doboz és a sikeres aktiválás modalja |
| migráció | `webshop_orders`: `coupon_id`, `coupon_code`, `discount_amount`, `coupon_data` |

### Fontos viselkedés

- **A session csak a kuponKÓDOT tárolja, az összeget soha.** Minden megjelenítéskor és
  a rendelés leadásakor újraszámolunk – így egy közben lejárt vagy átszerkesztett kupon
  nem tud elavult összeggel érvényesülni.
- A pénztárra lépéskor (`checkout index`) az aktív kupon **törlődik**: a beváltás egy
  pénztári művelet, nem hordozódik át oldalak között.
- A `store()` a rendelés létrehozása **előtt** újraértékeli a kupont. Ha időközben
  érvénytelenné vált, a rendelés NEM jön létre, a vásárló hibaüzenetet kap.
- A kedvezmény a **tételek összegére** vonatkozik: a szállítási díj és az utánvét
  költsége nem csökken vele.
- A rendelésre a kupon teljes pillanatképe mentődik (`coupon_data`), mert a kupon
  később átszerkeszthető vagy törölhető – a leadott rendeléshez viszont annak kell
  tartoznia, ami a leadás pillanatában érvényes volt.

### Megjelenítés

A kuponkedvezmény külön soron szerepel a pénztári összesítőben, a rendelés
adatlapján, az admin rendeléslapon, a visszaigazoló e-mailben és a számlán is.

---

## A fizetendő bontása és a számla tételei

A pénztár képlete:

```
total_price = tételek + szállítási díj + utánvét-felár − kuponkedvezmény
```

Ezt a bontást **egyetlen helyen** számoljuk: `WebshopOrder::priceBreakdown()`.
Ebből dolgozik a rendelés adatlapja, az admin rendeléslap, a visszaigazoló e-mail
ÉS a számla is – korábban ugyanez a képlet három blade-ben volt lemásolva, és az
egyikben a kuponkedvezmény némán eltűnt.

Az utánvét-felár a `cod_fee` oszlopban tárolódik. A nullable szándékos: a `null`
azt jelenti, hogy a rendelés még az oszlop bevezetése előtt született – ott a
felárat a végösszegből maradékként vezetjük le, hogy a régi rendelések bontása is
kiadja a végösszeget.

### Számlatételek

A számlára a terméksorok mellé három extra tétel kerül, ebben a sorrendben:

| tétel | forrás | előjel |
| --- | --- | --- |
| Kuponkedvezmény *(kód)* | `discount_amount` | − |
| Szállítási díj *(futárszolgálat)* | `shipping_cost` | + |
| Utánvét díja | `cod_fee` | + |

A 0 értékű tételek kimaradnak (ingyenes szállítás, nincs utánvét). Ha minden
tétel be van kapcsolva, **a számla tételeinek összege pontosan a rendelés
végösszege**.

### Ha kézzel viszik fel valamelyik tételt

**Webshop beállítások → Számla tételei** alatt tételenként külön kikapcsolható,
és a tétel neve is átírható:

| beállítás | jelentés |
| --- | --- |
| `invoice_line_<tétel>_enabled` | rákerüljön-e a számlára (alap: **igen**) |
| `invoice_line_<tétel>_name` | a tétel neve a számlán, pontosan így (üresen: alapértelmezett) |

A `<tétel>` a `WebshopInvoiceRequestFactory::EXTRA_LINES` kulcsa: `coupon`,
`shipping`, `cod`. Új extra tétel felvétele: egy sor abban a konstansban – az
admin felület és a mentés is a konstansból épül.

Ha a névmezőt üresen hagyod, az alapértelmezett névhez hozzáfűzzük a
futárszolgálat nevét, illetve a kuponkódot (pl. „Szállítási díj (GLS
futárszolgálat)”). Ha saját nevet adsz meg, azt PONTOSAN úgy használjuk –
különben egy FoxPost rendelésnél a beírt „Szállítási díj (GLS)” mellé még egy
zárójel kerülne.

Kikapcsolt tételnél a számla végösszege szándékosan NEM adja ki a rendelés
végösszegét (a beállítófelület erre figyelmeztet is), és a helyi
bizonylat-nyilvántartásba (`gross_total`) is a ténylegesen elküldött tételek
összege kerül, nem a rendelés végösszege.

### Áfakulcs

`invoice_vat_key` – a számla **minden** tételére ez az áfakulcs kerül, a
termékekre is. Választható: `27`, `18`, `5`, `0`, `AAM`, `TAM`
(`WebshopInvoiceRequestFactory::VAT_KEYS`); alapértelmezés `27`.

Miért egy közös kulcs és nem terméksoronkénti: **a webshop adatmodelljében
nincs áfa fogalom** – sem a `webshop_products`, sem a `webshop_order_items`
táblában nincs áfakulcs oszlop, tehát nincs miből soronként származtatni. Egy
alanyi adómentes bolt így az EGÉSZ számlát AAM-re állítja, és nem keveredik
27%-os terméksor egy AAM-es szállítási sorral.

A mentés és a beolvasás is a `VAT_KEYS` listához köt: egy ismeretlen kulcs
(elgépelés, kézzel összerakott POST, régi adat) nem kerülhet ki a számlára.
Ennek konkrét oka, hogy a `SzamlazzhuService` `is_numeric()` vizsgálata a nem
numerikus kulcsot NÉMÁN 0% áfának veszi – egy elgépelt `27%` így pontosan
0 forint áfát eredményezne.

> **Ha terméksoronkénti áfakulcs kell** (pl. vegyes 5%-os és 27%-os készlet), az
> egy külön fejlesztés: áfakulcs mező a terméken, pillanatkép a rendelési
> tételre a pénztárban (ahogy a `weight` is megy), és a `vat_key` onnan olvasva.

---

## Egyedi kategória menüsor

Két kapcsoló együtt aktiválja (**Webshop beállítások → Kategória beállítások**):

| beállítás | szerep |
| --- | --- |
| `category_parent_enabled` | többszintes kategóriarendszer (ez a feltétele) |
| `category_custom_menu_enabled` | **Egyedi kategória menüsor** – csak az előbbivel együtt jelenik meg |

Bekapcsolva a `sticky-categories.blade.php` a régi, vízszintesen görgethető sáv helyett
a `category-menu.blade.php`-t rendereli. A váltás ott, egy ponton dől el – a 8 include-helyet
nem kell hozzáérni, és a többszintes rendszer kikapcsolásakor a navigáció magától
visszaáll a régi sávra.

### Melyik kategória kerül a menübe

**Webshop extra beállítások → Kategória menüsor** (a kártya csak bekapcsolt funkciónál
jelenik meg, az útvonal is 404-et ad enélkül). A szerkesztő a teljes fát kirajzolja,
kategóriánként egy AJAX kapcsolóval.

A kapcsoló a **meglévő** `webshop_categories.show_in_sticky_header` oszlopot írja –
ugyanazt, amit a kategória szerkesztő űrlapján a „Megjelenik a sticky fejlécben” mező.
Egy fogalom, két felület; **nem kellett új oszlop**.

Az `is_active = false` kategória szürkén, letiltott kapcsolóval jelenik meg: a site-on
sem érhető el, a menübe tenni sem lenne értelme.

### Megjelenés

| nézet | mit ad |
| --- | --- |
| `lg` felett | vízszintes sáv a legfelső kategóriákkal; fölé húzva teljes szélességű panel nyílik le a mélyebb szintekkel |
| `lg` alatt | csak két kompakt gomb – **Szűrés** (ahol van szűrő) és **Kategóriák**; utóbbi bal oldalt kicsúszó fiókot nyit collapse-os kategórialistával |

A mobil nézet szándékosan NEM a kategóriák görgetősávja: egy 15×15×30-as kategóriafánál
az használhatatlan lenne.

### Assetek

| mi | hova |
| --- | --- |
| stílus | `webshop-site.scss` (+ fordított `.css`) – a layout ugyanazzal az `@isset($ws)` feltétellel tölti be, amivel a menü renderelődik |
| viselkedés | **`webshop-category-menu.js`** – külön fájl, mert a `webshop-site.js` nem minden webshop-oldalon töltődik be |

> **Buktató:** a lenyíló panelen SEMMILYEN Bootstrap display utility (`d-none`,
> `d-lg-block`) nem lehet. Azok `!important`-tal jönnek, felülírják a `.show`
> kapcsolót, és MINDEN panel egyszerre látszik, egymásra rajzolva. Az „csak asztali”
> viselkedést media query adja.

### A view composer szűrése

A `stickyCategories` composer korábban csak a GYÖKÉR szintre alkalmazta az `active()` és
`stickyHeader()` szűrést, az eager-loadolt gyerekek szűretlenül jöttek – vagyis egy
inaktív vagy a menüből kikapcsolt alkategória is megjelent a lenyílóban. Javítva:
a gyerek szintek ugyanazt a szűrést és rendezést kapják.
## Bővítési pontok (ügyfélre szabott logika a csomag módosítása nélkül)

2026-11 óta az ügyfélre szabott webshop-működés a **projektben** készül; a csomaghoz nem kell nyúlni. Az egyetlen
állandó projektfájl a `app/Providers/WebshopServiceProvider.php` — létrehozása és bejegyzése:

```bash
php artisan webshop:install-extensions
```

### Termékmezők (admin: Webshop › Termékek › Termékmezők gomb)
A vásárló a kosárba tételkor tölti ki: szöveg (pl. „Felirat a tortára”, max. 30 karakter), választó opciónkénti
felárral (pl. „Új ballon” +2 800 Ft / „Csere ballon”), jelölő felárral. Kód nem kell hozzá. A kosársor kulcsa a
termék + a kitöltött értékek; az értékek a rendeléstételen (`options`), a levélben és a számla tételmegjegyzésében is
megjelennek. Árnyékolt termékoldalon: `@include('site.webshop.products.partials.line-fields', ['product' => $product])`.

### Szabályok (`Weboldalnet\WebshopAiDefault\Extensions\WebshopRule`)
Egy szabály egy kis osztály a projektben (pl. `app/Webshop/Rules`), csak a szükséges horgokkal:

| Horog | Mire jó | Példa |
|---|---|---|
| `validateCartLine()` | kosárba tétel elutasítása üzenettel | „egyszerre legfeljebb 5 db” |
| `adjustments()` | módosító sor az összesítőben (díj +, kedvezmény −) | betétdíj új ballonnál |
| `filterShippingMethods()` | szállítási mód elvétele a kosár alapján | „ballonos víz csak saját kiszállítással” |
| `validateCheckout()` | pénztár-ellenőrzés, hiba mezőnként | „legalább 3 ballon rendelésenként” |
| `orderExtraData()` | saját adat a rendelésre (`extra_data`, `{label, value, data}`) | átvétel helye és ideje |
| `onOrderCreating()` | foglalás a rendelés tranzakciójában; `WebshopCheckoutException` visszagörget | napi kapacitás zárolással |

```php
// app/Webshop/Rules/MinimumBalloonsRule.php
class MinimumBalloonsRule extends \Weboldalnet\WebshopAiDefault\Extensions\WebshopRule
{
    public function validateCheckout(array $data, array $cart): array
    {
        $count = collect($cart)->where('category_id', 12)->sum('quantity');

        return $count > 0 && $count < 3 ? ['cart' => 'Ballonos vízből legalább 3 db rendelhető.'] : [];
    }
}

// app/Providers/WebshopServiceProvider.php › boot()
\Weboldalnet\WebshopAiDefault\Extensions\WebshopRules::register(\App\Webshop\Rules\MinimumBalloonsRule::class);
```

A `config/webshop.php` › `rules` listája ugyanígy működik.

### Összesítő (`WebshopTotalsService`)
Tételek + szállítás + módosító sorok = végösszeg, egy helyen; a pénztár (AJAX: `POST /webshop/checkout/summary`) és a
rendelés mentése is ezt hívja. Közvetlen módosító: `WebshopTotalsService::registerAdjuster(fn (array $ctx) => [...])`.
A fizetési módonkénti kedvezmény / felár (pl. kártyás −5%) az adminban állítható (Pénztár › Fizetési módok).

### Saját szállítási mód
A commerce-core `ShippingManager`-be (`register($code, $provider)`). A díjszámítás (`calculate()`) 2026-11 óta a
kosár tételeit (`$data->items`), a súlyt és a szállítási címet (`$data->shippingData`) is megkapja — így körzetes,
darabszám szerinti vagy termékenkénti díj is számolható.

### Események
`WebshopOrderCreated` (a rendelés tranzakciója után), `WebshopOrderStatusChanged` (bármely státuszváltás),
`WebshopCartUpdated` (a kosár változása) — `Weboldalnet\WebshopAiDefault\Events`.

### Értesítés az adminnak
Beállítások › Pénztár › „Értesítés új rendelésről” (vesszővel több cím): ugyanakkor megy, mint a vásárló
visszaigazolása, és a rendelés-extrákat, a termékmezőket és az érkezési forrást is tartalmazza.

### Statisztika (admin: Webshop › Statisztika)
Két fül: **Rendelések** (összesítő csempék az előző időszakhoz mérve, havi és napi grafikonok, megoszlások szállítási
és fizetési mód, ország, megye, település, cég / magánszemély, regisztrált / vendég, új / visszatérő, státusz, típus,
nyelv és érkezési forrás szerint, toplisták) és **Látogatások** (a core látogatásnaplójából: látogatók,
oldalletöltések, napok, órák, oldaltípus, forrás, eszköz, robotok, forrásonkénti konverzió). A Webshop jog nyitja.
IP-címet nem használ. Egy mutató egy osztály (`Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic`):

```php
// app/Webshop/Statistics/PickupByShopStatistic.php
class PickupByShopStatistic extends \Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic
{
    public function key(): string { return 'pickup-by-shop'; }
    public function title(): string { return 'Átvétel üzletenként'; }

    public function data(\Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext $context): array
    {
        $counts = $context->ordersQuery()->get()->countBy(fn ($order) => $order->extra_data['pickup']['value'] ?? 'Nincs');

        return ['labels' => $counts->keys()->all(), 'values' => $counts->values()->all()];
    }
}

// app/Providers/WebshopServiceProvider.php › boot()
\Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistics::register(\App\Webshop\Statistics\PickupByShopStatistic::class);
```

Megjelenítés: `chart()` = tiles / line / pie / bar / column, `format()` = count / money / percent / decimal, `tab()` =
orders / visits; azonos `key()` felülír egy beépített mutatót, a `WebshopStatistics::remove($key)` kivesz egyet.
A `config/webshop.php` › `statistics` listája ugyanígy működik.

### Pénztár szakaszokból (`Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection`)
A pénztár szakaszlistából épül fel (`WebshopCheckoutSections`): kulcs, nézet, hely (`top` a form előtt, `left` /
`right` a két oszlop, `main` alul saját szélességgel), sorrend, láthatóság és **saját validációs szabályok**. Az alap
lista a megszokott pénztárt adja ki: `notice_top`, `cart_items` | `personal_data`, `shipping`, `shipping_address` |
`billing`, `payment` | `qa`, `coupon`, `note`, `notice_bottom`, `summary`.

Előbb a szállítási mód, utána a cím (1.3.0): nincs előre kijelölt mód (kivéve, ha csak egy van), a választás kötelező, a
szállítási cím csak a vásárló címére szállító módnál jelenik meg. Előre kijelölt első mód:
`config/webshop.php` › `checkout_preselect_shipping`.

```php
// app/Providers/WebshopServiceProvider.php › boot()
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSections;

WebshopCheckoutSections::remove('shipping');                          // nincs szállítási mód
WebshopCheckoutSections::remove('shipping_address');                  // és szállítási cím
WebshopCheckoutSections::register(\App\Webshop\Checkout\PickupPlaceSection::class); // új (azonos kulcs: csere)
WebshopCheckoutSections::move('payment', 40, 'left');                 // áthelyezés
WebshopCheckoutSections::showSteps();                                 // számozott lépésjelző (config: checkout_steps)
```

Egy szakasz: `key()`, `view()`, `region()`, `sort()`, `width()`, `visible()`, `viewData()`, `prepare()` (a kérés
előkészítése validáció előtt, pl. `shipping_method = pickup`), `rules()` + `messages()`, `stepTitle()`. A nézet a
pénztár összes változóját látja, plusz `$checkoutSection` és `$checkoutStep` (sorszám). Csak a látható szakaszok
szabályai érvényesek, így egy kivett szakasz mezői nem kötelezők.

### Termékoldal szakaszokból (`Weboldalnet\WebshopAiDefault\Catalog\WebshopProductPage`)
A termékoldal szakaszai (`products/sections/*`): top `heading` | main `gallery`, `details`, `buy` | after_main
`sticky_buy` | wide `extra_gallery` | bottom `tabs`, `related`, `similar`. Beszúrási pontok: `heading.after`,
`buy.after_price`, `buy.before_actions`, `buy.after_actions`.

```php
WebshopProductPage::section('allergens', 'webshop.product.allergens', 'bottom', 15); // új szakasz a fülek után
WebshopProductPage::replace('details', 'webshop.product.details');                   // egy szakasz saját nézete
WebshopProductPage::remove('similar');
WebshopProductPage::slot('buy.after_price', 'webshop.product.delivery-info');        // beszúrás a vásárlás dobozba
```

**Fülek** (a `tabs` szakasz): beépített `desc` (10), `legal-info` (20), `reviews` (30), `docs` (40); a kulcs a fül
HTML-azonosítója is (`#kulcs`). A fül nézete a termékoldal összes változóját látja.

```php
WebshopProductPage::tab('faq', 'Gyakori kérdések', 'webshop.product.faq-tab', 25,  // új fül a Termékinformációk után
    fn ($product) => $product->category_id === 5,                                   // láthatóság (elhagyható)
    fn ($product) => $product->faqs()->count());                                    // szám a felirat mellett (elhagyható)
WebshopProductPage::replaceTab('legal-info', 'webshop.product.legal-info');        // saját tartalom, a felirat marad
WebshopProductPage::removeTab('docs');
```

Árnyékolt termékoldalon a fülsor ugyanebből a listából rajzolható, így a modulok fülei ott is megjelennek:
`@foreach(WebshopProductPage::tabs($product) as $tab)` → `$tab['key']`, `$tab['label']`, `$tab['badge']`,
`@include($tab['view'])`.

### Jelvények (`Catalog\WebshopBadges`)
`WebshopBadges::register(fn ($product, $context) => [['label' => '…', 'short' => '…', 'icon' => 'fa-…', 'tone' => 'light']])`
— a termékkártyán (`card`, rövid felirat) és a termékoldalon (`page`). Beépített, kapcsolható: „Népszerű”.

### Szűrők és rendezések a kategóriaoldalon (`Catalog\WebshopCatalog`)
Saját szűrő: a `Catalog\WebshopCatalogFilter` leszármazottja (nézet a szűrő-oszlopba + `apply($query, $filters)`), és
`WebshopCatalog::filter(...)`. Egyszerű nevű mezői (pl. `price_min`) a megosztható URL-be is bekerülnek
(`;price_min-1000`). Saját rendezés: `WebshopCatalog::sort('key', 'Felirat', fn ($query) => …)`. Beépített,
kapcsolható: ár-szűrő (`site_filter_price_enabled`), népszerűség szerinti rendezés (`site_sort_popular_enabled`).

### Beállítás-séma (`Settings\WebshopSettingsSchema`)
Egy új beállításhoz egy bejegyzés: `WebshopSettingsSchema::add('categories', 'kulcs', 'Felirat', 'toggle', false, 'Súgó')`
— a Beállítások megadott fülén a „További beállítások” kártyán jelenik meg, a mentés és az alapérték is innen jön.

## Kapcsolható bolt-funkciók (2026-11-27, alapból mind kikapcsolva)
A Beállítások füleinek „További beállítások” kártyáján. Kikapcsolva a bolt a régi módon működik.

| Kapcsoló | Fül | Mit csinál |
|---|---|---|
| `product_sale_end_enabled` — Akció lejárata | Termékek | A termék szerkesztőjében az akció utolsó napja; a `webshop:expire-sales` (ütemezve 00:05, `WEBSHOP_EXPIRE_SALES_SCHEDULE`) utána törli az akciós árat. Migráció: `2026_11_27_WEBSHOP_add_sale_ends_at_to_products`. |
| `category_parent_lists_products` — Szülő kategória terméklistája | Kategóriák | Az alkategóriás kategória is terméklista: a saját és az aktív leszármazottak termékei, a leszármazottak szűrőivel; fölötte az alkategóriák gyorsválasztója (`Catalog\WebshopCategoryListing`). |
| `site_shop_showcase` — Bemutató mód | Webshop oldal | Nincs kosár, pénztár, fiók, összehasonlítás és kupon (gombok elrejtve, útvonalak 404 — `Http\Middleware\ShowcaseGate`, `Support\WebshopShopMode`). A fizetés eredménye és az elállás a korábbi rendelésekhez elérhető marad. |
| `site_product_prices_sale_only` — Csak az akciós ár látszik | Webshop oldal | Kikapcsolt „Árak megjelenítése” mellett az akciós termékek ára mégis látszik (`Support\WebshopPriceVisibility`). |
| `site_sales_page_enabled` — Akciós termékek oldala | Webshop oldal | `/webshop/akciok` (angolul `/en/webshop/sales`): minden hirdethető akciós termék, szűrőkkel, rendezéssel, szép URL-lel. A menübe a menüszerkesztőben vehető fel. |
| `site_search_page_enabled` — Keresési találati oldal | Webshop oldal | A fejléc-keresőben Enterre teljes találati oldal (`/webshop/kereses?q=…`); a lenyíló öt találat fölött ide linkel. |
| `site_cart_page_enabled` — Külön kosároldal | Webshop oldal | `/webshop/kosar`: tételek, mennyiség, törlés, tovább a pénztárba; a mini kosár és a „kosárba tettük” ablak ide visz. |

Mindig érvényes: a termékoldal „Hasonló termékek” sora négynél kevesebb saját kategóriás terméknél a szülő kategória,
majd a gyökérkategória ágából egészül ki.

Kategória nélküli terméklistán (akciós oldal) csak a `visibleWithoutCategory()`-t igaznak mondó saját szűrők jelennek
meg (beépítetten az ár-szűrő): `WebshopCatalog::listingFilters()`.
