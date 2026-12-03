## [1.3.0] - 2026-12-03
**Pénztár: előbb a szállítási mód, utána a cím** (Dr. Juice, 2026-12-02). Ehhez migráció és újrapublikálás nem kell,
de a pénztár alapviselkedése megváltozik:

- Nincs előre kijelölt szállítási mód, a vásárló választ (hibás beküldés után a választása megmarad). Egyetlen
  választható módnál az ki van jelölve.
- A szállítási mód kötelező: „Válaszd ki a szállítási módot.” / „Please choose a shipping method.”
  (`webshop::checkout.shipping.required`).
- A szállítási cím csak a vásárló címére szállító módnál látszik és kötelező; mód nélkül, személyes átvételnél és
  csomagpontnál nem. Ahol nincs választható mód (ajánlatkérés, kivett `shipping` szakasz), a cím továbbra is kötelező.
- A cím doboza a bal oszlopban, a szállítási mód alatt áll (ajánlatkérésnél marad a jobb oszlop tetején).
- Az összesítő szállítási díja választott mód nélkül „—” (eddig „Ingyenes”).
- Új: `WebshopCheckoutSections::isVisible($kulcs, $context)`.

Frissítési útmutató:
- A régi előre kijelölés visszakapcsolható: `config/webshop.php` › `'checkout_preselect_shipping' => true`; a cím régi
  helye: `WebshopCheckoutSections::move('shipping_address', 10, 'right')`.
- Saját pénztár-nézetnél a beküldött űrlapban legyen `shipping_method` (pl. rejtett mezőben), ha van választható mód.
  Árnyékolt `checkout/partials/scripts` vagy `shipping` nézetbe a változás átvezetendő.
- **Kivehető projekt-kerülők (Dr. Juice)**: `app/Webshop/Checkout/ChosenShippingMethodSection.php` és
  `ShippingAddressWhenNeededSection.php`; a `WebshopServiceProvider` két `use` sora, két `register()` hívása és a
  `move('shipping_address', 30, 'left')`; a `public/js/drjuice.js` „Pénztár: előbb a szállítási mód” blokkja; a
  `dj.cart.shipping_required` fordítás. Frissítés után bent hagyva sem okoznak hibát.
- Tesztek: a demó-projekt `tests/Feature/Webshop` mappájában `CheckoutShippingFirstTest`.

**Kártyacímek és adatkezelési linkek** (Dr. Juice AI-audit, 2026-12-02). Migráció nem kell, de **a publikált site CSS-t
frissíteni kell**: `php artisan vendor:publish --tag=webshop-assets --force` (változott a `webshop-site.css`).

- **Termékkártya címe**: a `.ws-product-card-title` (50 px) és a `.ws-product-card-sec-title` (20 px) fix magassága
  megszűnt, a magasságot a sorkorlát (`-webkit-line-clamp`) adja. Több engedélyezett sornál vagy nagyobb sormagasságnál
  sem vágódik a szöveg. A cím legalább két sornyi helyet foglal (`min-height: 2lh`), így a kártyák egy vonalban maradnak;
  ahol ez nem kell, `min-height: 0`.
- **Regisztráció (commerce-users)**: az adatvédelmi tájékoztató linkje a webshop beállítása híján a core Beállítások ›
  Dokumentumok közé feltöltött tájékoztatóra mutat (`WebshopUserService::documentUrl()` →
  `WebshopLegalInfoService::privacyUrl()` / `termsUrl()`). A link nyelvi változata is érvényesül.
- **Pénztár**: az összesítő adatkezelési linkje ugyanígy visszaesik a core Dokumentumokra (eddig csak a webshop saját
  beállítását nézte). Ahol csak a Dokumentumok közt van tájékoztató, ott frissítés után megjelenik a pénztárban az
  „adatkezelésről … olvashatsz” sor. Árnyékolt `checkout/partials/summary` nézetbe a `$privLink` sora átvezetendő.
- **Véleményablak**: rövid adatkezelési tájékoztatás a mezők alatt, feltöltött tájékoztatónál linkkel
  (`webshop::product.review_form.privacy`, `privacy_notice`, `privacy_notice_link`).
- **Kivehető projekt-kerülők (Dr. Juice)**: a `products/show` nézet `djReviewPrivacy` sablonja és szkriptje (bent hagyva
  **két** tájékoztató sor látszik); a `WebshopServiceProvider` `registerAccountDocumentLinks()` függvénye és hívása; a
  `_theme-dj-home.scss` két `height: auto` szabálya.
- Tesztek: a demó-projekt `tests/Feature/Webshop` mappájában `DocumentLinksTest`.

## [1.2.2] - 2026-11-30
Javítások a Dr. Juice tesztelése alapján (H3, H5, H6, H12, galéria-sorrend); visszafelé kompatibilis, migrációt nem
igényel. Frissítés után **a publikált site JS-t frissíteni kell**: `php artisan vendor:publish --tag=webshop-assets --force`
(változott a `webshop-site.js`).

- **Ékezet nélküli keresés** (H3): a fejléc-kereső lenyílója és a `/webshop/kereses` találati oldal közös lekérdezése
  ékezettől és kis-/nagybetűtől független — „szajoblogeto”, „SZÁJÖBLÖGETŐ” és „szájöblögető” ugyanazt találja (eddig az
  ékezet nélküli 0 találatot adott). Új `Support\WebshopSearchText` (`fold()`, `whereContains()`, `orWhereContains()`):
  mindkét oldal `translate(lower(…))`-szel egyszerűsítve, a nagybetűs ékezetesekkel együtt (C nyelvi beállítású
  adatbázisban a `lower()` csak az ASCII-t kisbetűsíti). Nem kell hozzá `unaccent` kiterjesztés, PostgreSQL 9.4-en is
  fut. A nem alapnyelvi fordítások (név, alcím, rövid leírás) keresése is így megy; a név, az alcím, a cikkszám és a
  rövid leírás kereshető, a beírt `%` és `_` betű szerint értendő.
- **Összegek a levelekben „Ft”-tal** (H5): a vásárlói visszaigazolás, az admin-értesítő és a lemondott rendelés levele
  eddig „13 650 HUF”-ot írt, a site „13 650 Ft”-ot. Új `WsFormat::orderMoney($összeg, $pénznem)`: forintnál (és üres
  pénznemnél) a site formázása (`WsFormat::money()`), más pénznemnél a szám mellé a kód kerül („1 250 EUR”). Minden
  levél-összeg ezt használja. Árnyékolt levélnézetben a `WsFormat::number(x) {{ $order->currency }}` cserélendő
  `WsFormat::orderMoney(x, $order->currency)`-re.
- **Rendelésszám a vásárlói levél tárgyában** (H6): „Rendelés visszaigazolása – 20261130-PEXN” (árajánlatkérésnél
  „Árajánlatkérés visszaigazolása – …”); a `webshop::mail.order.subject` és `subject_quote` fordítás (hu, en) `:number`
  helyőrzőt kapott. Az admin „Email szerkesztése” egyedi tárgya továbbra is elsőbbséget kap, és abban a `:number` és a
  `{number}` helyére is a rendelésszám kerül (a mező alatt súgó jelzi). Projekt-szintű nyelvi felülírásnál
  (`lang/vendor/webshop/*/mail.php`) a `:number` a saját `order.subject` szövegbe teendő.
- **Kötelező termékmező hibája egyszer** (H12): a `webshop-site.js` Kosárba-ága `field_errors` esetén nem ad toastot,
  a hiba csak a mező alatt jelenik meg (szükség esetén odagörget). Ha a lapon nincs a hibás mező (pl. árnyékolt
  termékoldal mezők nélkül), a toast marad. A `showLineFieldErrors()` visszaadja, megjelent-e hiba. A projektekben a
  dupla toastot elnyomó kerülő (pl. Dr. Juice `public/js/drjuice.js`, „H12”) a frissítés és a JS újrapublikálása után
  kivehető.
- **Galéria-sorrend**: a `WebshopProduct::galleryImages()`, `defaultGalleryImages()` és `secondaryGalleryImages()`
  kapcsolat `sort_order`, majd `id` szerint rendez, így a termékoldal galériája és az extra galéria az admin húzásos
  sorrendjét mutatja (eddig az adatbázis tetszőleges sorrendjét). Az összesítő lekérdezéseket (`max`, `count`) nem
  érinti.
- Tesztek: a demó-projekt `tests/Feature/Webshop` mappájában `SearchTest`, `OrderMailTest`, `ProductGalleryTest`; a
  JS-ág tesztje függőség nélkül a csomagban: `node --test "tests/js/*.test.js"`.

## [1.2.1] - 2026-11-27
Egy javítás és egy új bővítési pont; visszafelé kompatibilis, migrációt nem igényel. Frissítés után
`php artisan vendor:publish --tag=webshop-assets --force` (változott a `webshop-site.js`).

- Kötelező termékmező a termékoldalon választás nélkül (pl. „Ballon” rádió üresen): a Kosárba eddig ugyanarra a lapra
  irányított, a lap csendben újratöltődött, a hiba nem látszott. A `webshop-site.js` most `line_fields_page=1`-et küld,
  ha a lapon ott a `.js-line-fields`, a szerver ilyenkor nem ad `redirect_url`-t, és a mező alatt megjelenik a hiba (a
  termékkártya továbbra is a termékoldalra visz); a JS a nyitott lapra sosem navigál. A publikált site JS-t frissíteni
  kell (`vendor:publish --tag=webshop-assets --force`).
- **Termékoldal-fülek bővítési pontja** (`Catalog\WebshopProductPage`, 2026-11-27): a fülsor regiszterből épül —
  `tab(kulcs, felirat, nézet, sorrend, láthatóság, jelvény)`, `replaceTab()`, `removeTab()`, `tabs($product)`. A négy
  beépített fül (`desc` 10, `legal-info` 20, `reviews` 30, `docs` 40) is ezen át jön, a tartalmuk külön nézetben
  (`products/tabs/*`); a fülsor HTML-je változatlan (23 demo-terméken mérve). A projekt árnyékolt termékoldala is a
  `tabs($product)` listából rajzolhat, így a modulok és a projekt saját fülei ott is megjelennek. Migrációt nem igényel.
  Teszt: `CatalogTest::test_product_tabs_can_be_added_replaced_and_removed_without_copying_the_tab_row`.

