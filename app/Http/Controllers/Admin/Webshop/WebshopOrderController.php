<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Admin\Webshop;

use App\Http\Controllers\Admin\AdminExtendedController;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrderItem;
use Weboldalnet\WebshopAiDefault\Jobs\Commerce\CreateInvoiceForOrder;
use Weboldalnet\WebshopAiDefault\Jobs\Commerce\CreateShipmentForOrder;
use Weboldalnet\WebshopAiDefault\Services\Webshop\Commerce\WebshopCommerceService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

class WebshopOrderController extends AdminExtendedController
{
    public function create()
    {
        $products = WebshopProduct::active()->orderBy('name')->get();
        $pricesVisible = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('site_product_prices_visible', true);
        return view('admin.webshop.orders.create', compact('products', 'pricesVisible'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(WebshopOrder::STATUSES)),
            'type' => 'required|in:' . implode(',', array_keys(WebshopOrder::TYPES)),
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_company' => 'nullable|string|max:255',
            'customer_tax_number' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            // modell-osztállyal: a validátor így a termék saját (közös) kapcsolatán ellenőriz, nem a kérés nyelvi DB-jén
            'items.*.product_id' => ['required', \Illuminate\Validation\Rule::exists(WebshopProduct::class, 'id')],
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        return WebshopConnection::db()->transaction(function () use ($request) {
            $totalPrice = 0;
            $orderItemsData = [];

            foreach ($request->input('items') as $itemData) {
                $product = WebshopProduct::findOrFail($itemData['product_id']);
                $price = ($product->sellingPrice() ?? 0);
                $quantity = (int)$itemData['quantity'];
                $lineTotal = $price * $quantity;
                $totalPrice += $lineTotal;

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'total_price' => $lineTotal,
                    // a tétel áfakulcsa, mint a pénztári rendelésnél (régi sémánál kimarad)
                    ...(WebshopOrderItem::supportsVatKey() ? ['vat_key' => WebshopOrderItem::vatKeyFor($product->id)] : []),
                ];
            }

            $orderNumber = $this->generateOrderNumber();
            $isCompleted = $request->has('is_completed') || $request->input('status') === WebshopOrder::STATUS_COMPLETED;

            $order = WebshopOrder::create([
                'order_number' => $orderNumber,
                'status' => $request->input('status'),
                'type' => $request->input('type'),
                'customer_name' => $request->input('customer_name'),
                'customer_email' => $request->input('customer_email'),
                'customer_phone' => $request->input('customer_phone'),
                'customer_company' => $request->input('customer_company'),
                'customer_tax_number' => $request->input('customer_tax_number'),
                // A modellen 'array' cast van, tehát tömbként adjuk át (a json_encode dupla kódolást okozna).
                'billing_data' => $request->has('billing') ? $request->input('billing') : null,
                'shipping_data' => $request->has('shipping') ? $request->input('shipping') : null,
                'total_price' => $totalPrice,
                'currency' => 'HUF',
                'is_completed' => $isCompleted,
                'completed_at' => $isCompleted ? now() : null,
                'admin_note' => $request->input('admin_note'),
                'note' => $request->input('note'),
            ]);

            foreach ($orderItemsData as $itemData) {
                $itemData['order_id'] = $order->id;
                WebshopOrderItem::create($itemData);
            }

            return redirect()->route('admin.webshop.orders.index')->with('success', 'Rendelés sikeresen létrehozva.');
        });
    }

    private function generateOrderNumber(): string
    {
        $prefix = date('Ymd');
        $random = strtoupper(Str::random(4));
        $number = $prefix . '-' . $random;

        while (WebshopOrder::where('order_number', $number)->exists()) {
            $random = strtoupper(Str::random(4));
            $number = $prefix . '-' . $random;
        }

        return $number;
    }

    public function index(Request $request)
    {
        $query = WebshopOrder::with(['invoiceDocument'])->orderBy('created_at', 'desc');
        if ($request->filled('search')) $query->search($request->input('search'));
        if ($request->filled('status')) $query->byStatus($request->input('status'));
        if ($request->filled('is_completed') && $request->input('is_completed') !== '') $query->completed($request->input('is_completed'));
        if ($request->filled('date_from')) $query->where('created_at', '>=', $request->input('date_from'));
        if ($request->filled('date_to')) $query->where('created_at', '<=', $request->input('date_to') . ' 23:59:59');

        $pricesVisible = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('site_product_prices_visible', true);
        $paymentOptionsEnabled = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('site_checkout_payment_options_enabled', false);
        $shippingOptionsEnabled = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('site_checkout_shipping_options_enabled', false);
        // A számlázás főkapcsolója dönt (Webshop beállítások → Számlázás),
        // nem egy konkrét számlázó csomag saját kapcsolója.
        $invoicingEnabled = WebshopCommerceService::isInvoicingEnabled();

        $paymentMethodLabels = WebshopCommerceService::getAllPaymentMethodLabels();
        $shippingMethodLabels = WebshopCommerceService::getAllShippingMethodLabels();
        $paymentStatusLabels = WebshopCommerceService::getAllPaymentStatusLabels();
        $shippingStatusLabels = WebshopCommerceService::getAllShippingStatusLabels();

        return view('admin.webshop.orders.index', [
            'orders' => $query->get(),
            'pricesVisible' => $pricesVisible,
            'paymentOptionsEnabled' => $paymentOptionsEnabled,
            'shippingOptionsEnabled' => $shippingOptionsEnabled,
            'invoicingEnabled' => $invoicingEnabled,
            'paymentMethodLabels' => $paymentMethodLabels,
            'shippingMethodLabels' => $shippingMethodLabels,
            'paymentStatusLabels' => $paymentStatusLabels,
            'shippingStatusLabels' => $shippingStatusLabels,
        ]);
    }

