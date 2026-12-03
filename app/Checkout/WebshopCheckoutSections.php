<?php

namespace Weboldalnet\WebshopAiDefault\Checkout;

use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\BillingSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\CartItemsSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\CouponSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\NoteSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\NoticeSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\PaymentSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\PersonalDataSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\QaSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\ShippingAddressSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\ShippingMethodSection;
use Weboldalnet\WebshopAiDefault\Checkout\Sections\SummarySection;

/**
 * A PÉNZTÁR SZAKASZLISTÁJA (2026-11-27). A beépített szakaszok (a mai pénztár, változatlan kinézettel), a
 * `config/webshop.php` › `checkout_sections` listája és a `register()`-rel bejegyzettek együtt. A projekt a
 * `WebshopServiceProvider`-éből:
 *
 *     WebshopCheckoutSections::register(\App\Webshop\Checkout\PickupDaySection::class); // új vagy csere (azonos kulcs)
 *     WebshopCheckoutSections::remove('shipping_address');                              // kivétel
 *     WebshopCheckoutSections::move('note', 5, 'left');                                 // áthelyezés
 *     WebshopCheckoutSections::showSteps();                                             // számozott lépésjelző
 *
 * A validáció is a szakaszokból jön (WebshopCheckoutSection::rules), így egy kivett szakasz mezői nem kötelezők.
 */
class WebshopCheckoutSections
{
    /** @var array<int, class-string<WebshopCheckoutSection>|WebshopCheckoutSection> */
    private static array $registered = [];

    /** @var array<string, true> */
    private static array $removed = [];

    /** @var array<string, array{sort: int, region: ?string}> */
    private static array $moved = [];

    private static bool $steps = false;

    /** @param class-string<WebshopCheckoutSection>|WebshopCheckoutSection $section */
    public static function register(string|WebshopCheckoutSection $section): void
    {
        self::$registered[] = $section;
        $resolved = self::resolve($section);
        if ($resolved) {
            unset(self::$removed[$resolved->key()]);
        }
    }

    public static function remove(string $key): void
    {
        self::$removed[$key] = true;
    }

    public static function move(string $key, int $sort, ?string $region = null): void
    {
        self::$moved[$key] = ['sort' => $sort, 'region' => $region];
    }

    /** Számozott lépésjelző a pénztár tetején (a `stepTitle()`-lel rendelkező szakaszokból). */
    public static function showSteps(bool $show = true): void
    {
        self::$steps = $show;
    }

    public static function stepsEnabled(): bool
    {
        return self::$steps || (bool) config('webshop.checkout_steps', false);
    }

    /** Teszteknek: a futás közben tett módosítások törlése. */
    public static function flush(): void
    {
        self::$registered = [];
        self::$removed = [];
        self::$moved = [];
        self::$steps = false;
    }

    /** @return array<int, WebshopCheckoutSection> */
    public static function builtIn(): array
    {
        return [
            new NoticeSection('notice_top', WebshopCheckoutSection::REGION_TOP, 10),
            new CartItemsSection(),
            new PersonalDataSection(),
            new ShippingMethodSection(),
            new ShippingAddressSection(),
            new BillingSection(),
            new PaymentSection(),
            new QaSection(),
            new CouponSection(),
            new NoteSection(),
            new NoticeSection('notice_bottom', WebshopCheckoutSection::REGION_MAIN, 40),
            new SummarySection(),
        ];
    }

