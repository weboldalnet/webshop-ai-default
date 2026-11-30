<?php
namespace Weboldalnet\WebshopAiDefault\Mail;

use App\Models\ContactSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopContentService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopLegalInfoService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopWithdrawalService;

class WebshopOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $customContent;
    public $showPrices;

    /**
     * Create a new message instance.
     *
     * @param WebshopOrder $order
     */
    public function __construct(WebshopOrder $order)
    {
        $this->order = $order;
        $this->customContent = WebshopContentService::getContent('email', $order);
        $this->showPrices = WebshopSettingsService::getBool('site_product_prices_visible', true);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // A tárgy itt, a build()-ben dől el: a Mailable::locale() csak a build/render köré állítja a nyelvet.
        $subject = $this->subjectLine();

        $settings = ContactSettings::find(1);
        $contactData = $settings->contact_data;

        // Jogi tájékoztatás (csak valódi rendelésnél – árajánlatkérés nem szerződés):
        // a szerződést tartós adathordozón kell visszaigazolni az eladó adataival, az ÁSZF-fel
        // és az elállási tájékoztatással, nyilatkozatmintával együtt (45/2014. Korm. rendelet).
        $isOrder = $this->order->type !== WebshopOrder::TYPE_QUOTE;

        $mail = $this->from(config('app.shop_email'), config('app.shop_name'))
            ->subject($subject)
            ->view('mail.order-mail')
            ->with([
                'order' => $this->order,
                'customContent' => $this->customContent,
                'showPrices' => $this->showPrices,
                'contactData' => $contactData,
                'isOrder' => $isOrder,
                'seller' => WebshopLegalInfoService::seller(),
                'termsUrl' => WebshopLegalInfoService::termsUrl(),
                'privacyUrl' => WebshopLegalInfoService::privacyUrl(),
                // Lejárat nélküli, aláírt link: aki a levelet megkapta, a rendelés gazdája.
                'withdrawalUrl' => $isOrder && \Illuminate\Support\Facades\Route::has('site.webshop.withdrawals.create')
                    ? WebshopWithdrawalService::formUrl($this->order, null)
                    : null,
                'termsAttached' => false,
            ]);

        // Az ÁSZF PDF-ként csatolva: egy link nem tartós adathordozó, a melléklet igen.
        $termsPdf = $isOrder && WebshopLegalInfoService::attachTermsToOrderMail()
            ? WebshopLegalInfoService::termsLocalPdf()
            : null;

        if ($termsPdf) {
            $mail->attach($termsPdf, ['as' => __('webshop::mail.order.terms_attachment'), 'mime' => 'application/pdf'])
                ->with('termsAttached', true);
        }

        return $mail;
    }

    /**
     * A levél tárgya a rendelésszámmal (2026-11-30, Dr. Juice H6): „Rendelés visszaigazolása – 20261130-PEXN”.
     * Az admin „Email szerkesztése” egyedi tárgya elsőbbséget kap; abban a `:number` és a `{number}` helyére is a
     * rendelésszám kerül.
     */
    protected function subjectLine(): string
    {
        $number = (string) $this->order->order_number;
        $custom = $this->customContent ? trim((string) $this->customContent->title) : '';

        if ($custom !== '') {
            return strtr($custom, [':number' => $number, '{number}' => $number]);
        }

        return __($this->order->type === WebshopOrder::TYPE_QUOTE ? 'webshop::mail.order.subject_quote' : 'webshop::mail.order.subject', ['number' => $number]);
    }
}