## [1.2.0] - 2026-11-27
Bővítési pontok és kapcsolható bolt-funkciók (bővítési terv 0–7. lépés). Visszafelé kompatibilis: a projektek `^1.1`
megkötése behúzza; frissítés után `php artisan migrate` (öt új, létezés-ellenőrzéses migráció) és
`php artisan vendor:publish --tag=webshop-assets --force` (változott a site és az admin JS/CSS-e).

### Kapcsolható bolt-funkciók (bővítési terv 7. lépés, 2026-11-27)
Migráció: `2026_11_27_WEBSHOP_add_sale_ends_at_to_products` (webshop_products.sale_ends_at, date). Minden új funkció
alapból kikapcsolt (Beállítások › „További beállítások”); kikapcsolva a bolt viselkedése változatlan.
- **Akció lejárata** (HB 1): az akció utolsó napja a termékszerkesztőben, `webshop:expire-sales` ütemezve (00:05).
- **Bemutató mód** (HB 3): nincs kosár, pénztár, fiók, összehasonlítás, kupon — gombok elrejtve, útvonalak 404
  (`ShowcaseGate` a `web` csoportban). A fizetés eredménye és az elállás elérhető marad.
- **Csak az akciós ár látszik** (HB 4): `Support\WebshopPriceVisibility` a kártyán, a termékoldalon, a keresőben, az
  összehasonlításban és a táblás listán.
- **Szülő kategória terméklistája** (HB 5): a leszármazottak termékei és szűrői, alkategória-gyorsválasztó.
- **Akciós termékek oldala** (HB 7): `/webshop/akciok`, `WebshopProduct::scopeOnSale()` (a `hasActiveSale()` SQL-párja).
- **Hasonló termékek tartaléka** (HB 8, mindig érvényes): a szülő, majd a gyökérkategória ágából négyig.
- **Keresési találati oldal** (DJ 7): Enterre teljes lista; a lenyíló „Összes találat” linket kap.
- **Kosároldal** (DJ 8): `/webshop/kosar`; a mini kosár és a „kosárba tettük” ablak ide visz.
- Belső: a szép URL értelmezője közös trait (`Concerns\ParsesBeautyUrl`); `WebshopProductFilterService::visibleFilterGroupsFor()`;
  `WebshopCatalogFilter::visibleWithoutCategory()`; a pénztár mennyiség-léptetője `WebshopSite.initCartQuantity()`.
- A publikált site JS-t és CSS-t frissíteni kell (`webshop-site.js`, `webshop-search.js`, `webshop-site.css`).

### Javítások a végteszt alapján (2026-11-27)
- A beállítások statikus gyorsítótára minden új app-példány indulásakor ürül (`register()`): egy teszt bekapcsolt
  modulja (pl. `pickup_enabled`) eddig átszivárgott a következő tesztbe, és ott eltérítette a pénztárat.
- Akciós oldal összevont variációkkal: a csoport képviselője az akciós tagok közül kerül ki
  (`scopeVariationRepresentative(true)`), különben a nem akciós képviselő mögött eltűnt az akciós változat; a
  darabszám is ebből jön.
- Bemutató módban a fejléc kosár-, összehasonlítás- és fiókgombját maguk a részletek rejtik el — a projektek mobil
  fejléce is közvetlenül húzza be őket.
- Fejléc-kereső lenyíló: a hosszú kategória-jelvény tördelődik (eddig vízszintes görgetősávot adott keskeny
  keresőnél); a találati oldalon a keresett szó a mezőben marad.
- Régebben publikált `config/webshop.php` mellett a csomag `url_words` és `schedule` tömbje mélyen olvad (eddig a
  projekt tömbje egészben felülírta, így az új URL-szavak és a `schedule.expire_sales` csendben kiestek).
- `webshop-site.js` többszöri betöltésre is biztonságos (`var` + egyszeri `init()`): ha a projekt layoutja is behúzza,
  nincs SyntaxError és dupla eseménykötés. Az akciós oldal `per_page` értéke 1–90 közé szorítva.

### Termék- és kategóriaoldal bővítési pontjai, beállítás-séma (bővítési terv 6. lépés, 2026-11-27)
Migrációt NEM igényel; a termékoldal HTML-je változatlan (szóközökön túl azonos), a kategóriaoldal rendezés-választója
`aria-label`-t kapott.
- **Termékoldal szakaszokból** (`Catalog\WebshopProductPage`, `products/sections/*`): szakasz beszúrása, cseréje,
  kivétele; beszúrási pontok a címsorban és a vásárlás dobozban. Árnyékolt termékoldal helyett elég egy szakaszt cserélni.
- **Jelvények** (`Catalog\WebshopBadges`) a termékkártyán és a termékoldalon; beépített „Népszerű” (kapcsolható).
- **Szűrő- és rendezés-regiszter** (`Catalog\WebshopCatalog`, `WebshopCatalogFilter`): beépített ár-szűrő (DJ 6) és
  népszerűség szerinti rendezés (HB 6), mindkettő kapcsolóval; a saját szűrők értékei a szép URL-be is bekerülnek.
- **Beállítás-séma** (`Settings\WebshopSettingsSchema`): a Beállítások füleinek „További beállítások” kártyája.
- A publikált site JS-t frissíteni kell (`webshop-site.js`: a saját szűrők a szép URL-ben).

### Bővítési pontok a modulokhoz: admin menü, csak admin rendelés-extra (2026-11-27)
Migrációt NEM igényel.
- `Extensions\WebshopAdminMenu::add(felirat, cím, sorrend, láthatóság)`: a modulok és a projekt saját menüpontot
  tehetnek a Webshop admin menüjébe (pl. webshop-pickup: Gyártási lista, Átvételi naptár).
- Rendelés-extra `admin_only` jelöléssel (pl. a nap kapacitás-figyelmeztetése): csak az admin rendelésnézetben és az
  admin-értesítőben látszik (`WebshopOrder::displayExtras($forAdmin)`, partial `wsExtrasAdmin`).

### Pénztár szakaszokból (bővítési terv 4. lépés, 2026-11-27)
Migrációt NEM igényel; a pénztár kinézete változatlan (a régi és az új HTML karakterre egyezik).
- `Checkout\WebshopCheckoutSection` + `WebshopCheckoutSections` (register / remove / move / showSteps, config
  `checkout_sections`, `checkout_steps`): a pénztár szakaszlistából épül fel, a projekt és a modulok cserélhetnek,
  kivehetnek, áthelyezhetnek vagy beszúrhatnak szakaszt a `checkout/index` lemásolása nélkül.
- A pénztár validációja a vezérlőből a szakaszokba költözött (`rules()`, `prepare()`, `messages()`): csak a látható
  szakaszok szabályai érvényesek. Az ÁSZF és az adatkezelés elfogadása `accepted` szabály lett (ugyanazzal az
  üzenettel), így a többi mezőhibával EGYÜTT jelenik meg, nem előtte külön.
- Számozott lépésjelző (`partials/steps`), a lépések a `stepTitle()`-lel rendelkező szakaszokból.
- A szállítási cím doboza a `site_checkout_shipping_enabled` `1` értékére is megjelenik (eddig csak `true`-ra, a
  validáció viszont mindkettőre kérte a címet).

### Statisztika: rendelések és látogatások (bővítési terv 3b és 6b, 2026-11-27)
Migrációt NEM igényel. Új menüpont: Webshop › Statisztika (`/webshop/statistics`, a Webshop jog nyitja).
- **Rendelések fül**: időszak-választó gyorsgombokkal; csempék az előző ugyanilyen hosszú időszakhoz mérve (rendelések,
  végösszeg, kosárérték, tételek, darab, bruttó és nettó tételösszeg az áfakulcs szerint, szállítási és kezelési díj,
  kupon, egyéb módosító sorok, lemondott, sikertelen, ajánlatkérés); rendelésszám, végösszeg és kosárérték havonta és
  naponta (93 napnál hosszabb időszakban hetente); megoszlások (szállítási és fizetési mód, ország, megye az
  irányítószámból, település, cég / magánszemély, regisztrált / vendég, új / visszatérő, státusz, típus, nyelv,
  érkezési forrás); toplisták (termék bevétel és darab szerint, kategória).
- **Látogatások fül** a core látogatásnaplójából (`page_visits`; régebbi core-on üres): látogatók, oldalletöltések,
  oldal / látogató, konverzió, bevétel látogatónként, robotok; havi és napi grafikon; a hét napjai, órák, oldaltípus,
  forrás, eszköz, robottípus; forrásonkénti konverziós arány és látogatónkénti bevétel. IP-címet nem használ.
- **Mutató-regiszter**: `Statistics\WebshopStatistic` + `WebshopStatistics::register()` / `config('webshop.statistics')`
  — a projekt és a modulok saját mutatót adhatnak hozzá; a hibás mutató csak a saját kártyáját üríti ki.
- Grafikonok: ApexCharts 3.54.1 (jsDelivr), `public/packages/webshop/admin/js/webshop-statistics.js` — **a publikált
  admin JS-t és CSS-t frissíteni kell** (`vendor:publish --tag=webshop-assets --force` vagy a fájlok másolása).
- A Termékmezők menüpont kikerült a bal menüből: a Termékek listaoldalán lévő „Termékmezők” gomb vezet oda.

### Javítások a böngészős próbából (2026-11-27)
- Termékmező hibája: a mező alatti hibaüzenet osztálycserével jelenik meg (a `hidden` attribútumot a Bootstrap
  `d-block !important`-ja felülírta, így üresen is látszott); hibánál az első hibás mezőhöz görget — a mobil ragadós
  Kosárba-sávról indítva a mezők a képernyőn kívül voltak.
- Admin: a csomag zöld/piros visszajelzés-sávja (`admin/webshop/partials/alerts`) elmarad, ha a core mentési toastja
  (`wn_toast`) ugyanarról a mentésről már szól — eddig a két visszajelzés duplán jelent meg.

