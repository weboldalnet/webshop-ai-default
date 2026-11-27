<?php

namespace Weboldalnet\WebshopAiDefault\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Support\WebshopShopMode;

/**
 * Bemutató módban (HB 3) a kosár, a pénztár, az összehasonlítás, a fiók és a kupon webshop-útvonalai 404-et adnak. A `web` csoport végén fut (a csomag szolgáltatója jegyzi be), így minden webshop-útvonalra.
 */
class ShowcaseGate
{
    public function handle(Request $request, Closure $next)
    {
        if (WebshopShopMode::isBlockedRoute($request->route()?->getName()) && WebshopShopMode::showcase()) {
            abort(404);
        }

        return $next($request);
    }
}
