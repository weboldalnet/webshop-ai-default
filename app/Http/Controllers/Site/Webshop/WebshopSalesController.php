<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Site\Webshop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalog;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Models\WebshopPropertyCategory;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopProductFilterService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * Akciós termékek oldala (2026-11-27, Herbatár HB 7): minden hirdethető akcióban lévő termék egy listán, a
 * kategóriaoldal szűrőivel (a termékeken előforduló tulajdonságok, ár) és rendezéseivel. Kapcsoló:
 * `site_sales_page_enabled`; kikapcsolva az oldal 404. Cím: /webshop/akciok (angolul /en/webshop/sales), szép URL-lel
 * (/webshop/akciok;sort-price_asc;page-2), ahogy a kategóriaoldal.
 */
class WebshopSalesController extends Controller
{
    use Concerns\ParsesBeautyUrl;

    public function show(Request $request, ?string $beauty = null)
    {
        $this->ensureEnabled();
        [, $filters] = $this->parseBeautyUrl('sales' . ($beauty ?? ''), $request);
        $request->merge($filters);

        $filterGroups = $this->filterGroups();
        $hasFilters = count($filterGroups) > 0 || count(WebshopCatalog::listingFilters()) > 0;

        return view('site.webshop.sales.index', [
            'wsFilterGroups' => $filterGroups,
            'wsHasFilters' => $hasFilters,
            'wsProductCount' => $this->listQuery()->count(),
        ]);
    }

    public function products(Request $request)
    {
        $this->ensureEnabled();

        $query = $this->listQuery();
        if ($this->groupsVariations()) {
            $query->withCount('variations');
        }
        if (WebshopSettingsService::getBool('admin_product_label_assignment_enabled')) {
            $query->with('label');
        }

        $query = (new WebshopProductFilterService())->filter($query, $request->all());
        // a választó 30 / 60 / 90-et kínál; a kérés ne kérhessen tetszőleges darabszámot
        $products = $query->paginate(min(max((int) $request->input('per_page', 30), 1), 90));

        $viewMode = $request->input('view_mode', WebshopSettingsService::get('site_product_list_default_view', 'card'));
        $hasFilters = count($this->filterGroups()) > 0 || count(WebshopCatalog::listingFilters()) > 0;

        return response()->json([
            'success' => true,
            'html' => view('site.webshop.categories.partials.product-list', [
                'products' => $products,
                'viewMode' => $viewMode,
                'ws' => WebshopSettingsService::all(),
                'wsHasFilters' => $hasFilters,
                'wsEmptyText' => __('webshop::catalog.sales.empty'),
            ])->render(),
            'pagination' => view('site.webshop.categories.partials.pagination', compact('products'))->render(),
        ]);
    }

    /**
     * A lista termékei a szűrők előtt: összevont variációknál csoportonként egy, az akciós tagok közül választott
     * képviselő (a darabszám is ebből, hogy egyezzen a kártyák számával).
     */
    private function listQuery()
    {
        return $this->baseQuery()->when($this->groupsVariations(), fn ($query) => $query->variationRepresentative(true));
    }

    private function groupsVariations(): bool
    {
        return WebshopSettingsService::getBool('product_variations_enabled')
            && WebshopSettingsService::getBool('site_product_list_group_variations', true);
    }

    /** Aktív, hirdethető akcióban lévő termékek (a variáció-összevonás és a szűrők előtt). */
    private function baseQuery()
    {
        return WebshopProduct::query()->active()->onSale();
    }

    /** A szűrhető tulajdonságcsoportok: amelyeknek van értéke legalább egy akciós terméken. */
    private function filterGroups(): array
    {
        return WebshopProductFilterService::visibleFilterGroupsFor(
            $this->baseQuery()->select('webshop_products.id'),
            WebshopPropertyCategory::query()->where('filter_enabled', true)->where('is_active', true)->orderBy('sort_order')->get()
        );
    }

    private function ensureEnabled(): void
    {
        if (!WebshopSettingsService::getBool('site_sales_page_enabled')) {
            abort(404);
        }
    }
}
