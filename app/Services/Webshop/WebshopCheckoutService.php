<?php

namespace Weboldalnet\WebshopAiDefault\Services\Webshop;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Weboldalnet\WebshopAiDefault\Events\WebshopOrderCreated;
use Weboldalnet\WebshopAiDefault\Extensions\WebshopRules;
use Weboldalnet\WebshopAiDefault\Mail\WebshopAdminOrderMail;
use Weboldalnet\WebshopAiDefault\Mail\WebshopOrderMail;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrderItem;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopCouponService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopStockService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;
use Weboldalnet\WebshopAiDefault\Support\WebshopVisitSource;

class WebshopCheckoutService
{
    /** Az utánvétes fizetési mód kódja */
    const PAYMENT_METHOD_COD = 'cod';

    /**
     * Rendelés-visszaigazoló levél a vásárlónak — PONTOSAN EGYSZER.
     *
     * Utánvétnél és átutalásnál a pénztár küldi a rendelés leadásakor. Online fizetésnél
     * (Barion, SimplePay, Stripe) a pénztár a fizetési oldalra irányít, ott még nincs mit
     * visszaigazolni: a levelet a sikeres fizetés eseménye küldi (HandlePaymentSucceeded).
     * A visszahívás (IPN) és a visszatérő oldal lekérdezése egyszerre is kiválthatja az
     * eseményt, ezért a küldést a `confirmation_mail_sent_at` atomi lefoglalása őrzi.
     *
     * A levélhiba nem akaszthatja meg sem a pénztárt, sem a fizetési visszahívást: csak
     * naplózunk, és a foglalást feloldjuk, hogy egy későbbi esemény újra próbálhassa.
     */
    public static function sendConfirmationMail(WebshopOrder $order): void
    {
        if (!$order->customer_email) {
            return;
        }

        // A migráció futása előtt is működjön (régi séma): ilyenkor őr nélkül küld, mint eddig.
        $guarded = WebshopConnection::schema()->hasColumn($order->getTable(), 'confirmation_mail_sent_at');

        if ($guarded) {
            $claimed = WebshopOrder::whereKey($order->id)
                ->whereNull('confirmation_mail_sent_at')
                ->update(['confirmation_mail_sent_at' => now()]);

            if (!$claimed) {
                return;
            }
        }

        try {
            // a rendelés nyelvén (fizetési visszahívásból is, ahol nincs kérés-nyelv)
            \Weboldalnet\WebshopAiDefault\Support\WebshopOrderLocale::mail($order->customer_email, new WebshopOrderMail($order), \Weboldalnet\WebshopAiDefault\Support\WebshopOrderLocale::of($order));
        } catch (\Throwable $e) {
            Log::error('Rendelés visszaigazoló email hiba: ' . $e->getMessage(), ['order_id' => $order->id]);

            if ($guarded) {
                WebshopOrder::whereKey($order->id)->update(['confirmation_mail_sent_at' => null]);
            }

            return;
        }

        // Értesítés az adminnak (2026-11-27): ugyanakkor és ugyanúgy egyszer, mint a vásárló visszaigazolása
        if ($recipients = WebshopAdminOrderMail::recipients()) {
            try {
                Mail::to($recipients)->locale(config('app.locale', 'hu'))->send(new WebshopAdminOrderMail($order));
            } catch (\Throwable $e) {
                Log::error('Admin rendelés-értesítő hiba: ' . $e->getMessage(), ['order_id' => $order->id]);
            }
        }
    }