### Szabályok, események, rendelés-extrák, admin-értesítő (bővítési terv 3. lépés, 2026-11-27)
Migrációt IGÉNYEL (`2026_11_27_WEBSHOP_add_extra_data_to_orders`). Részletek és példák: README › Bővítési pontok.
- **Webshop-szabályok** (`Extensions\WebshopRule`, bejegyzés: `config/webshop.php` › `rules` vagy
  `WebshopRules::register()`): kosárba tétel elutasítása, módosító sor az összesítőben, szállítási mód elvétele a
  kosár alapján (a pénztár szűrt listát kap, az admin a teljeset), pénztár-ellenőrzés mezőnként, saját adat a
  rendelésre, foglalás a rendelés tranzakciójában. `Exceptions\WebshopCheckoutException`: a rendelés visszagörgetődik,
  a vásárló a konkrét okot látja a mezőnél (minden más hiba továbbra is az általános üzenetet adja).
- **Rendelés-extrák** (`webshop_orders.extra_data`): a `{label, value}` elemek megjelennek a sikeres oldalon, a
  fiókban, az admin rendelésnézetben és a részletek-ablakban, a vásárlói és az admin levélben.
- **Események:** `WebshopOrderCreated`, `WebshopOrderStatusChanged`, `WebshopCartUpdated`.
- **Értesítés új rendelésről az adminnak** (Beállítások › Pénztár; több cím vesszővel): új `WebshopAdminOrderMail`.
- A szállítási díj számítása a kosár tételeit, a súlyt és a szállítási címet is átadja a szolgáltatónak
  (`ShippingRateRequestData::items/weight/shippingData`); a pénztár összesítője az irányítószámot is elküldi.
- `php artisan webshop:install-extensions`: létrehozza és bejegyzi a projekt `app/Providers/WebshopServiceProvider.php`-ját.

### Összesítő egy helyen, fizetési mód kedvezménye, termékenkénti áfa (bővítési terv 2. lépés, 2026-11-27)
Migrációt IGÉNYEL (`2026_11_27_WEBSHOP_add_adjustments_and_vat_columns`) és asset-publikálást
(`vendor:publish --tag=webshop-assets-css --force`: új `.ws-payment-offer` osztály).
- **`WebshopTotalsService`**: tételek + szállítás + módosító sorok = végösszeg, egy helyen. A rendelés mentése és a
  pénztár összesítője (új AJAX-végpont: `POST /webshop/checkout/summary`) ugyanezt hívja; a pénztár JS-e már nem
  számol, csak kirajzolja a szerver sorait. Módosító sor: `['code', 'label', 'amount']`, díjnál pozitív, kedvezménynél
  negatív. Sorrend: utánvét, kupon, a projekt / modulok sorai (`WebshopTotalsService::registerAdjuster()`), végül a
  fizetési mód kedvezménye / felára.
- **Fizetési módonkénti kedvezmény vagy felár** (Beállítások › Pénztár › Fizetési módok): százalék a végösszegből,
  felirat az összesítőben, és opcionális termékoldali felirat („Kártyával 14 155 Ft (−5%)”). A fizetési kérés
  végösszege már tartalmazza (mint a kuponnál), a szolgáltatóknak nem kell negatív tétel.
- A rendelés új `adjustments` oszlopa a szállításon, utánvéten és kuponon túli sorokat őrzi; a `priceBreakdown()`
  új `adjustments` kulcsa ezeket adja (a régi kulcsok változatlanok). Megjelenik az admin rendelésben, a
  részletek-ablakban, a levélben, a sikeres oldalon / fiókban, és külön számlatételként.
- **Termékenkénti áfakulcs** (termékszerkesztő › Ár és kiszerelés; üresen a bolt alapértéke). A rendeléstétel a
  leadáskor elmenti (`vat_key`), a számla terméksorai ezzel mennek; a szállítás, a díjak és a kedvezmények a bolt
  alapértékével.
### Soronkénti termékmezők (bővítési terv 1. lépés, 2026-11-27)
Migrációt IGÉNYEL (`2026_11_27_WEBSHOP_create_line_fields_tables`) és JS-publikálást
(`vendor:publish --tag=webshop-assets-js --force`: a `webshop-site.js` változott). A számla tételmegjegyzéséhez
weboldalnet/commerce-szamlazzhu (Unreleased) kell; nélküle a megjegyzés kimarad, a számla változatlan.
- **Új admin oldal: Webshop › Termékmezők.** A vásárló a kosárba tételkor tölti ki őket: szöveg (max. hossz, helyőrző),
  választó (opciónként felárral, negatív is lehet) vagy jelölő (felárral). Hatókör: minden termék, kategóriák (az
  alkategóriákkal együtt) vagy kiválasztott termékek. A címke, a súgó és az opciók fordíthatók (Fordítások).
- **Kosársor = termék + a kitöltött mezők**: ugyanaz a torta két felirattal két sor. Mezők nélkül a sor kulcsa
  továbbra is a termékazonosító, így a régi kosarak és a projektek árnyék-nézetei (`data-id="{{ $productId }}"`)
  változatlanul működnek. A sor ára a mezők felárával együtt értendő; a készletkorlát a termék összes sorát nézi.
- A kitöltött mezők látszanak a kosár-lenyílóban, a pénztárban, a sikeres oldalon és a fiókban, az admin
  rendelésnézetben és a részletek-ablakban, a visszaigazoló levélben, és a számla tételmegjegyzésében.
  A rendeléstétel új `options` oszlopa a rendeléskori pillanatképet őrzi.
- Kötelező mezős termék a terméklistáról nem kerül kosárba: a szerver a termékoldal címét adja vissza, és a JS
  odaviszi a vásárlót (a projektek saját termékkártyáin is). A termékoldal mezőnként mutatja a hibát.
- `WebshopCartService::add($productId, $quantity, $fieldInput = [])`, `update()` / `remove()` a sor kulcsát kapja
  (régi hívás termékazonosítóval mezők nélküli sorra továbbra is jó). A `/cart/update` és a `/cart/remove`
  `line_key`-t is fogad (a `product_id` tartalék).
- Árnyékolt termékoldalon (`site/webshop/products/show.blade.php` a projektben) a mezőkhöz a projekt
  nézetébe be kell emelni: `@include('site.webshop.products.partials.line-fields', ['product' => $product])`.

### Honnan érkezett a vásárló + két admin oldal javítása (bővítési terv 0–0b, 2026-11-27)
Migrációt IGÉNYEL (`2026_11_27_WEBSHOP_add_visit_source_to_orders`). A core oldalán a látogatásnapló bővítése
(`App\Support\VisitSource`, `2026_11_27_VISITSOURCE_page_visit_source_columns`) a következő core-merge-dzsel jön.
- **A rendelés megkapja a vásárló érkezési forrását**: `source`, `medium`, `campaign`, `referrer_host`, `landing_page`
  (a munkamenet első érkezése; UTM → hirdetési kattintás-azonosító → hivatkozó oldal → közvetlen). A core
  látogatásnaplója a `wn_visit_source` munkamenet-kulcsba teszi; régebbi core-ban a webshop új köztes rétege
  (`RememberVisitSource`) a webshop első oldalán rögzíti. IP-címet nem tárolunk.
- Az admin rendelésnézet és a részletek-ablak mutatja az érkezést („Érkezés: newsletter (e-mailből) · kampány: …”).
- **Javítva:** a Webshop beállítások › Pénztár extrák és › Nyitóoldal 500-at adott (`View [admin.commons.tinymce] not
  found`): a core TinyMCE-betöltője `admin.commons.tinymce-img-upload`, a többi szerkesztő is azt használja.

## [1.1.10 – 1.1.23] - 2026-11-04
A korábban [Unreleased] alatt gyűjtött, az 1.1.10–1.1.23 kiadásokban már megjelent tételek.

### Fordítások — javítások a tesztoldali AI-próbából (az 1.1.22 után)
Migrációt NEM igényel, csak `composer update` + `vendor:publish --tag=webshop-assets-js --force` (a
`webshop-translations.js` változott).
- **Az AI-futás szünete a szerveren is rögzül** (új végpont: `POST …/translations/runs/{run}/pause`,
  `WebshopTranslationRunService::pause()`). Eddig a szünet csak a böngészőben élt: újratöltés után a lista
  „Folyamatban”-t mutatott, és a „Riport” megnyitásakor a futás magától folytatódott. Most:
  - a „Szünet” után a lista „Szünetel”-t mutat;
  - futás közben bezárt ablak vagy fül esetén is szünetelőre áll (az ablak bezárásakor kéréssel, a fül
    bezárásakor / újratöltésekor `sendBeacon`-nel a `beforeunload`-ban és a `pagehide`-ban; újratöltésnél a lista
    első betöltése ezt még megelőzheti, ilyenkor egyszer még „Folyamatban” látszik);
  - a félbemaradt futás a „Riport” gombbal szünetelő folyamatjelzőt nyit (tétel- és mezőszámmal, a kredithiba
    üzenetével), és csak a „Folytatás” viszi tovább;
  - a futó lépés alatt adott szünet a lépés után jut el a szerverhez, így az nem írja vissza „Folyamatban”-ra;
    gyors szünet–folytatás nem indít két párhuzamos léptetést.
  A riport AJAX-válasza a futás állapotát is adja (`run`: végpontok + haladás).
- A szűrésnek megfelelő összes fordítása gomb tiltott, ha a szűrés 0 tételt ad (eddig üres ablakot nyitott).
- A szerkesztők fordítássávján az „Az AI a mentett eredeti szöveget fordítja…” tipp csak akkor látszik, ha az AI-fordítás
  elérhető (eddig AI nélkül is kiírta).

### Többnyelvű webshop — pénztár: GLS-térkép és fizetés-újrapróba a vásárló nyelvén (az 1.1.21 után)
Migrációt NEM igényel.
- A GLS csomagpont-térkép (gls-dpm) felülete az oldal nyelvén (`language` attribútum; a komponens nyelvei: cs, hr, hu,
  ro, sk, sl, sr, pl, en, de, fr, it, es — más nyelven a komponens alapértéke marad). Magyarul változatlan.
