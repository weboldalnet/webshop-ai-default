<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Site\Webshop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Extensions\WebshopRules;
use Weboldalnet\WebshopAiDefault\Helpers\WebshopUrl;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopCartService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopCouponService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopLineFieldService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;

class WebshopCartController extends Controller
{
    public function add(Request $request)
    {
        $productId = (int) $request->input('product_id');
        $quantity = (int) $request->input('quantity', 1);
        $showRelatedModal = $request->input('show_related_modal') === '1' || $request->input('show_related_modal') === true;
        $fieldInput = (array) $request->input('line_options', []);

        // Soronkénti termékmezők (2026-11-27): hiányzó kötelező vagy hibás értéknél a termék nem kerül kosárba, és
        // a vásárló mezőnként látja, mit kell javítania (a termékkártya ilyenkor a termékoldalra visz).
        $fieldProduct = WebshopProduct::active()->find($productId);
        $fields = WebshopLineFieldService::normalize($fieldProduct, $fieldInput);
        $fieldErrors = $fields['errors'];
        if ($fieldErrors) {
            // Termékoldali kérés: a webshop-site.js `line_fields_page=1`-et küld, ha a lapon ott vannak a termékmezők.
            // A kitöltött mezők önmagukban nem jelzik ezt: választás nélkül (csak rádió/jelölő) a line_options üres, és
            // eddig a szerver kártyás kérésnek vette — ugyanarra a termékoldalra irányított, a hiba nem látszott.
            $fromProductPage = $fieldInput || $request->boolean('line_fields_page');

            return response()->json([
                'success' => false,
                'level' => 'error',
                'message' => $fromProductPage ? reset($fieldErrors) : __('webshop::cart.line_fields.choose_on_product_page'),
                'field_errors' => $fieldErrors,
                // termékkártyáról (mezők nélkül) a termékoldalra visz, ahol a mezők kitölthetők — a projektek saját
                // kártyáin is, mert a gombjuk ugyanezt a végpontot hívja
                'redirect_url' => $fromProductPage ? null : WebshopUrl::product($fieldProduct),
                'count' => WebshopCartService::getCount(),
                'total' => WebshopCartService::getTotal(),
            ]);
        }

        // A projekt szabályai (WebshopRule::validateCartLine), pl. egy termékből legfeljebb N db rendelésenként
        $ruleError = $fieldProduct ? WebshopRules::cartLineError($fieldProduct, $quantity, $fields['options'], WebshopCartService::getContent()) : null;
        if ($ruleError !== null) {
            return response()->json([
                'success' => false,
                'level' => 'error',
                'message' => $ruleError,
                'count' => WebshopCartService::getCount(),
                'total' => WebshopCartService::getTotal(),
            ]);
        }

        // A szolgáltatás a készlethez vágja a mennyiséget, és a ténylegesen
        // betett darabszámot adja vissza – ha kevesebb, a vásárlót tájékoztatjuk.
        $addedQuantity = WebshopCartService::add($productId, $quantity, $fieldInput);

        $relatedWith = ['category'];
        if (WebshopSettingsService::getBool('admin_product_label_assignment_enabled')) {
            $relatedWith[] = 'label';
        }

        $product = WebshopProduct::with(['relatedProducts' => fn($q) => $q->active()->with($relatedWith)])->find($productId);
        $relatedHtml = '';
        if ($showRelatedModal && WebshopSettingsService::getBool('site_related_products_modal_enabled') && $product && $product->relatedProducts->isNotEmpty()) {
            $relatedHtml = view('site.webshop.modals.related-products', [
                'product' => $product,
                'relatedProductsGrouped' => $product->relatedProducts->groupBy('category_id'),
                'ws' => WebshopSettingsService::all()
            ])->render();
        }

        $message = __('webshop::cart.messages.added');
        $level = 'success';

        if ($addedQuantity <= 0) {
            $message = __('webshop::cart.messages.out_of_stock');
            $level = 'error';
        } elseif ($addedQuantity < $quantity) {
            $message = trans_choice('webshop::cart.messages.added_partial', $addedQuantity);
            $level = 'warning';
        }

        /*
           A `level` azért kell külön a `success` mellé, mert három eset van, nem
           kettő: a kérés SIKERES lehet úgy is, hogy közben a mennyiséget a
           készlethez vágtuk. Ezt a vásárlónak látnia kell, de nem hibaként.
        */
        return response()->json([
            'success' => $addedQuantity > 0,
            'level' => $level,
            'message' => $message,
            'count' => WebshopCartService::getCount(),
            'total' => WebshopCartService::getTotal(),
            'related_html' => $relatedHtml,
            'has_related_products' => !empty($relatedHtml),
        ]);
    }

