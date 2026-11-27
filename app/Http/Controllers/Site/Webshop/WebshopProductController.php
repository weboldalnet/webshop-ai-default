<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Site\Webshop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Helpers\WebshopUrl;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Models\WebshopTranslation;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopTranslationService;

class WebshopProductController extends Controller
{
    /** A találati lista ennyi terméket mutat; efölött csak a darabszámot írjuk ki */
    const SEARCH_LIMIT = 5;

    /** Ennél rövidebb kifejezésre nem keresünk (a kliens is ezt figyeli) */
    const SEARCH_MIN_LENGTH = 3;

    /**
     * Szabadszavas termékkeresés a fejléc keresőjéhez.
     *
     * RENDERELT HTML-t ad vissza, nem JSON-t: a találati lista ugyanazokat a
     * blade-részleteket használhatja, mint az oldal többi része, és a kliensnek
     * nem kell markupot építenie.
     *
     * A kapcsoló kikapcsolt állapotában 404: enélkül a végpont akkor is
     * kereshető maradna, ha a funkció ki van kapcsolva.
     */
    public function search(Request $request)
    {
        if (!WebshopSettingsService::getBool('site_header_search_enabled')) {
            abort(404);
        }

        $searchTerm = trim((string) $request->input('q', ''));

        // DJ 7 (2026-11-27): a fejléc-kereső Enterje — nem AJAX-kérés — teljes találati oldalt kap (site_search_page_enabled)
        if (!$request->ajax() && WebshopSettingsService::getBool('site_search_page_enabled')) {
            return $this->searchPage($request, $searchTerm);
        }

        if (mb_strlen($searchTerm) < self::SEARCH_MIN_LENGTH) {
            return response('');
        }

        $query = $this->searchQuery($searchTerm);

        $totalCount = (clone $query)->count();

        $products = $query->orderBy('sort_order')->orderBy('id')
            ->limit(self::SEARCH_LIMIT)
            ->get();

        return view('site.webshop.partials.search-results', [
            'searchValue' => $searchTerm,
            'products' => $products,
            'resultCount' => $totalCount,
        ])->render();
    }

    /** A kereső lekérdezése (a lenyíló és a teljes találati oldal közös feltétele). */
    private function searchQuery(string $searchTerm)
    {
        // ILIKE: a Postgres kis-nagybetű független illesztése.
        // A minta-karaktereket escape-eljük, különben a beírt % vagy _ jel
        // mindenre illeszkedne (a % "bármi", a _ "egy tetszőleges karakter").
        $escapeCharacters = '%_' . chr(92);
        $pattern = '%' . addcslashes($searchTerm, $escapeCharacters) . '%';

        $siteLocale = WebshopTranslationService::siteLocale();

        return WebshopProduct::active()
            ->with('category')
            ->where(function ($q) use ($pattern, $siteLocale) {
                $q->where('name', 'ilike', $pattern)
                    ->orWhere('secondary_name', 'ilike', $pattern)
                    ->orWhere('sku', 'ilike', $pattern)
                    ->orWhere('short_desc', 'ilike', $pattern);

                // nem alapnyelven a lefordított név és leírás is találat
                if ($siteLocale !== null) {
                    $q->orWhereIn('id', WebshopTranslation::query()
                        ->select('record_id')
                        ->where('type', WebshopProduct::TRANSLATION_TYPE)
                        ->where('locale', $siteLocale)
                        ->whereIn('field', ['name', 'secondary_name', 'short_desc'])
                        ->where('value', 'ilike', $pattern));
                }
            });
    }

    /** Teljes találati oldal (DJ 7): kártyás lista, 30 termék oldalanként, sima lapozó-linkekkel. */
    private function searchPage(Request $request, string $searchTerm)
    {
        $tooShort = mb_strlen($searchTerm) < self::SEARCH_MIN_LENGTH;
        $products = $tooShort
            ? null
            : $this->searchQuery($searchTerm)
                ->when(WebshopSettingsService::getBool('admin_product_label_assignment_enabled'), fn ($q) => $q->with('label'))
                ->orderBy('sort_order')->orderBy('id')
                ->paginate(30)->withQueryString();

        return view('site.webshop.search.index', [
            'searchValue' => $searchTerm,
            'products' => $products,
            'tooShort' => $tooShort,
            'minLength' => self::SEARCH_MIN_LENGTH,
        ]);
    }

    /**
     * Termékoldal nem alapnyelven (/en/webshop/product/{slug}): a slug a fordítástáblából, hiányában az eredeti.
     * Az eredeti slugról — ha a terméknek van nyelvi slugja — 301 a nyelvire, hogy nyelvenként egy címe legyen.
     */
    public function showLocalized(string $productSlug)
    {
        $locale = WebshopUrl::urlLocale();
        $id = WebshopTranslationService::recordIdBySlug(WebshopProduct::TRANSLATION_TYPE, $locale, $productSlug);
        $product = $id
            ? WebshopProduct::query()->find($id)
            : WebshopProduct::query()->where('slug', $productSlug)->first();

        if (!$product) abort(404);

        if (!$id && $product->translated('slug', $locale) !== $productSlug) {
            return redirect()->to(WebshopUrl::product($product, $locale), 301);
        }

        return $this->show($product);
    }