- Fizetés újrapróbálása: a vásárló a saját nyelvén kap rövid üzenetet (`checkout.messages.retry_started` /
  `retry_failed`); a fizetési szolgáltató magyar, gyakran technikai üzenete (pl. kivétel szövege) csak a naplóba
  kerül — mint a rendelés leadásakor. Ez magyarul is változás: a nyers szolgáltatói szöveg helyett a rövid üzenet.
- A kuponüzenetek nyelve a commerce-coupons következő verziójától jön (`commerce-coupons::messages.…`); a webshop
  változatlanul továbbadja őket. A Stripe fizetőoldal nyelvét a commerce-stripe következő verziója veszi át a
  rendelés nyelvéből (a webshop eddig is átadta: `PaymentRequestData::$language`).

### Többnyelvű webshop — javítások a valódi többnyelvű próbából (az 1.1.20 után)
Migrációt NEM igényel. Magyarul a kimenet változatlan.
- A beállításokban megadott webshop-szövegek (ÁSZF- és adatvédelmi felirat, pénztár-értesítők, nyitóoldal H1/SEO,
  számlatételek) fordítása most a vásárlói oldalon is megjelenik (eddig csak tárolódott); a fordítás forrása
  mindig az eredeti (`WebshopSettingsService::original()`). A szerkesztőben emberi mezőnevekkel
  (`WebshopTranslationService::SETTING_LABELS`).
- SEO nem alapnyelven: ha a megosztási cím / leírás nincs lefordítva, a lefordított név / leírás lép a helyére (nem
  a magyar SEO-szöveg) — termék, kategória, webshop-nyitóoldal.
- Darabszám angolul egyes / többes számmal („1 pc”, „2 pcs”): `common.quantity_pcs` (kosár, pénztár, elállás,
  levelek).
- Admin: „kézzel javított” helyett „kézi fordítás” (a kézzel írt fordítás is ide tartozik).
- **ÁSZF és adatvédelmi tájékoztató nyelvenként** (Fordítások › Webshop-szövegek): saját fájl (feltöltés a
  `webshop/documents/{nyelv}/` mappába, az alapnyelvit nem írja felül) vagy link. A weboldal és a rendelési levél
  (PDF-melléklet) a nyelvit adja; ha a nyelvi ÁSZF csak link, más nyelvű fájlt nem csatol. Alapnyelven változatlan.
- **Termékinformációk bolti alapszövegei** (Gyártó, Uniós felelős személy, Élelmiszer-vállalkozó) is fordíthatók.
- Admin › Dokumentumok: a két fájlmező input-group + custom-file (a többi fájlmezőhöz igazítva); többnyelvű projektben
  link a nyelvi változatokhoz (Dokumentumok, Termékinformációk oldal).
- **Rendeléseim nyelvenként:** a vásárlói fiók nyelvi előtagjával (`/en/account/orders`, `site.webshop.{nyelv}.account.*`;
  útszavak: `url_words.*.account_orders` / `account_reorder`), a nyelvváltó a rendelés nyelvi párjára visz. A fiókmenü
  nyelvi címéhez a weboldalnet/commerce-users nyelvi címekkel bővített változata kell.
- `catalog.index.all_products` („Összes termék” / „All products”) a projekt-sablonok webshop-linkjeihez.
- **Túllógás javítva:** az Omnibusz-ár magyarázó mondata (`.ws-price-note`) törhet — eddig a `ws-nowrap` egy sorban
  tartotta, és mobilon magyarul, angolul már asztalon is kilógott a Vásárlás dobozból (vízszintes görgetés). Az
  angol kereső-helykitöltő rövidebb („Search (min. 3 chars)”), mert levágódott.

### Többnyelvű webshop: felületi szövegek, nyelvi címek, Fordítások összesítő, AI-fordítás, rendelés nyelve
**1 új migráció** (`webshop_translation_runs`, `webshop_translation_run_items`, `webshop_translation_backups`) —
frissítés után `php artisan migrate`, és `vendor:publish --tag=webshop-assets --force` (új admin JS, CSS,
a webshop-site.js változott). **Egynyelvű projektben a működés és a magyar szöveg változatlan** (egyetlen elfogadott
eltérés: a dátumok egységesen `Y. m. d.` / `Y. m. d. H:i` formátumúak). Igényli: weboldalnet/commerce-users ≥ a
nyelvi fájlos változat a fiókmenü fordításához (régebbivel a „Rendeléseim” magyar marad).

- **Felületi szövegek nyelvi fájlokban** (`resources/lang/{hu,en}/*.php`, `__('webshop::…')`, ~530 kulcs): vásárlói
  oldal, pénztár, levelek, elállás, Rendeléseim, rendelés-/fizetési állapotok, szolgáltató- és szállítási módok,
  jogi információk feliratai. A jogi szövegek angol változata jelölve (`// JOGI SZÖVEG`) — jogásznak érdemes átnéznie.
  Felülírás a projektben: `lang/vendor/webshop/{nyelv}/…` (publish: `webshop-lang`).
- **Formázás nyelvenként:** `WsFormat::money()` (hu: „12 990 Ft”, en: „HUF 12,990”), `::number()`, `::date()`,
  `::datetime()`; a JS (webshop-site.js) a `window.wsI18n`-ből (`site.webshop.partials.js-i18n`) kapja a szövegeit,
  a pénzformátumot és a végpontok nyelvi alapcímét.
- **Nyelvi címek:** többnyelvű site-on a webshop minden nyelven él: `/en/webshop/category/…-c12`,
  `/en/webshop/product/{nyelvi slug}` (útszavak: `config webshop.url_words`), útvonalnevek `site.webshop.{nyelv}.*`
  (a `routeIs('site.webshop.*')` minden nyelven igaz). `WsUrl::route()/product()/category()` a kérés nyelvén ad címet;
  a termék eredeti slugjáról 301 a nyelvire. A core nyelvválasztója és hreflang-sorai a webshop-oldal nyelvi párjára
  mutatnak (`SetWebshopLocaleAlternates` — áthidalás, amíg a core-ban nincs erre bővítési pont).
- **Fordított tartalom a site-on:** a fordítható mezők (név, leírás, slug, SEO, jogi infó, galéria-alt, dokumentumnév,
  levél/köszönőoldal, nyitóoldal-blokk, tulajdonság, címke) nem alapnyelven a fordítást adják (hiányában az eredetit),
  listákban egy lekérdezéssel előtöltve; adminban és mentéskor mindig az eredeti. A kereső a fordított nevekben is keres;
  a kosár tételnevei a kérés nyelvén. **Beállítás:** „Fordítatlan termék rejtve” (Beállítások › Többnyelvű webshop).
- **Merchant feed nyelvenként** a saját szövegeivel, címeivel és láthatóságával.
- **Webshop › Fordítások** (csak többnyelvű projektben): nyelvenkénti állapotkártyák, szűrhető lista (típus, nyelv,
  állapot: hiányzik / részben / elavult / kész / kézi fordítás, kategória, aktív, keresés), mezőnkénti
  fordítás-szerkesztő (eredeti | fordítás), a szerkesztők tetején fordítási sáv és figyelmeztetés, ha az admin
  nyelvválasztója nem az alapnyelven áll.
- **AI-fordítás** (bekötött core AI mellett, a core `AiTranslator`-ával): tömegesen (kijelöltek / a szűrésnek megfelelő
  összes) vagy rekordonként; nyelvek, mód (fordítatlan / elavult is / minden), tartalmak (szöveg, SEO, URL-szó),
  „kézzel írtat vagy javítottat ne írja felül”; becslés (tétel, mező, karakter, AI-hívás, idő); böngészőből lépésenként,
  szüneteltethető, az állapot DB-ben (folytatható, elfogyott kreditnél szünetel); azonnal élesedik, a futás vagy egy
  tétele visszavonható (az azóta átírt mezőt nem bántja).
- **A rendelés nyelve** (`webshop_orders.locale`) végig: rendelési, lemondó és elállási levél (a bolt példánya
  alapnyelven), a számla nyelve és tételnevei (Számlázz.hu), a fizetési oldal nyelve (Barion, SimplePay); magyar
  rendelésnél minden változatlan.
- Próbához: `config webshop.locales` (pl. `['hu', 'en']`) a core nyelvkészlete helyett — élesben üresen hagyandó.

### Ütemezett feladatok: merchant feed, félbehagyott online rendelések lemondása
Migrációt NEM igényel. A Laravel ütemezője futtatja (a szerveren a szokásos `* * * * * php artisan schedule:run` cron
kell, külön sor nem). A fizetés-egyeztetést a commerce-core (`commerce:reconcile-payments`) végzi.

- **Merchant feed** (`webshop:generate-merchant-feeds`): naponta 03:15-kor újragenerálódik, ha a merchant feed
  beállítás be van kapcsolva — eddig senki nem futtatta, a Google / Facebook feed elavult árat és készletet mutatott.
- **Félbehagyott online fizetésű rendelések** (`webshop:cancel-unpaid-orders`, óránként): ha egy online fizetésű
  (Barion, SimplePay, Stripe …) rendelés 24 órán belül nem fizetett, lemondja, visszaadja a lefoglalt készletet,
  megjegyzést ír a rendeléshez, és levélben értesíti a vásárlót (`WebshopOrderCancelledMail`, `mail.order-cancelled-mail`,
  a gomb a projekt márkaszínével). Utánvét, átutalás, helyszíni fizetés kimarad. Nem mondja le, ha van fizetett
  tranzakciója (naplóz, az admin nézze meg), ha az utolsó fizetési kísérlet 24 óránál frissebb, vagy ha a lemondás
  előtti szolgáltatói lekérdezés szerint fizetve / még folyamatban van / nem kérdezhető le (a kifizetettet fel is
  dolgozza). A 72 óránál régebbi rendelést levél nélkül mondja le (az első futáskor egy régóta működő boltban ne
  kapjanak a vásárlók hetekkel későbbi levelet; `WEBSHOP_UNPAID_ORDER_MAIL_MAX_AGE`). `--dry-run` próba (csak olvas).
