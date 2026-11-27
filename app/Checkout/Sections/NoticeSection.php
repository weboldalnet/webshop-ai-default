<?php

namespace Weboldalnet\WebshopAiDefault\Checkout\Sections;

use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;

/** Adminban szerkeszthető értesítő a kosár fölött (notice_top) vagy a rendelés leadása fölött (notice_bottom). */
class NoticeSection extends WebshopCheckoutSection
{
    public function __construct(
        private readonly string $sectionKey = 'notice_top',
        private readonly string $sectionRegion = self::REGION_TOP,
        private readonly int $sectionSort = 10,
    ) {
    }

    public function key(): string
    {
        return $this->sectionKey;
    }

    public function view(): string
    {
        return 'site.webshop.checkout.partials.notice';
    }

    public function region(): string
    {
        return $this->sectionRegion;
    }

    public function sort(): int
    {
        return $this->sectionSort;
    }

    public function width(WebshopCheckoutContext $context): string
    {
        return 'col-12';
    }

    public function viewData(WebshopCheckoutContext $context): array
    {
        $position = $this->sectionKey === 'notice_bottom' ? 'bottom' : 'top';

        return [
            'noticeContent' => $context->setting('site_checkout_notice_' . $position . '_content'),
            'noticeType' => $context->setting('site_checkout_notice_' . $position . '_type', 'info'),
        ];
    }
}
