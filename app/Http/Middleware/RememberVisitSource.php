<?php

namespace Weboldalnet\WebshopAiDefault\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Support\WebshopVisitSource;

/**
 * A vásárló érkezési forrása a munkamenetbe, ha még nincs benne (2026-11-27). Új core-ban a látogatásnapló már az
 * első oldalnál elteszi; ez a régebbi klónok tartaléka, hogy a rendelés forrása ott se maradjon üres.
 */
class RememberVisitSource
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && !$request->ajax()) {
            try {
                WebshopVisitSource::remember($request);
            } catch (\Throwable $e) {
                // az analitika sosem akaszthatja meg a webshop kiszolgálását
                report($e);
            }
        }

        return $next($request);
    }
}
