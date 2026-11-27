<?php

namespace Weboldalnet\WebshopAiDefault\Extensions;

use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;

/**
 * A webshop-szabályok nyilvántartása és futtatása (2026-11-27). A csomag a megfelelő pontokon ezt hívja, a projekt a
 * `config/webshop.php` › `rules` listájával vagy `WebshopRules::register()`-rel jegyzi be a saját szabályait.
 */
class WebshopRules
{
    /** @var array<int, class-string<WebshopRule>|WebshopRule> */
    private static array $registered = [];

    /** @var array<int, WebshopRule>|null */
    private static ?array $resolved = null;

    /** @param class-string<WebshopRule>|WebshopRule $rule */
    public static function register(string|WebshopRule $rule): void
    {
        self::$registered[] = $rule;
        self::$resolved = null;
    }

    /** @return array<int, WebshopRule> a config és a register() szabályai, a bejegyzés sorrendjében */
    public static function all(): array
    {
        if (self::$resolved === null) {
            self::$resolved = [];
            foreach (array_merge((array) config('webshop.rules', []), self::$registered) as $rule) {
                $instance = is_string($rule) ? app($rule) : $rule;
                if ($instance instanceof WebshopRule) {
                    self::$resolved[] = $instance;
                }
            }
        }

        return self::$resolved;
    }

    /** Teszteknek: a register()-rel bejegyzett szabályok törlése. */
    public static function flush(): void
    {
        self::$registered = [];
        self::$resolved = null;
    }

    /** Az első szabály hibaüzenete a kosárba tételre, vagy null. */
    public static function cartLineError(WebshopProduct $product, int $quantity, array $options, array $cart): ?string
    {
        foreach (self::all() as $rule) {
            if (($message = $rule->validateCartLine($product, $quantity, $options, $cart)) !== null) {
                return $message;
            }
        }

        return null;
    }

    public static function adjustments(array $context): array
    {
        $lines = [];
        foreach (self::all() as $rule) {
            foreach ($rule->adjustments($context) as $line) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    public static function filterShippingMethods(array $methods, array $cart): array
    {
        foreach (self::all() as $rule) {
            $methods = array_intersect_key($rule->filterShippingMethods($methods, $cart), $methods);
        }

        return $methods;
    }

    /** @return array<string, string> mezőnként az első hiba */
    public static function checkoutErrors(array $data, array $cart): array
    {
        $errors = [];
        foreach (self::all() as $rule) {
            $errors += $rule->validateCheckout($data, $cart);
        }

        return $errors;
    }

    public static function orderExtraData(array $data, array $cart): array
    {
        $extra = [];
        foreach (self::all() as $rule) {
            $extra = array_merge($extra, $rule->orderExtraData($data, $cart));
        }

        return $extra;
    }

    public static function onOrderCreating(WebshopOrder $order, array $data, array $cart): void
    {
        foreach (self::all() as $rule) {
            $rule->onOrderCreating($order, $data, $cart);
        }
    }
}