    /**
     * Az összes szakasz (az eltávolítottak nélkül), kulcs szerint egyedi, a helyén belül sorrendben.
     *
     * @return array<string, array{section: WebshopCheckoutSection, region: string, sort: int}>
     */
    public static function all(): array
    {
        $byKey = [];
        foreach (array_merge(self::builtIn(), (array) config('webshop.checkout_sections', []), self::$registered) as $entry) {
            $section = self::resolve($entry);
            if ($section) {
                $byKey[$section->key()] = $section;
            }
        }

        $list = [];
        foreach ($byKey as $key => $section) {
            if (isset(self::$removed[$key])) {
                continue;
            }
            $list[$key] = [
                'section' => $section,
                'region' => self::$moved[$key]['region'] ?? $section->region(),
                'sort' => self::$moved[$key]['sort'] ?? $section->sort(),
            ];
        }

        uasort($list, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return $list;
    }

    /**
     * A látható szakaszok helyenként, a nézetnek: [hely => [[section, data, step], …]].
     *
     * @return array<string, array<int, array{section: WebshopCheckoutSection, data: array, step: ?int, width: string}>>
     */
    public static function layout(WebshopCheckoutContext $context): array
    {
        $regions = array_fill_keys([
            WebshopCheckoutSection::REGION_TOP, WebshopCheckoutSection::REGION_LEFT,
            WebshopCheckoutSection::REGION_RIGHT, WebshopCheckoutSection::REGION_MAIN,
        ], []);

        $step = 0;
        foreach (self::visible($context) as $entry) {
            $section = $entry['section'];
            $isStep = self::stepsEnabled() && $section->stepTitle() !== null;
            $regions[$entry['region']][] = [
                'section' => $section,
                'data' => $section->viewData($context),
                'step' => $isStep ? ++$step : null,
                'width' => $section->width($context),
            ];
        }

        return $regions;
    }

    /**
     * A lépésjelző lépései sorrendben (számozott szakaszok címe).
     *
     * @return array<int, string>
     */
    public static function steps(WebshopCheckoutContext $context): array
    {
        if (!self::stepsEnabled()) {
            return [];
        }

        $steps = [];
        foreach (self::visible($context) as $entry) {
            if (($title = $entry['section']->stepTitle()) !== null) {
                $steps[] = $title;
            }
        }

        return $steps;
    }

    /**
     * A beküldött pénztár validációja a látható szakaszokból: előbb a `prepare()`, aztán a szabályok és üzenetek.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function validation(Request $request, WebshopCheckoutContext $context): array
    {
        $visible = self::visible($context);
        foreach ($visible as $entry) {
            $entry['section']->prepare($request, $context);
        }

        $rules = [];
        $messages = [];
        foreach ($visible as $entry) {
            $rules = array_merge($rules, $entry['section']->rules($request, $context));
            $messages = array_merge($messages, $entry['section']->messages());
        }

        return [$rules, $messages];
    }

    /** Látszik-e (nincs kivéve, és a feltételei teljesülnek) az adott kulcsú szakasz. */
    public static function isVisible(string $key, WebshopCheckoutContext $context): bool
    {
        return isset(self::visible($context)[$key]);
    }

    /** @return array<string, array{section: WebshopCheckoutSection, region: string, sort: int}> */
    private static function visible(WebshopCheckoutContext $context): array
    {
        // a helyek sorrendje a lapon: felül, bal oszlop, jobb oszlop, alul — a lépésszámozás ezt követi
        $order = [WebshopCheckoutSection::REGION_TOP => 0, WebshopCheckoutSection::REGION_LEFT => 1, WebshopCheckoutSection::REGION_RIGHT => 2, WebshopCheckoutSection::REGION_MAIN => 3];
        $visible = array_filter(self::all(), fn ($entry) => isset($order[$entry['region']]) && $entry['section']->visible($context));
        uasort($visible, fn ($a, $b) => [$order[$a['region']], $a['sort']] <=> [$order[$b['region']], $b['sort']]);

        return $visible;
    }

    private static function resolve(mixed $entry): ?WebshopCheckoutSection
    {
        if ($entry instanceof WebshopCheckoutSection) {
            return $entry;
        }
        if (is_string($entry) && class_exists($entry) && is_subclass_of($entry, WebshopCheckoutSection::class)) {
            return app($entry);
        }

        return null;
    }
}