    /**
     * Feldolgozza a checkout adatokat, létrehozza a rendelést és elindítja a payment flow-t.
     *
     * @return array ['order' => WebshopOrder, 'commerceResult' => array]
     */
    public function process(array $data, array $cartItems): array
    {
        $result = WebshopConnection::db()->transaction(function () use ($data, $cartItems) {
            // Az összegeket a szerver számolja (sosem kliensből): lent, a WebshopTotalsService-szel
            $billingData = null;
            if (WebshopSettingsService::getBool('site_checkout_billing_enabled')) {
                if (!empty($data['billing_same_as_shipping'])) {
                    $billingData = [
                        'name' => $data['name'],
                        'zip' => $data['shipping']['zip'] ?? null,
                        'city' => $data['shipping']['city'] ?? null,
                        'address' => $data['shipping']['address'] ?? null,
                    ];
                } else {
                    $billingData = $data['billing'] ?? null;
                }
            }

            // Checkout mód meghatározása
            $checkoutMode = WebshopSettingsService::get('site_checkout_mode', 'order');
            $isQuoteMode = $checkoutMode === WebshopOrder::TYPE_QUOTE;

            // Fizetési mód
            $paymentMethod = $isQuoteMode ? null : ($data['payment_method'] ?? null);

            // Szállítási mód
            $shippingMethod = $data['shipping_method'] ?? null;

            // Csomagpontos szállításnál a kiválasztott átvevőpont címe a kézbesítési cím.
            // A választó külön névtérben küldi az adatokat, hogy ne ütközzön a
            // vásárló saját szállítási címével.
            $shippingData = $data['shipping'] ?? null;
            $parcelShopCode = config('commerce-gls.parcel_shop_code');
            if ($parcelShopCode && $shippingMethod === $parcelShopCode && !empty($shippingData['parcel_shop_id'])) {
                $shippingData = [
                    'parcel_shop_id' => $shippingData['parcel_shop_id'],
                    'parcel_shop_name' => $shippingData['parcel_shop_name'] ?? null,
                    'name' => $shippingData['parcel_shop_name'] ?? ($data['name'] ?? null),
                    'zip' => $shippingData['parcel_shop_zip'] ?? null,
                    'city' => $shippingData['parcel_shop_city'] ?? null,
                    'address' => $shippingData['parcel_shop_address'] ?? null,
                    'country' => $shippingData['parcel_shop_country'] ?? 'HU',
                ];
            }

            // Kezdeti státuszok
            if ($isQuoteMode) {
                $initialPaymentStatus = WebshopOrder::PAYMENT_STATUS_UNPAID;
                $initialInvoiceStatus = WebshopOrder::INVOICE_STATUS_NOT_REQUIRED;
                $initialShippingStatus = WebshopOrder::SHIPPING_STATUS_NOT_REQUIRED;
            } else {
                $initialPaymentStatus = WebshopOrder::PAYMENT_STATUS_UNPAID;
                $initialInvoiceStatus = WebshopOrder::INVOICE_STATUS_NOT_REQUIRED;
                $initialShippingStatus = $shippingMethod ? WebshopOrder::SHIPPING_STATUS_PENDING : WebshopOrder::SHIPPING_STATUS_NOT_REQUIRED;
            }

            /*
               Az összesítő EGY helyen számol (WebshopTotalsService, 2026-11-27): szállítási díj a providertől,
               utánvét-felár a beállításból, kuponkedvezmény, a projekt és a modulok módosító sorai, végül a fizetési
               mód kedvezménye / felára. A pénztár összesítője (AJAX) ugyanezt a hívást használja, így a vásárlónak
               kiírt és a ténylegesen felszámított összeg nem térhet el.

               A kuponkedvezmény a TERMÉKEKRE vonatkozik, a szállítási díjat és az utánvét-felárat nem csökkenti;
               a kupon modul garantálja, hogy nem nagyobb az érintett termékösszegnél.
            */
            $couponResult = WebshopCouponService::currentResult();
            $totals = WebshopTotalsService::forCart($cartItems, $shippingMethod, $paymentMethod, $couponResult, is_array($shippingData) ? $shippingData : null);
            $shippingCost = $totals['shipping'];
            $codFee = WebshopTotalsService::amountOf($totals, WebshopTotalsService::LINE_COD);
            $couponDiscount = -WebshopTotalsService::amountOf($totals, WebshopTotalsService::LINE_COUPON);
            $totalPrice = $totals['total'];

            $order = WebshopOrder::create([
                'order_number' => $this->generateOrderNumber(),
                'status' => WebshopOrder::STATUS_PENDING,
                'type' => $checkoutMode,
                'customer_name' => $data['name'],
                'customer_email' => $data['email'],
                'customer_phone' => $data['phone'] ?? null,
                'customer_company' => $data['company'] ?? null,
                'customer_tax_number' => $data['tax_number'] ?? null,
                // Vásárlói fiók (commerce-users): a controller tölti ki a bejelentkezett vásárlóból,
                // a beküldött űrlapból sosem (lásd WebshopCheckoutController::store)
                'commerce_user_id' => $data['commerce_user_id'] ?? null,
                // A modellen 'array' cast van, tehát tömbként adjuk át (a json_encode dupla kódolást okozna).
                'billing_data' => $billingData ?: null,
                'shipping_data' => $shippingData,
                'total_price' => $totalPrice,
                'shipping_cost' => $shippingCost,
                // Az utánvét-felárat is eltároljuk, nem csak beleszámoljuk a végösszegbe:
                // enélkül a rendelés utólag nem bontható tételekre (számla, adatlap).
                'cod_fee' => $codFee,
                'currency' => 'HUF',
                // A pénztár nyelve: ezen a nyelven megy a levél, a számla és a fizetési oldal. Régi sémánál
                // (a migráció előtt) kimarad, hogy a rendelés akkor is létrejöjjön.
                ...(WebshopConnection::schema()->hasColumn('public.webshop_orders', 'locale') ? ['locale' => app()->getLocale()] : []),
                // Honnan érkezett a vásárló (a munkamenet első érkezése) — a statisztikához; régi sémánál üres
                ...WebshopVisitSource::orderAttributes(),
                // A szállításon, utánvéten és kuponon túli módosító sorok (pl. kártyás −5%); régi sémánál kimarad
                ...(WebshopOrder::supportsAdjustments() ? ['adjustments' => WebshopTotalsService::extraLines($totals) ?: null] : []),
                // A szabályok és modulok adata (pl. az átvétel helye és ideje); régi sémánál kimarad
                ...(WebshopOrder::supportsExtraData() ? ['extra_data' => WebshopRules::orderExtraData($data, $cartItems) ?: null] : []),
                'note' => $data['note'] ?? null,
                // A pénztárban kitöltött kérdőív kérdés-válasz párjai
                'qa_data' => WebshopCheckoutQaService::buildOrderQaData($data),

                // A kupon adatait LEMÁSOLJUK a rendeléshez: a kupon később
                // átszerkeszthető vagy törölhető, a rendeléshez viszont annak
                // kell tartoznia, ami a leadás pillanatában érvényes volt.
                'coupon_id' => $couponDiscount > 0 ? ($couponResult['coupon_id'] ?? null) : null,
                'coupon_code' => $couponDiscount > 0 ? ($couponResult['coupon_code'] ?? null) : null,
                'discount_amount' => $couponDiscount,
                'coupon_data' => $couponDiscount > 0 ? $couponResult : null,
                'is_completed' => false,
                'payment_method' => $paymentMethod,
                'payment_status' => $initialPaymentStatus,
                'invoice_status' => $initialInvoiceStatus,
                'shipping_method' => $shippingMethod,
                'shipping_status' => $initialShippingStatus,
            ]);

            foreach ($cartItems as $item) {
                WebshopOrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'total_price' => $item['quantity'] * $item['price'],
                    // A rendeléskori súly rögzítése (a futárszolgálati címkéhez kell)
                    'weight' => $item['weight'] ?? null,
                    // A soronkénti termékmezők pillanatképe (pl. felirat a tortára); régi sémánál kimarad
                    ...(!empty($item['options']) && WebshopOrderItem::supportsOptions() ? ['options' => $item['options']] : []),
                    // A tétel áfakulcsa a leadáskor (a termékéé, különben a bolt alapértéke); régi sémánál kimarad
                    ...(WebshopOrderItem::supportsVatKey() ? ['vat_key' => WebshopOrderItem::vatKeyFor($item['product_id'] ?? null)] : []),
                ]);
            }

            /*
               Készlet levonása – MÉG a tranzakción belül, sorzárolással.

               Itt, és nem a fizetés után: utánvétnél és előre utalásnál nincs
               fizetési lépés, tehát a készlet sosem fogyna. Ha időközben elfogyott,
               a szolgáltatás kivételt dob, és a teljes tranzakció visszagörgetésre
               kerül – a rendelés sem jön létre, a vásárló érthető üzenetet kap.
            */
            $order->load('items');

            // A szabályok és modulok foglalása a tranzakcióban (pl. átvételi nap kapacitása, zárolással). Egy
            // WebshopCheckoutException a teljes rendelést visszagörgeti, és a vásárló az üzenetét látja.
            WebshopRules::onOrderCreating($order, $data, $cartItems);

            WebshopStockService::reserve($order);

            // Commerce-core flow indítása ajánlatkérési módban nem szükséges
            if ($isQuoteMode || !$paymentMethod) {
                return ['order' => $order, 'commerceResult' => null];
            }

            // Payment flow indítása
            $order->load('items');
            $commerceResult = WebshopCommerceService::processOrderPayment($order);

            // Payment státusz frissítése az eredmény alapján
            $paymentStatus = $commerceResult['paymentStatus'] ?? WebshopOrder::PAYMENT_STATUS_PENDING;
            $orderStatus = $commerceResult['success']
                ? ($commerceResult['orderStatusSuggestion'] ?? WebshopOrder::STATUS_PROCESSING)
                : WebshopOrder::STATUS_PENDING;

            $updateData = [
                'payment_status' => $paymentStatus,
                'status' => $orderStatus,
            ];
            if (!empty($commerceResult['transactionId'])) {
                $updateData['commerce_payment_transaction_id'] = $commerceResult['transactionId'];
            }
            $order->update($updateData);
            $order->refresh();

            return ['order' => $order, 'commerceResult' => $commerceResult];
        });

        // a tranzakció lezárása után: a projekt és a modulok figyelhetik (CRM, saját értesítés)
        event(new WebshopOrderCreated($result['order']->loadMissing('items')));

        return $result;
    }

    private function generateOrderNumber(): string
    {
        $prefix = date('Ymd');
        $random = strtoupper(Str::random(4));
        $number = $prefix . '-' . $random;

        // Ellenőrizzük az egyediséget
        while (WebshopOrder::where('order_number', $number)->exists()) {
            $random = strtoupper(Str::random(4));
            $number = $prefix . '-' . $random;
        }

        return $number;
    }
}