- **Javítás:** lemondott / meghiúsult rendelés fizetése nem próbálható újra (`isPaymentRetryable()`) — eddig csak a
  fizetési állapotot nézte, így egy lemondott, készletét már felszabadított rendelést is ki lehetett fizetni.
- Ha egy lemondott rendelés fizetése utólag mégis megérkezik, a rendelés újra feldolgozás alá kerül, a készlet újra
  lefoglalódik (ha van), és az admin figyelmeztető megjegyzést kap (teljesítés vagy visszatérítés).
- `.env`: `WEBSHOP_UNPAID_ORDER_CANCEL_HOURS` (alapból 24, 0 = ki), `WEBSHOP_UNPAID_ORDER_SCHEDULE`,
  `WEBSHOP_MERCHANT_FEED_SCHEDULE` (metódusnév vagy cron-kifejezés; üresen kikapcsolva).

### Javítás: online fizetésnél nem ment ki a rendelés-visszaigazoló levél
**1 új migráció** (`webshop_orders.confirmation_mail_sent_at`, nullázható, hasColumn-őrrel) — frissítés után
`php artisan migrate`.
- A pénztár online fizetésnél (Barion, SimplePay, Stripe) a fizetési oldalra irányított, mielőtt a levelet
  elküldte volna, és a sikeres fizetés után sem küldte el senki. Most a `HandlePaymentSucceeded` küldi, a sikeres
  fizetés után (a számlakészítés előtt). Sikertelen vagy félbehagyott fizetésnél nem megy levél.
- **Pontosan egy levél:** a visszahívás (IPN) és a visszatérő oldal lekérdezése egyszerre is kiválthatja az
  eseményt; a küldést a `confirmation_mail_sent_at` atomi lefoglalása őrzi. Levélhibánál a foglalás feloldódik, a
  fizetés feldolgozása nem áll le.
- Közös függvény: `WebshopCheckoutService::sendConfirmationMail()` — az utánvét/átutalás útja is ezt használja.
  A meglévő rendelésekre visszamenőleg nem megy levél.

### Vásárlói fiókok (weboldalnet/commerce-users ^1.1)
**1 új migráció** (`webshop_orders.commerce_user_id`, nullázható, hasColumn-őrrel) — frissítés után
`php artisan migrate` és `vendor:publish --tag=webshop-assets --force` (a webshop-site.css változott).
A funkció a `weboldalnet/commerce-users` csomaggal működik; nélküle minden ki van kapcsolva, és a
webshop változatlanul működik.

- **Webshop beállítások › Vásárlói fiókok** fül: a modul be/ki, „Vásárlás csak bejelentkezve”,
  Rendeléseim (+ Újrarendelés) és Címek kezelése. Telepítetlen modulnál figyelmeztet.
- **Pénztár:** vendégnek belépési / regisztrációs ajánlat; bejelentkezve a név, a telefon, az elsődleges
  szállítási és számlázási cím a fiókból töltődik, a mentett címek közül választható, az e-mail-cím a
  fiók címe (nem írható). **Címek a fiókba:** amíg a vásárlónak nincs szállítási / számlázási címe
  (első rendelés), az adott típus magától mentődik — „Megegyezik a szállítással” esetén a szállítási cím
  számlázási címként is; ha már van, az újakat „Az új címeimet is mentsd el a fiókomba” jelölővel. A
  csomagpont és a személyes átvétel helye nem kerül a címek közé; a meglévők nem duplázódnak.
  Kötelező belépésnél a pénztár a belépő oldalra visz, és belépés után visszahoz (a kosár megmarad).
  A rendelés a fiókhoz kötődik (`commerce_user_id`, sosem az űrlapból).
- **Rendeléseim** (`/fiok/rendeleseim`) a fiókmenüben: a fiókhoz kötött és a vendégként, ugyanazzal az
  e-mail-címmel leadott rendelések, adatlappal. **Újrarendelés:** a tételek a kosárba, a mai áron és a mai
  készlet szerint; ami már nem kapható vagy csak részben van, azt a pénztár külön jelzi.
- **Adatkezelési tájékoztató a pénztárban:** ha az elfogadtató jelölő ki van kapcsolva, a rendelés gombja
  fölött tájékoztató sor jelenik meg a dokumentum linkjével (a tájékoztatót nem kell elfogadtatni — a
  rendelés adatait a szerződés teljesítéséhez kezeljük —, de a rendeléskor elérhetővé kell tenni).
  Admin › Dokumentumok: a kapcsoló felirata „Elfogadtató jelölőnégyzet a pénztárban”, alatta súgó.
- **Pénztár dobozai:** balra Személyes adatok → Szállítási mód (a régi „Szállítási adatok”), jobbra
  Szállítási cím (`checkout.partials.shipping-address`) → Számlázási adatok (`checkout.partials.billing`)
  → Fizetési lehetőségek; mobilon ugyanez a sorrend. A szállítási cím doboza személyes átvételnél és
  csomagpontnál eltűnik, ilyenkor a számlázási doboz az oszlop tetejére kerül. Minden doboz csak alsó
  margót kap (`mb-4`), az oszlopok nem.
- Fejléc: fiók-gomb a webshop gombsorában, a kosártól jobbra, a kosár-gomb formájában
  (`.ws-account-button`, színe `btn-secondary`, a projekt témája felülírhatja); kijelentkezve kulcs,
  bejelentkezve felhasználó ikon (`site.webshop.partials.account-button`, mobil fejlécbe is
  behúzható). Admin: „Vásárlók” menüpont, a vásárló-adatlapon a rendelései, a rendelés-adatlapon link a
  vásárlói fiókra. A fiók törlésekor a rendelései megmaradnak, csak a kapcsolat szűnik meg.
- A rendelés-visszaigazoló oldalt a bejelentkezett vásárló a saját rendeléseinél új munkamenetben is látja.
- Pénztár: a `success` üzenet is megjelenik (eddig csak a hiba és a figyelmeztetés).

### Admin: átlátható termék-, kategória- és beállítás-szerkesztő, AJAX-os tulajdonságlista
Migrációt NEM igényel, csak `composer update` + `vendor:publish --tag=webshop-assets --force`
(a csomag admin CSS-e és JS-e is változott). Az input-nevek, az alapértékek és a mentések változatlanok;
minden mező ugyanazon Webshop beállítás mögött jelenik meg, mint eddig.

- **Termékszerkesztő**: két oszlop — balra a termék tartalma kártyákra bontva (alapadatok, leírás,
  ár és kiszerelés, tulajdonságok, galéria, dokumentumok, kapcsolódó termékek / variációk, kötelező
  termékinformációk, SEO), jobbra az elsődleges kép, a besorolás, a készlet és egy ragadós „Ugrás”
  szakasz-navigáció. Fejléc állapot-címkékkel (aktív, kategória, cikkszám, ár, készlet), Megtekintés /
  Vélemények gombbal. A kategóriához rendelt tulajdonságcsoportok kinyitva elöl, a többi összecsukva
  (kinyitva marad, ha van benne bejelölt érték). A fő és a másodlagos galéria egy szakaszban, mindkettő
  a saját listájába tölt fel. Új termék lapja is az új formában.
- **Kategória-szerkesztő**: ugyanez a felépítés; a „Termékkártyán is” jelölő csak a bejelölt
  tulajdonságcsoportnál látszik. A Leírás mezőhöz eddig nem töltődött be a TinyMCE (sima szövegdoboz
  volt) — most betöltődik, a site amúgy is HTML-ként jeleníti meg.
- **Megosztási (OG) kép**: a termék- és a kategória-szerkesztőben a core megszokott képmetszős
  input-groupja (1200 × 630), közös részlet: `admin/webshop/partials/og-image-input`. A listakép
  „Képfeltöltés” módja is input-groupot kapott (vágás nélkül).
- **Webshop beállítások**: öt fül (Termékek, Kategóriák, Webshop oldal, Pénztár, Számlázás), kapcsoló-
  csempék rövid súgóval, a függő al-opciók a fő kapcsoló csempéjén belül (csak `display:none`, sosem
  `disabled`, hogy a mentés ne kapcsolja ki őket). A nyitott fül mentés után is nyitva marad; rejtett
  fülön lévő hibás mezőnél a mentés arra a fülre vált, nem akad el némán.
- **Tulajdonságcsoport űrlapja**: a szerkesztő alatt a szűrőtípusok magyarázata (több választás /
  egy választás / szám: mit jelent a terméknél és a szűrőben, példával), a kiválasztott kiemelve;
  szám típusra váltásnál figyelmeztetés, ha már vannak felvett értékek.
- **Tulajdonságlista (egy csoporton belül) AJAX-os**: élő keresés, felvétel és szerkesztés modalban
  („Mentés és új”: ment, frissíti a listát, a modal nyitva marad üres mezővel; új felvételnél az Enter
  is ezt teszi), törlés oldalbetöltés nélkül. Soronként látszik, hány termékhez van rendelve; keresés
  közben a húzásos sorrendezés áll (szűrt listán a többi elem sorrendjét is felülírná). Egy csoporton
  belül nem lehet két azonos nevű tulajdonság. A régi oldalas create/edit útvonalak tartaléknak maradtak.
- **Mentés-sáv**: a webshop szerkesztőkön a `style="left: 0"` miatt a gomb a képernyő (és nem a tartalom)
  közepére csúszott — most a core többi oldalával egyezően a tartalom közepén van.
- Új admin JS-függvények: `initSectionNav`, `initToggleTiles` (`data-ws-show-when`), `initSettingsTabs`,
  `initPropertyList`; új CSS-komponensek `ws-` előtaggal, a core admin-tokenjeire építve, tartalékszínekkel.

### Tesztelői hibajegyek: pénztár-hozzájárulás, termékoldal mobilon, kártyakép, érintési felületek
Migrációt NEM igényel, csak `composer update` + `vendor:publish --tag=webshop-assets --force`
(a csomag saját CSS-e is változott).

