<?php

namespace Weboldalnet\WebshopAiDefault\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;

/** A rendelés státusza megváltozott (2026-11-27), bárhonnan: admin, fizetés, ütemezett lemondás. */
class WebshopOrderStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly WebshopOrder $order,
        public readonly ?string $from,
        public readonly string $to,
    ) {
    }
}