    public function details(WebshopOrder $order)
    {
        $order->load('items');
        $pricesVisible = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('site_product_prices_visible', true);

        $billingData = $order->getBillingDataArray() ?: null;
        $shippingData = $order->getShippingDataArray() ?: null;

        $html = view('admin.webshop.orders.partials.order-details-content', [
            'order' => $order,
            'pricesVisible' => $pricesVisible,
            'billingData' => $billingData,
            'shippingData' => $shippingData,
        ])->render();

        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }

    public function edit(WebshopOrder $order)
    {
        $order->load('items');
        $pricesVisible = \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::getBool('site_product_prices_visible', true);
        $billingData = $order->getBillingDataArray() ?: null;
        $shippingData = $order->getShippingDataArray() ?: null;

        // Számlázás: főkapcsoló + a kiválasztott integráció neve (a megerősítő
        // szövegben is ez jelenik meg, nem bedrótozott csomagnév).
        $invoicingEnabled = WebshopCommerceService::isInvoicingEnabled();
        $invoiceProvider = WebshopCommerceService::getInvoiceProviderMeta();

        return view('admin.webshop.orders.edit', compact(
            'order', 'pricesVisible', 'billingData', 'shippingData',
            'invoicingEnabled', 'invoiceProvider'
        ));
    }

