<?php

namespace Weboldalnet\WebshopAiDefault\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A kosár tartalma megváltozott (2026-11-27): hozzáadás, mennyiségváltás, törlés. A kosár ürítése nem küldi. */
class WebshopCartUpdated
{
    use Dispatchable;

    /** @param array $cart a kosár sorai (WebshopCartService::getContent() alakban) */
    public function __construct(public readonly array $cart)
    {
    }
}
