<?php

namespace Weboldalnet\WebshopAiDefault\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;

/**
 * Új rendelés jött létre a pénztárból (2026-11-27), a tranzakció lezárása UTÁN — a tételekkel együtt betöltve.
 * Projekt és modul figyelheti (pl. saját értesítés, CRM-be küldés); a rendelést itt már nem lehet visszavonni.
 */
class WebshopOrderCreated
{
    use Dispatchable;

    public function __construct(public readonly WebshopOrder $order)
    {
    }
}