    public function show(WebshopProduct $product)
    {
        if (!$product->is_active) abort(404);

        // „fordítatlan termék rejtve” beállításnál a nyelvi oldala sincs meg
        if (!WebshopTranslationService::isVisibleInLocale($product, WebshopUrl::urlLocale())) abort(404);

        /*
           A tulajdonságokat SZŰRVE töltjük be. Enélkül egy adminban inaktivált
           tulajdonság (vagy tulajdonság-kategória) továbbra is megjelent az éles
           termékoldalon: a mentett kapcsolósor ugyanis megmarad, csak a választható
           listából tűnik el. A vásárló így nem létező jellemzőt látott.
        */
        $relations = [
            'category',
            'relatedProducts',
            'variations',
            'productProperties' => function ($query) {
                $query->whereHas('propertyCategory', fn($q) => $q->where('is_active', true))
                    ->where(function ($q) {
                        // Vagy egy AKTÍV tulajdonságra mutat, vagy szám értéket hordoz
                        $q->whereHas('property', fn($p) => $p->where('is_active', true))
                            ->orWhereNull('property_id');
                    });
            },
            'productProperties.property' => fn($query) => $query->where('is_active', true),
            'productProperties.propertyCategory',
        ];
        
        if (WebshopSettingsService::getBool('product_extra_gallery_enabled')) {
            $relations[] = 'defaultGalleryImages';
            $relations[] = 'secondaryGalleryImages';
        } else {
            $relations[] = 'defaultGalleryImages';
        }

        if (WebshopSettingsService::getBool('product_document_upload_enabled')) {
            $relations['productDocuments'] = function($q) {
                $q->where('is_active', true)->orderBy('sort_order');
            };
        }

        if (WebshopSettingsService::getBool('admin_product_label_assignment_enabled')) {
            $relations[] = 'label';
        }

        $product->load($relations);

        /*
           A "Hasonló termékek" közül KI kell zárni a saját variációit: azok
           ugyanannak a terméknek a változatai, és a termékoldalon már ott vannak
           a Variációk blokkban. Korábban ide is beestek, mert csak a saját ID-t
           zártuk ki, a kategória viszont ugyanaz.
        */
        $ownVariationGroup = $product->variations()->pluck('webshop_products.id')->push($product->id)->all();

        $similarQuery = WebshopProduct::active()
            ->where('category_id', $product->category_id)
            ->whereNotIn('id', $ownVariationGroup)
            ->limit(8);

        if (WebshopSettingsService::getBool('admin_product_label_assignment_enabled')) {
            $similarQuery->with('label');
        }

        $similarProducts = $similarQuery->get();

        /*
           HB 8 (2026-11-27): ha a saját kategóriában négynél kevesebb hasonló termék van (kis alkategória), a sor a
           szülő kategória ágából, majd a gyökérkategória ágából egészül ki — így egy egytermékes alkategória
           termékoldalán sem marad üresen a blokk. A saját kategória termékei maradnak elöl.
        */
        if ($similarProducts->count() < 4 && $product->category) {
            $similarProducts = $this->fillSimilarProducts($product->category, $similarProducts, $ownVariationGroup);
        }

        return view('site.webshop.products.show', [
            'product' => $product,
            'similarProducts' => $similarProducts,
            'isProductPage' => true,
        ]);
    }

    /**
     * A hasonló termékek kiegészítése négyig (legfeljebb nyolcig): a szülő kategória ága, utána a gyökérkategória ága;
     * a már listázott és a saját variációcsoport termékei kimaradnak.
     */
    private function fillSimilarProducts(\Weboldalnet\WebshopAiDefault\Models\WebshopCategory $category, $similarProducts, array $exclude)
    {
        $scopes = [];
        if ($category->parent) {
            $scopes[] = $category->parent;
        }
        $root = $category;
        for ($depth = 0; $root->parent && $depth < 10; $depth++) {
            $root = $root->parent;
        }
        if ($root->id !== $category->id && (!$category->parent || $root->id !== $category->parent->id)) {
            $scopes[] = $root;
        }

        $exclude = array_merge($exclude, $similarProducts->pluck('id')->all());
        foreach ($scopes as $scope) {
            $more = WebshopProduct::active()
                ->whereIn('category_id', \Weboldalnet\WebshopAiDefault\Catalog\WebshopCategoryListing::subtreeIds($scope))
                ->whereNotIn('id', $exclude)
                ->orderBy('sort_order')->orderBy('id')
                ->limit(8 - $similarProducts->count())
                ->when(WebshopSettingsService::getBool('admin_product_label_assignment_enabled'), fn ($q) => $q->with('label'))
                ->get();
            $similarProducts = $similarProducts->concat($more)->values();
            $exclude = array_merge($exclude, $more->pluck('id')->all());
            if ($similarProducts->count() >= 4) {
                break;
            }
        }

        return $similarProducts;
    }
}