    public function update(Request $request, WebshopOrder $order)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(WebshopOrder::STATUSES)),
            'type' => 'required|in:' . implode(',', array_keys(WebshopOrder::TYPES)),
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_company' => 'nullable|string|max:255',
            'customer_tax_number' => 'nullable|string|max:20',
            'admin_note' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        $data = $request->only([
            'status', 'type', 'customer_name', 'customer_email', 'customer_phone',
            'customer_company', 'customer_tax_number', 'admin_note', 'note'
        ]);

        // Számlázási és szállítási adatok ('array' cast, tehát tömbként megy be)
        if ($request->has('billing')) {
            $data['billing_data'] = $request->input('billing');
        }
        if ($request->has('shipping')) {
            $data['shipping_data'] = $request->input('shipping');
        }

        $isCompleted = $request->has('is_completed') || $request->input('status') === WebshopOrder::STATUS_COMPLETED;
        $data['is_completed'] = $isCompleted;

        if ($isCompleted && !$order->is_completed) {
            $data['completed_at'] = now();
        } elseif (!$isCompleted) {
            $data['completed_at'] = null;
        }

        $order->update($data);

        $stockError = $this->syncStock($order);

        if ($stockError !== null) {
            return redirect()->route('admin.webshop.orders.edit', $order)
                ->with('error', 'A rendelés státusza módosult, de a készlet nem volt levonható: ' . $stockError);
        }

        return redirect()->route('admin.webshop.orders.edit', $order)->with('success', 'Rendelés sikeresen frissítve.');
    }

    /**
     * A készlet hozzáigazítása a rendelés AKTUÁLIS státuszához.
     *
     * Törölt/meghiúsult rendelés darabjai visszakerülnek a raktárba, minden más
     * státuszban pedig le vannak foglalva. A stock_applied jelző miatt egyik
     * irány sem futhat le kétszer, tehát a metódus tetszőlegesen sokszor
     * meghívható – ezért hívja MINDEN olyan végpont, ami státuszt ír:
     * a teljes szerkesztő űrlap, a lista gyors legördülője és a
     * teljesítés-kapcsoló is.
     *
     * @return string|null hibaüzenet, ha a visszafoglalás nem fért bele a
     *                     készletbe; egyébként null
     */
    private function syncStock(WebshopOrder $order): ?string
    {
        $order->load('items');

        if (in_array($order->status, [WebshopOrder::STATUS_CANCELLED, WebshopOrder::STATUS_FAILED], true)) {
            WebshopStockService::restore($order);

            return null;
        }

        if ($order->stock_applied) {
            return null;
        }

        try {
            WebshopConnection::db()->transaction(fn() => WebshopStockService::reserve($order));
        } catch (\RuntimeException $exception) {
            return $exception->getMessage();
        }

        return null;
    }

    public function destroy(WebshopOrder $order)
    {
        // A törölt rendelés darabjai visszakerülnek a raktárba
        $order->load('items');
        WebshopStockService::restore($order);

        $order->delete();
        return redirect()->route('admin.webshop.orders.index')->with('success', 'Rendelés sikeresen törölve.');
    }

    public function updateStatus(Request $request, WebshopOrder $order)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(WebshopOrder::STATUSES)),
            'admin_note' => 'nullable|string'
        ]);

        $data = $request->only(['status', 'admin_note']);

        // Ha a státusz completed, akkor legyen is_completed = true, egyébként false
        if ($data['status'] === WebshopOrder::STATUS_COMPLETED) {
            $data['is_completed'] = true;
            if (!$order->is_completed) {
                $data['completed_at'] = now();
            }
        } else {
            $data['is_completed'] = false;
            $data['completed_at'] = null;
        }

        $order->update($data);

        /*
           A készletet ITT is szinkronizálni kell, nem csak a teljes szerkesztő
           űrlapon: a rendeléslista gyors státusz-legördülője ugyanúgy tud
           lemondani egy rendelést, és az így felszabaduló darabokat ugyanúgy
           vissza kell adni a raktárnak.
        */
        $stockError = $this->syncStock($order);

        return response()->json([
            'success' => true,
            'message' => $stockError === null
                ? 'Rendelés státusza sikeresen módosítva.'
                : 'A státusz módosult, de a készlet nem volt levonható: ' . $stockError,
        ]);
    }

    public function toggleCompleted(Request $request)
    {
        $order = WebshopOrder::findOrFail($request->input('id'));
        $isCompleted = $request->input('is_completed') === 'true' || $request->input('is_completed') === true;

        $order->is_completed = $isCompleted;
        $order->completed_at = $isCompleted ? now() : null;

        // Státusz frissítése is
        if ($isCompleted) {
            $order->status = WebshopOrder::STATUS_COMPLETED;
        } else {
            // Ha visszavonják, legyen feldolgozás alatt
            $order->status = WebshopOrder::STATUS_PROCESSING;
        }

        $order->save();

        // A teljesítés-kapcsoló is átírja a státuszt, tehát a készletre is hat
        $stockError = $this->syncStock($order);

        return response()->json([
            'success' => true,
            'message' => $stockError === null
                ? 'Rendelés státusza és teljesítése frissítve.'
                : 'A státusz frissült, de a készlet nem volt levonható: ' . $stockError,
        ]);
    }

    /**
     * Admin: manuálisan fizetettre állítja a rendelést (pl. banki átutalásnál).
     */
    public function markPaid(WebshopOrder $order)
    {
        if ($order->isPaid()) {
            return redirect()->route('admin.webshop.orders.edit', $order)->with('info', 'A rendelés már fizetett.');
        }

        WebshopConnection::db()->transaction(function () use ($order) {
            $order->markPaid();
            $order->update(['status' => WebshopOrder::STATUS_PROCESSING]);
        });

        return redirect()->route('admin.webshop.orders.edit', $order)->with('success', 'Rendelés manuálisan fizetettre állítva.');
    }

    /**
     * Admin: számlakészítés indítása egy rendeléshez.
     */
    public function createInvoice(WebshopOrder $order)
    {
        if (!WebshopCommerceService::isInvoicingEnabled()) {
            return redirect()->route('admin.webshop.orders.edit', $order)
                ->with('error', 'A számlázás nincs bekapcsolva a webshop beállításokban.');
        }

        if ($order->isInvoiced()) {
            return redirect()->route('admin.webshop.orders.edit', $order)->with('info', 'A rendeléshez már van számla.');
        }

        try {
            $order->markInvoicePending();
            dispatch(new CreateInvoiceForOrder($order->id));
            return redirect()->route('admin.webshop.orders.edit', $order)->with('success', 'Számlakészítés elindítva.');
        } catch (\Throwable $e) {
            Log::error('Admin createInvoice hiba: ' . $e->getMessage(), ['order_id' => $order->id]);
            return redirect()->route('admin.webshop.orders.edit', $order)->with('error', 'Hiba a számlakészítés indításakor: ' . $e->getMessage());
        }
    }

    /**
     * Admin: szállítmány létrehozása indítása egy rendeléshez.
     */
    public function createShipment(WebshopOrder $order)
    {
        if ($order->isShipped()) {
            return redirect()->route('admin.webshop.orders.edit', $order)->with('info', 'A rendeléshez már van szállítmány.');
        }

        try {
            $order->markShippingPending();
            dispatch(new CreateShipmentForOrder($order->id));
            return redirect()->route('admin.webshop.orders.edit', $order)->with('success', 'Szállítmány létrehozása elindítva.');
        } catch (\Throwable $e) {
            Log::error('Admin createShipment hiba: ' . $e->getMessage(), ['order_id' => $order->id]);
            return redirect()->route('admin.webshop.orders.edit', $order)->with('error', 'Hiba a szállítmány indításakor: ' . $e->getMessage());
        }
    }
}
