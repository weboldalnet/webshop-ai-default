<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Site\Webshop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalog;
use Weboldalnet\WebshopAiDefault\Catalog\WebshopCategoryListing;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopHomeBlockService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopProductFilterService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

class WebshopCategoryController extends Controller
{
    use Concerns\ParsesBeautyUrl;

    public function index()
    {
        /*
            Ha be van kapcsolva az egyedi nyitóoldal ÉS van legalább egy aktív
            blokkja, azt mutatjuk a kategórialista helyett. Az "aktív blokk"
            feltétel szándékos: bekapcsolt, de üres nyitóoldal esetén üres lapot
            adnánk vissza, ami rosszabb, mint a kategórialista.
        */
        if (WebshopHomeBlockService::isHomePageActive()) {
            return view('site.webshop.home.index', [
                'blocks' => WebshopHomeBlockService::hydrateForSite(),
                'h1' => WebshopSettingsService::get('site_home_page_h1') ?: null,
                'metaTitle' => WebshopSettingsService::get('site_home_page_meta_title')
                    ?: __('webshop::catalog.index.meta_title'),
                'metaDescription' => WebshopSettingsService::get('site_home_page_meta_description') ?: null,
            ]);
        }

        $categories = WebshopCategory::active()->topLevel()->ordered()->get();
        return view('site.webshop.categories.index', compact('categories'));
    }

    public function show(Request $request, $categorySlug)
    {
        [$slug, $filters] = $this->parseBeautyUrl($categorySlug, $request);
        $category = $this->resolveCategory($slug);

        if (!$category->is_active) abort(404);

        $request->merge($filters);

        $children = $category->children()->active()->ordered()->get();

        // HB 5: bekapcsolt kapcsolóval a szülő kategória is terméklista (a leszármazottak termékeivel), fölötte az alkategóriák
        if ($children->isNotEmpty() && !WebshopCategoryListing::enabled()) {
            return view('site.webshop.categories.index', [
                'categories' => $children,
                'parentCategory' => $category
            ]);
        }

        // Ha a kategóriában egyetlen megjeleníthető szűrő sincs, a bal oldali oszlop
        // üres dobozként éktelenkedne – ilyenkor elhagyjuk, és a terméklista kapja
        // meg a teljes sorszélességet (lásd show.blade.php és product-list.blade.php).
        $filterGroups = WebshopProductFilterService::getVisibleFilterGroups($category);
        $hasFilters = count($filterGroups) > 0 || count(WebshopCatalog::filters($category)) > 0;

        return view('site.webshop.categories.show', [
            'category' => $category,
            'visibleFilterBtn' => $hasFilters,
            'wsFilterGroups' => $filterGroups,
            'wsHasFilters' => $hasFilters,
            'wsSubcategories' => $children,
        ]);
    }

    public function products(Request $request, $categorySlug)
    {
        [$slug, $filters] = $this->parseBeautyUrl($categorySlug, $request);
        $category = $this->resolveCategory($slug);
        $request->merge($filters);

        $query = WebshopCategoryListing::productQuery($category)->active();

        /*
           Variációk összevonása: egy variációcsoportból csak a képviselő kerül a
           listába, mert a többi ugyanannak a terméknek a változata (szín, méret) –
           külön kártyaként csak duplikátumnak látszana. A kártyán jelezzük, hány
           változat tartozik hozzá, hogy a vásárló tudjon róluk.
        */
        if (WebshopSettingsService::getBool('product_variations_enabled')
            && WebshopSettingsService::getBool('site_product_list_group_variations', true)) {
            $query->variationRepresentative()->withCount('variations');
        }

        if (WebshopSettingsService::getBool('admin_product_label_assignment_enabled')) {
            $query->with('label');
        }

        $filterService = new WebshopProductFilterService();
        $query = $filterService->filter($query, $request->all(), $category);

        $perPage = $request->input('per_page', 30);
        $products = $query->paginate($perPage);

        $viewMode = $request->input('view_mode', WebshopSettingsService::get('site_product_list_default_view', 'card'));
        $ws = WebshopSettingsService::all();

        return response()->json([
            'success' => true,
            // A kártya-szélességhez a lista is tudni akarja, van-e szűrő-oszlop:
            // nélküle xl-en négy termék fér ki egy sorba.
            'html' => view('site.webshop.categories.partials.product-list', [
                'products' => $products,
                'viewMode' => $viewMode,
                'ws' => $ws,
                'wsHasFilters' => WebshopProductFilterService::hasVisibleFilters($category),
            ])->render(),
            'pagination' => view('site.webshop.categories.partials.pagination', compact('products'))->render(),
        ]);
    }

    private function resolveCategory($slug)
    {
        return (new WebshopCategory())->resolveRouteBinding($slug);
    }
}