    /**
     * Kosároldal (2026-11-27, Dr. Juice DJ 8; site_cart_page_enabled): a pénztár előtti áttekintés — mennyiség, törlés,
     * összeg, tovább a pénztárba. Kikapcsolva 404 (a mini kosár ilyenkor egyenesen a pénztárba visz).
     */
    public function index()
    {
        if (!WebshopSettingsService::getBool('site_cart_page_enabled')) {
            abort(404);
        }

        return view('site.webshop.cart.index', [
            'items' => WebshopCartService::getContent(),
            'total' => WebshopCartService::getTotal(),
        ]);
    }

    public function dropdown()
    {
        return response()->json([
            'success' => true,
            'html' => view('site.webshop.cart.dropdown', [
                'items' => WebshopCartService::getContent(),
                'total' => WebshopCartService::getTotal()
            ])->render(),
            'count' => WebshopCartService::getCount()
        ]);
    }

    public function update(Request $request)
    {
        $lineKey = $this->lineKey($request);
        $quantity = (int) $request->input('quantity');

        // A szolgáltatás a készlethez vágja a mennyiséget, és a ténylegesen
        // beállított darabszámot adja vissza – a böngészőnek EZT kell mutatnia,
        // nem azt, amit a vásárló kért.
        $appliedQuantity = WebshopCartService::update($lineKey, $quantity);

        /*
           A válasz mindent visszaad, ami a pénztári összesítő JS-ből való
           frissítéséhez kell. Korábban a böngésző egyszerűen újratöltötte az
           oldalt mennyiség-változtatáskor, ami a pénztáron KITÖRÖLTE a már
           kitöltött űrlapot (név, e-mail, cím, megjegyzés, kérdőív, pipák).

           A kupon kedvezményét is ÚJRASZÁMOLJUK: az a kosár tartalmától függ,
           tehát egy mennyiség-változtatás után elavulna. Az összeget továbbra is
           kizárólag a szerver számolja, a böngésző csak megjeleníti.
        */
        $lineTotal = null;
        foreach (WebshopCartService::getContent() as $rowKey => $item) {
            if ((string) $rowKey === (string) $lineKey) {
                $lineTotal = (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0);
                break;
            }
        }

        $couponResult = WebshopCouponService::currentResult();

        return response()->json([
            'success' => true,
            'quantity' => $appliedQuantity,
            'level' => $appliedQuantity < $quantity ? 'warning' : 'success',
            'message' => $appliedQuantity < $quantity
                ? __('webshop::cart.messages.update_partial', ['count' => $appliedQuantity])
                : null,
            'count' => WebshopCartService::getCount(),
            'total' => WebshopCartService::getTotal(),
            'item_total' => $lineTotal,
            'coupon' => [
                'discount' => ($couponResult && $couponResult['success']) ? (float) $couponResult['discount'] : 0,
                'code' => ($couponResult && $couponResult['success']) ? $couponResult['coupon_code'] : null,
                // Ha a kosár változása miatt a kupon érvénytelenné vált, a
                // vásárlónak látnia kell, miért tűnt el a kedvezmény.
                'message' => ($couponResult && !$couponResult['success']) ? $couponResult['message'] : null,
            ],
        ]);
    }

    public function remove(Request $request)
    {
        WebshopCartService::remove($this->lineKey($request));

        return response()->json([
            'success' => true,
            'count' => WebshopCartService::getCount(),
            'total' => WebshopCartService::getTotal(),
        ]);
    }

    /**
     * A kosársor kulcsa. Az új JS `line_key`-t küld; a régi (és a projektek saját) szkriptjei `product_id`-t — mezők
     * nélküli sornál a kettő ugyanaz, a nézetek `data-id`-je pedig mindig a sor kulcsa.
     */
    private function lineKey(Request $request): int|string
    {
        $key = (string) $request->input('line_key', $request->input('product_id', ''));

        return ctype_digit($key) ? (int) $key : $key;
    }
}