- **Pénztár hozzájárulás — a feltöltött dokumentum linkje eltűnt (#3b64d88c).** Az admin az
  üresen hagyott mezőt ÜRES STRINGKÉNT menti, a `??` pedig nem esik át az üres stringen: ha a
  külső URL mező üres volt, a feltöltött PDF linkje nem jelent meg, és az üres feliratmező sem
  esett vissza az alapértelmezett szövegre. Mindkettő javítva, az ÁSZF-nél és az adatvédelemnél is.
- **Termékoldal mobilon és tableten (#d01bfe21).** Az ár és a „Kosárba rakom” csak egy
  képernyőnyi görgetés után látszott, tableten pedig a Vásárlás doboz külön sorban, középen
  lógott. Az oszlopok `order` osztályokkal átrendezve (a DOM-sorrend érintetlen, így a
  képernyőolvasó sorrendje is értelmes marad): mobilon kép → VÁSÁRLÁS → leírás, tableten
  kép + Vásárlás egy sorban, alatta a leírás teljes szélességben, asztali nézetben változatlan.
  Mellé **ragadós kosársáv** mobilra: csak akkor jelenik meg, ha a valódi kosárgomb nincs a
  képernyőn, és azt a gombot nyomja meg — a mennyiség- és variációkezelés egy helyen marad.
- **Kártyakép a kategórialistán (#b6fa1b34).** A kép `width`/`height` attribútumot kap a
  kategória beállított vágási méretéből (layout-ugrás, CLS), és az ELSŐ kártya képe nem lusta
  betöltésű, hanem `fetchpriority="high"` — az jellemzően az LCP-elem, lusta képként a böngésző
  csak későn kezdi tölteni (a jegy mérése: 11,04 s LCP).
- **Érintési felületek mobilon (#58128ff8).** A termékoldali mennyiségválasztó, a kosárgomb és a
  kártyák művelet-gombjai legalább 44 px magasak 768 px alatt. A kategórialista rendezés- és
  darabszám-választóját SZÁNDÉKOSAN nem érinti.
- **Egységár keskeny kártyán (#4b9109de családja).** Az ár-doboz `ws-nowrap`-je az egységárat is
  fogva tartotta, és az kilógott a kártyából. A doboz mostantól törhet, az egységár értéke
  („1 297 Ft/l”) viszont egyben marad.

### SEO: meta leírás, OG kép és márkanév a webshop oldalain
**1 új migráció** (additív, `Schema::hasColumn` védelemmel) — frissítés után `php artisan migrate`.
- **Termék SEO mezők**: `og_title`, `og_description`, `og_img` a termékeken, a kategóriákéval
  azonos névvel és szerkesztőfelülettel (termékszerkesztő → „SEO / OG adatok" doboz).
- **Tartalék minden oldalon** (`WebshopSeoService`): üres mezőnél a cím a termék/kategória nevéből,
  a leírás a rövid leírásból vagy a termékleírásból (tagek nélkül, 160 karakterre szóhatáron vágva),
  a kép az elsődleges képből, illetve a kategória listaképéből képződik. A rövid leírás csak akkor
  visz, ha mondatnyi (≥60 karakter) — sok shopban az a mező specifikáció („3 l · hidegen sajtolva"),
  ami önmagában használhatatlan meta leírás.
- **Böngészőcím márkanévvel**: minden webshop oldal címe „… - Cégnév" alakú (ha a szerkesztő már
  beleírta a márkát, nem duplázzuk).
- **og:image abszolút URL**: a közösségi és kereső robotok külön kérésben töltik le, relatív
  útvonalat nem tudnak feloldani.
- **Webshop nyitóoldal**: a Webshop → Nyitóoldal „Meta leírás" mezője eddig ki volt tölthető az
  adminban, de SEHOL nem jelent meg a lapon — mostantól kimegy; ennek híján a tényleges
  főkategóriákból képződik leírás.
- **Kategória**: üresen hagyott SEO mező mostantól NULL, nem a név/leírás másolata (eddig a teljes
  HTML-leírás másolódott az OG leírásba); a leírásmező 120 → 160 karakter, mert ez adja a meta
  descriptiont is.
- **Termékoldal képei**: a főkép és a bélyegkép `width`/`height` attribútumot kap a kategória
  beállított vágási méretéből (layout-ugrás, CLS ellen).

### Jogi megfelelés (online értékesítés) — javasolt verzió: 1.2.0
Minden pont termékfajtától független; ahol termékkör-függő adat kell, ott bekapcsolható profil van.
**5 új migráció** (mind additív, `Schema::hasColumn`/`hasTable` védelemmel) — frissítés után
`php artisan migrate` kell (a deploy ezt futtatja).
- **Rendelés gomb**: „Megrendelés fizetési kötelezettséggel" (45/2014. Korm. r.) — ajánlatkérés módban változatlan
- **Elállás indoklás nélkül**: a megjegyzés mező nem kötelező; „kérelem" helyett „nyilatkozat";
  a visszaigazoló levél a beérkezés dátumát és idejét is tartalmazza (tárgy: „Elállási nyilatkozat …")
- **Elállás védelme**: a keresés rendelésszám + e-mail-cím párost kér (kis-/nagybetű, szóköz
  közömbös), egyezés nélkül általános üzenet; az űrlap és a beküldés csak aláírt URL-lel érhető el
  (`WebshopWithdrawalService::formUrl()/storeUrl()`), lejárt/hamis linknél érthető üzenet; throttle
- **Rendelés-visszaigazoló levél**: eladó adatai, ÁSZF (PDF-mellékletként, ha helyi PDF van;
  kapcsolható), elállási tájékoztató aláírt linkkel, adatkezelési link, kitöltött
  nyilatkozatminta (45/2014. 2. melléklet). Eladói adatok: Extra beállítások → Dokumentumok
  („Eladó adatai", hiányjelzéssel; üres mezőnél a Kapcsolat beállítások adata)
- **Akciós ár (Omnibusz)**: áthúzott árként az akciót megelőző 30 nap legalacsonyabb eladási
  ára, ebből a %-os kedvezmény is. Új ártörténet-tábla (`webshop_product_price_history`), a
  termék mentési eseményei töltik (`WebshopPriceHistoryService`); lépcsőzetes akciónál a
  referencia marad. Ha az akciós ár nem alacsonyabb a 30 napos minimumnál, sima árként jelenik
  meg. Új model-metódusok: `sellingPrice()`, `referencePrice()`, `hasActiveSale()` — a kosár,
  az admin rendelésfelvétel, a schema és a Merchant feed is ezeket használja
- **Egységár**: kiszerelés (mennyiség + mértékegység) a terméken → „(798 Ft/l)" az ár alatt
  mindenhol (kártya, termékoldal, táblázat, összehasonlítás, kereső), Merchant feedben
  `unit_pricing_measure`. Üresen hagyva nincs egységár (`WebshopUnitPriceService`)
- **Vélemények**: „Ellenőrzött vásárló" jelölés rendelésszám + e-mail igazolással, moderálás
  (alapból bekapcsolva: új vélemény közzététel előtt jóváhagyásra vár), opcionálisan csak
  igazolt vásárlók írhatnak; a termékoldalon automatikus tájékoztató a beállítások szerint
- **Mérőkódok csak hozzájárulással**: a Mérési scriptek kapnak hozzájárulási kategóriát
  (alapértelmezés: marketing); a nem „feltétlenül szükséges" kód `<template>`-ben vár, és csak a
  core sütiablakának megfelelő hozzájárulása után fut (visszatérő látogatónál azonnal, döntéskor
  a döntés pillanatában). Sütiablak nélkül ezek nem futnak — az admin figyelmeztet
- **Kötelező termékinformációk**: új „Termékinformációk" beállítóoldal és termékoldali fül.
  Profilok: általános termékbiztonság (GPSR), élelmiszer (összetevők, allergének, tápérték …),
  veszélyes keverék (CLP piktogram, H/P-mondatok, UFI), energiacímke, textil. Bolt szintű
  alapérték (pl. gyártó) adható; a termékszerkesztőben csak a bekapcsolt profilok mezői látszanak
- **Apróbb javítások**: elállás-modal címkéi sötét láblécben is látszanak; a webshop főoldal
  megjeleníti az átirányítási üzeneteket; értékelésnél a szerver konkrét hibaüzenete jelenik
  meg; a Mérési scriptek súgójában a `@stack` szöveg már nem tűnik el

**Frissítési teendők egy élő boltban**: Dokumentumok → Eladó adatai kitöltése (cégjegyzékszám,
adószám); ellenőrizni, hogy az ÁSZF valóban ÁSZF-PDF (a levél mellékletként küldi);
Termékinformációk → profilok bekapcsolása; meglévő mérőkódok kategóriája alapból „marketing".
Felülírt (projektben másolt) nézeteknél az áthúzott árat `referencePrice()`-ra, a sima árat
`sellingPrice()`-ra érdemes cserélni, és beilleszteni a `site.webshop.partials.unit-price` részletet.

### Szállítás
- **MPL futárszolgálat** a beépített szállítási módok között, külön csomag nélkül — a
  pénztárban a házhoz szállítás egyik futárszolgálataként, szállítási címmel választható.
  Nincs API-kapcsolat: a szállítmányt az ügyfélszolgálat kézzel rögzíti az MPL
  rendszerében (a rendelésnél „függő" szállítmány jön létre, posta.hu nyomkövetési
  linkkel). Díj és ingyenes-szállítási értékhatár az adminban; **alapból kikapcsolva**,
  így frissítés után egyetlen bolt pénztárában sem jelenik meg magától. Általános
  `Shipping\ManualCourierShippingProvider` — további kézi futárszolgálat egy sorral
  felvehető (`WebshopAiDefaultServiceProvider::registerBuiltinShippingProviders()`)
- **Saját futárszolgálat díja adminból**: a fix díjas szállítás díját eddig csak `.env`-ből
  lehetett állítani — most a beállítóoldalon, ingyenes-szállítási értékhatárral együtt.
  A saját díjazású módok listája egy helyen: `WebshopCommerceService::MANUALLY_PRICED_SHIPPING_METHODS`
- **„Saját futárszolgálat" felirat** a fix díjas módnál — eddig maga is „Házhoz szállítás"
  volt, így a pénztárban a csoportnév alatt még egyszer ugyanaz állt
- **Alapértelmezett szállítási mód**: a csoportok sorrendjét követi (házhoz szállítás →
  csomagpont → személyes átvétel); eddig a providerek regisztrációs sorrendje döntött,
  és a személyes átvétel volt előre kiválasztva

### Pénztár
- **Összegző**: `col-lg-6` a `col-6` helyett — mobilon is fél szélességű volt
- **Rádiógombok igazítása**: a core `top: 0`-ja 3,5 px-rel a szöveg fölé tette a jelölőt;
  a csomag stíluslapja visszaadja a Bootstrap `0.25rem`-jét (a jelölőnégyzetekkel azonosan)

### Kategórialap
- **Szűrő nélküli kategória**: ha nincs megjeleníthető szűrő, a bal oldali oszlop elmarad,
  a lista teljes szélességű, xl-en 4 termék fér egy sorba (`col-xl-3`). A döntés közös
  forrásból jön: `WebshopProductFilterService::getVisibleFilterGroups()` / `hasVisibleFilters()`
- **Mobil „Szűrés" gomb**: `@isset` helyett `@if` — a `false` értéket is igaznak vette,
  és szűrő nélküli kategórián üres panelt nyitott

## [1.1.9] - 2026-09-18
### Admin javítások (a vegyiáru-bemutató feltöltése közben derültek ki)
- **Kategória listakép**: a képmetszővel vágott listakép eddig NYERSEN mentődött
  (~1000×750 px, ~1 MB PNG egy 400×300-as kártyához) — most a
  `webshop.category_list_image_crop_sizes` célméretére méretezve, webp-ként
  (`ImageService::saveCustomImage`), a normál és a széles változat is
- **Variációk szerkesztője**: a „Kapcsolódó termékek" feltételén belül ült, így
  kikapcsolt kapcsolódó termékeknél a variációkat sem lehetett kezelni — a két
  oszlop mostantól egymástól független
- **Új termék oldal**: a „Leírás" mező `js-tinymce` osztályú volt, de a szerkesztő
  csak az edit oldalon töltődött be — itt sima szövegdoboz maradt

### Site
- **Szűrők**: a szűrőpanel csak azokat az értékeket mutatja, amelyek a kategória
  legalább egy AKTÍV termékén szerepelnek (eddig a tulajdonság-csoport összes
  értéke látszott, pl. a Mosószereknél „Spray" és „WC" — ezekre mindig 0 találat
  jött); a bejelölt érték mindig látszik, az üres csoport kimarad
- **Variációk doboz a termékoldalon**: csak akkor jelenik meg, ha a terméken kívül legalább
  egy AKTÍV változat is van — a lista a jelenlegi terméket mindig tartalmazza, ezért eddig a
  variáció nélküli termékeken is ott volt egy egyelemű „Variációk" doboz
- **Szám-tulajdonság mértékegysége**: „30 adag" a „30adag" helyett — közös
  `WebshopPropertyCategory::formatNumberValue()` (nem törhető szóköz, a % és a °
  szóköz nélkül); termékkártya, táblázatos lista, összehasonlítás, termékoldal

### A kimaradt magyar azonosítók átnevezése
- az 1.1.8 „egész csomagos" átnevezéséből kimaradt ~75 azonosító angolra írva:
  nyitóoldal-blokkok (`hexSzin` → `hexColor`, `intLista` → `intList`, `$blokk`,
  `$idk`, `$adminMod`, …), kategóriamenü-fa (`fabaRendez` → `buildTree`,
  `$szuloId`, `$letezoIdk`, …), kereső (`$kifejezes`, `$minta`, `$osszesTalalat`),
  kosár (`$kertOsszesen`, `$engedett`), kupon (`$osztaly`, `$kod`),
  service provider (`$wsMenuSzuro`), valamint a JS-ek: `webshop-search.js`,
  `webshop-category-menu.js`, `webshop-site.js` és a nyitóoldal-szerkesztő, a
  beállítások, a pénztár és a fizetési eredmény oldal inline scriptjei
- tokenizáló alapú csere: kommentek, felületi szövegek és API-kulcsok (pl.
  `{ code: … }`, `obj.status_label`) változatlanok
- élőben ellenőrizve: fejléc-kereső, kategóriamenü (asztali panel + mobil fiók),
  nyitóoldal-szerkesztő (termékkereső, kategória hozzáadása, mentés — a bannerképek
  megmaradnak), kosár (készlethiány-üzenet), kupon aktiválás, 31 rendelés
  címblokkja

## [1.1.8] - 2026-09-11
### Minden azonosító angolra
- a magyar nevű PHP változók, metódusok és tömbkulcsok angolra íródtak át az
  egész csomagban; a KOMMENTEK maradtak magyarul
- érintett többek között a `WebshopStockService` teljes API-ja
  (`kezelesAktiv` → `managementEnabled`, `levon` → `reserve`,
  `visszair` → `restore`, `kosarEllenorzes` → `checkCart`, …), a
  `WebshopOrder::priceBreakdown()` tömbkulcsai
  (`tetelek/szallitas/utanvet/kedvezmeny/egyeb` → `items/shipping/cod/discount/other`)
  és a `WebshopInvoiceRequestFactory` `EXTRA_LINES` kulcsai
  (`forras` → `source`, `elojel` → `sign`)
- a `priceBreakdown()` mind a NÉGY fogyasztója (admin rendelés-szerkesztő,
  rendelés-részletek, visszaigazoló e-mail, pénztári összesítő) együtt módosult;
  mind a 31 meglévő rendelésre ellenőrizve, hogy a bontás továbbra is pontosan
  kiadja a végösszeget, és hogy a számla tételei is

### Javítás: callbackként átadott függvénynév az átnevezésnél
- a kuponaktiváló gomb eseménykezelője a függvényt REFERENCIAKÉNT kapja
  (`on('click', wsApplyCoupon)`), nem hívásként — az átnevezés első köre ezt
  kihagyta, így a gomb egy már nem létező függvényre mutatott, és a kupon némán
  nem aktiválódott
- élőben ellenőrizve: a kupon aktiválódik, a kedvezmény és a fizetendő is frissül

## [1.1.7] - 2026-09-10
### Készletkezelés (a beállítás eddig nem csinált semmit)
- új `WebshopStockService`: a készlet KÉT kapcsolón múlik – a bolt szintű
  `product_stock_enabled` és a terméken lévő `stock_enabled` –, és mindkettőnek
  állnia kell, különben a termék korlátlanul rendelhető
- a levonás a rendelés LEADÁSAKOR történik, a rendelést létrehozó tranzakción
  belül, `SELECT ... FOR UPDATE` sorzárolással: két egyidejű vásárló közül a
  második már a csökkentett készletet látja
- új `stock_applied` oszlop a rendelésen: enélkül egy kétszer lemondott rendelés
  kétszer adná vissza ugyanazokat a darabokat
- a törölt / meghiúsult rendelés készlete visszakerül a raktárba, a
  visszaállítotté újra lefoglalódik – ezt MINDHÁROM státuszt író végpont
  elvégzi: a szerkesztő űrlap, a lista gyors legördülője és a
  teljesítés-kapcsoló is
- kosárba tételkor a kért mennyiség a készlethez vágódik (elutasítás helyett),
  a vásárló pedig megkapja az okát: „Készlethiány miatt csak N db került a
  kosárba."
- a pénztár a rendelés létrehozása ELŐTT ellenőrzi a kosarat, hogy a vásárló
  érthető hibaüzenetet kapjon, ne egy visszagörgetett tranzakciót
- terméklapon készlet-jelzés (Raktáron / Utolsó N db / Elfogyott), a mennyiség
  legördülő a készletig megy, elfogyott terméknél a gomb tiltott
- a terméklista kártyáin ugyanez: „Utolsó N db" jelzés és tiltott gomb

### Variációk a terméklistán
- ha a variációk össze vannak vonva, a listába a csoportból csak a képviselő
  kerül – de a kártyán ott a „N változat" jelzés, hogy a vásárló tudjon a
  többiről (új `variationRepresentative()` scope + `withCount`)
- a hasonló termékek közül kiesik a saját variációcsoport
- a terméklap variációs blokkja a TELJES csoportot mutatja, a jelenlegi
  terméket is – eddig a vásárló nem látta, melyik változatot nézi éppen

### Másodlagos galéria: oldal széles, görgethető szalag
- a kártyába zárt, hatosával tördelt bélyegkép-rács helyett a lap teljes
  szélességét kitöltő, vízszintesen görgethető galéria (a projekt saját
  `.scroll-container` mintája, nyilakkal)
- a csempe mérete fix, a kép `object-fit: contain`-nel ül bele: a lusta
  betöltés így nem tudja 0 szélesre ejteni a szalagot, a nyilak pontosan egy
  képet léptetnek, és semmi nincs levágva
- a NAGY kép megy ki (1000 px), nem a 150 px-es bélyegkép – ekkora
  megjelenítésnél az utóbbi láthatóan pixeles lenne

### Az extra galéria címe átírható, a szekciónak nincs függőleges térköze
- új beállítás: „Az extra galéria címe" (Webshop beállítások → Extra látvány
  galéria alatt)
- a cím `h2`, középre rendezve jelenik meg a képsáv fölött
- üresen hagyva NEM csak a szöveg marad el, hanem a konténere is: egy üres
  címsor a saját alsó margójával és a konténer belső térközével ugyanúgy hézagot
  hagyna a képsáv fölött, csak épp láthatatlanul
- a szekció `py-0 my-0` utility osztályokat visel: a képsáv körül nincs saját
  függőleges térköz, a szomszédos blokkok adják a ritmust
- a SCSS-ből kikerült a szekció margin-szabálya: a utility osztályok
  !important-ja úgyis felülírta volna, tehát néma halott kód lett volna
### Rövid leírás a terméklapon
- az adminban kitölthető `short_desc` eddig SEHOL nem jelent meg a boltban,
  tehát írás-only mező volt
- mostantól a tulajdonságok FÖLÖTT jelenik meg, saját „Rövid leírás" cím alatt
- a „Terméklistán rövid leírás a tulajdonságok helyett" kapcsoló felirata
  egyértelműsítve: az a LISTA kártyáira vonatkozik, nem a terméklapra

### Javítás: kikapcsolt tulajdonság még látszott a terméklista kártyáin
- a terméklapi aktív-szűrés (szűrt eager load) nem ért el a kártyáig: az a nézet
  saját, szűretlen lekérdezéssel dolgozott, így a kikapcsolt tulajdonság-kategória
  és a kikapcsolt ÉRTÉK is megjelent
- a kártya mostantól ugyanazt a feltételt használja, mint a terméklap, és
  kategóriánként egy helyett EGY lekérdezéssel dolgozik (a listában kártyánként
  hívódik, ott az N+1 gyorsan összeadódik)

### Javítás: a kosár némán utasított el
- a kosárba-tétel JS-ében az `if (res.success)` ágnak nem volt `else` párja: ha a
  szerver elutasította a kérést, semmi nem történt – a vásárló kattintott, és nem
  tudta meg, miért nem került be semmi
- a válasz mostantól `level` mezőt is hordoz (siker / figyelmeztetés / hiba), mert
  három eset van, nem kettő: a kérés SIKERES lehet úgy is, hogy közben a
  mennyiséget a készlethez vágtuk
- a mennyiség-vágásról szóló figyelmeztetés a kapcsolódó termékek modalja MELLETT
  is megjelenik; eddig a modal elnyelte

### Javítás: a pénztárban a mennyiség mező a kért, nem a beállított darabszámot mutatta
- a JS optimistán beírta a kattintott értéket, és sosem korrigálta a szerver
  válaszából: 5 db-os készletnél a mező 7-et mutatott, miközben az összeg 5 db-ról
  szólt
- a szerver visszaadja a ténylegesen beállított mennyiséget, a mező arra áll be,
  és a vásárló megkapja az okát is
### Javítás: a kategórialap terméklistája üresen maradt
- a `product-card.blade.php`-ban egy egysoros `@php(...)` ELŐBB állt, mint egy
  `@php ... @endphp` blokk. A Blade a blokkokat a fordítás legelején, egy
  nem-mohó regexszel emeli ki, ami nem különbözteti meg a kettőt: a köztük lévő
  EGÉSZ szakaszt PHP-kódnak vette, a benne lévő `@if/@endif` párok le sem
  fordultak, a nézet pedig „unexpected endif"-fel elszállt
- a lista AJAX-szal töltődik, ezért a hiba csak egy örökké pörgő töltőjelként
  látszott
- a fájlban mostantól egyetlen `@php` stílus van, így a csapda nem térhet vissza

### Javítás: a pénztárban a mennyiség módosítása kitörölte a kitöltött űrlapot
- a mennyiség-módosítás újratöltötte az oldalt, tehát a vevő minden beírt adata
  elveszett; mostantól a DOM frissül, a kupon pedig újraszámolódik

### Javítás: a szűrés utáni Vissza gomb
- a kezdő betöltés `pushState` helyett `replaceState`-tel megy, így nem jön
  létre felesleges második history-bejegyzés ugyanarra az állapotra – eddig a
  Vissza gomb először „nem csinált semmit"

### További javítások a tesztjelentés alapján
- inaktivált tulajdonság nem jelenik meg többé az éles terméklapon
- a Vélemények fülnek van GOMBJA (darabszám-jelzéssel); a tartalma eddig is
  kirenderelődött, de semmi nem tudta aktiválni
- rejtett árnál nem marad üres, helyet foglaló `<div>` a kártyán
- a kapcsolódó kategóriák blokk a kategórialap alján, érthető beállítás-felirat
- a CRM azonosító mező felirata megmondja, mire való
- a galéria húzogatásához: a hiányzó CSRF meta miatt MINDEN admin AJAX POST
  419-cel szállt el; a JS mostantól az űrlap `_token` mezőjéből is kiolvassa,
  a rács rendezése pedig `intersect` toleranciával, containment nélkül megy

## [1.1.6] - 2026-09-07
### Javítás: friss adatbázison hibára futott a migráció
- a `2026_09_04_WEBSHOP_add_design_to_home_blocks` fájlnév ÁBÉCÉBEN megelőzte a
  táblát létrehozó `..._create_home_blocks_table`-t, ezért az ALTER futott előbb:
  `relation "public.webshop_home_blocks" does not exist`
- meglévő adatbázison ez észrevétlen maradt, mert ott a tábla már létezett
- a fájl dátuma 2026_09_05-re módosult; a migráció idempotens, ezért a már
  migrált adatbázisokon ártalmatlanul újrafut


## [1.4.0] - 2026-09-07
### Egyedi, több szintű kategória menüsor
- új beállítás: `category_custom_menu_enabled` (csak többszintes kategóriarendszerrel)
- új szerkesztő: Webshop extra beállítások → Kategória menüsor – a teljes fa
  kategóriánkénti AJAX kapcsolóval; a MEGLÉVŐ `show_in_sticky_header` oszlopot írja,
  új DB oszlop NEM kellett
- asztali nézet: lenyíló, teljes szélességű panel a mélyebb szintekkel
- mobil nézet: két kompakt gomb (Szűrés + Kategóriák), a kategóriák bal oldalt
  kicsúszó fiókban, collapse-os listával – nem görgetősávon
- a váltás a régi sáv és az új menü között a `sticky-categories.blade.php`-ban van,
  a 8 include-helyet nem kellett hozzáérni

### Javítás: a kategória-lenyíló szűretlen gyerekei
- a `stickyCategories` composer az `active()` és `stickyHeader()` szűrést csak a
  gyökér szintre alkalmazta; egy inaktív vagy a menüből kikapcsolt alkategória is
  megjelent a lenyílóban. A gyerek szintek is megkapják a szűrést és a rendezést.

## [1.3.1] - 2026-09-07
### A fejléc-kereső stílusa és scriptje a csomag assetjeibe került
- a `<style>` a `webshop-site.scss`-be (+ a fordított `.css`-be), a `<script>` egy
  új `webshop-search.js`-be – a blade már csak a markupot tartalmazza
- külön JS fájl, mert a `webshop-site.js` nem minden webshop-oldalon töltődik be
  (a rendelés-visszaigazolón és a fizetési eredmény oldalon nem), a kereső viszont
  ott is megjelenik

### Javítás: a csomag webshop-site.css elavult volt a saját .scss-éhez képest
- 21 sornyi terméklap-szabály (`.ws-product-card-title.sec-title`,
  `.ws-product-card-sec-title`, a táblázatos nézet `a.sec-title` szabályai és egy
  magasság) hiányzott a csomagba commitolt fordított CSS-ből
- emiatt egy `vendor:publish --tag=webshop-assets-css --force` VISSZALÉPTETTE volna
  a befogadó projekt terméklapjait; újrafordítva

## [1.3.0] - 2026-09-07
### A számla tételei kiadják a rendelés végösszegét
- a számlára felkerül a SZÁLLÍTÁSI DÍJ és az UTÁNVÉT-FELÁR is, nem csak a
  terméksorok – eddig a számla kevesebbről szólt, mint amit a vevő fizetett
- tételenként kikapcsolható és átnevezhető (Webshop beállítások → Számla tételei),
  mert van bolt, ahol ezeket kézzel viszik fel a számlázó programban
- ÚJ beállítás: a számla áfakulcsa (`invoice_vat_key`, alap 27%), ami MINDEN
  tételre vonatkozik – alanyi adómentes bolt így az egész számlát AAM-re állítja
- csak a felkínált kulcsok menthetők: a Számlázz.hu a nem numerikus kulcsot
  némán 0% áfának veszi, egy elgépelt "27%" 0 forint áfát adna
- megszűnt a `$item->vat_rate` olvasása: ilyen oszlop SOHA nem létezett a
  webshop_order_items táblában, tehát a soronkénti áfa néma 27%-ra esett vissza
- a payload `gross_total` mezője a ténylegesen elküldött tételek összege, nem a
  rendelés végösszege

### Új: cod_fee oszlop a rendelésen
- az utánvét-felárat eddig csak beleszámoltuk a végösszegbe, de nem tároltuk,
  így a rendelés utólag nem volt tételesen visszabontható
- nullable: a régi rendeléseknél a maradékos levezetés marad érvényben

### WebshopOrder::priceBreakdown() – egyetlen forrás
- a rendelés adatlapja, az admin rendeléslap, a visszaigazoló e-mail és a számla
  is ebből dolgozik; korábban ugyanaz a képlet három blade-ben volt lemásolva
- mindhárom felület megkapta a hiányzó "Utánvét díja" sort is

## [1.2.0] - 2026-09-04
### Szabadszavas fejléc-kereső
- `site_header_search_enabled` beállítás, önhordó nézetek (nincs asset publish)
- `GET /webshop/kereses`: min. 3 karakter, max. 5 találat, kikapcsolva 404
- a `%` és `_` escape-elve megy a LIKE-ba

### Kupon bekötés (weboldalnet/commerce-coupons)
- `coupons_enabled` beállítás, `WebshopCouponService` híd, pénztári beváltó doboz
- `webshop_orders`: `coupon_id`, `coupon_code`, `discount_amount`, `coupon_data`
- a session CSAK a kódot tárolja; az összeg minden megjelenítéskor újraszámolódik
- a `store()` a rendelés létrehozása előtt újraértékeli a kupont

### Javítás: hiányzó CSRF token az admin AJAX hívásokban
- a `webshop-admin.js` a `<meta name="csrf-token">` hiányában immár bármelyik form
  rejtett `_token` mezőjéből veszi a tokent
- enélkül MINDEN `WebshopAdmin` AJAX POST (aktív kapcsoló, sorrendezés, galéria
  feltöltés) némán 419-et kapott, a felhasználó csak „Hiba történt"-et látott

### Javítás: a fizetendő bontása nem adta ki a végösszeget
- a rendelés adatlapja, az admin rendeléslap és a visszaigazoló e-mail mostantól
  tételesen mutatja a szállítási díjat és a kuponkedvezményt is
- a számlára a kuponkedvezmény külön, negatív tételként kerül fel

## [1.0.0] - 2026-01-06
### Alap teszt - Commit #2

## [1.0.1] - 2026-01-06
### Fájlok feltöltésének tesztelése