<?php

namespace Weboldalnet\WebshopAiDefault\Exceptions;

use RuntimeException;

/**
 * A vásárlónak szóló pénztári hiba (2026-11-27): a rendelés tranzakciója visszagörgetődik, a pénztár pedig az
 * üzenetet a megadott mezőnél mutatja (pl. „Ez a nap időközben betelt.” az átvételi napnál). Szabályból
 * (WebshopRule::onOrderCreating) vagy modulból dobható; minden más kivétel továbbra is az általános hibaüzenetet adja.
 */
class WebshopCheckoutException extends RuntimeException
{
    public function __construct(string $message, private readonly string $field = 'cart')
    {
        parent::__construct($message);
    }

    public function field(): string
    {
        return $this->field;
    }
}
