<?php

namespace Weboldalnet\WebshopAiDefault\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;

/**
 * ÚJ RENDELÉS AZ ADMINNAK (2026-11-27). Ugyanakkor megy, mint a vásárló visszaigazolása (offline fizetésnél a
 * leadáskor, online fizetésnél a sikeres fizetés után), és csak egyszer. Címzett: Webshop beállítások › Pénztár ›
 * „Értesítés új rendelésről” (vesszővel több cím); üresen nem megy levél.
 *
 * Magyarul megy (az admin nyelvén), a vásárló nyelvétől függetlenül.
 */
class WebshopAdminOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SETTING_RECIPIENTS = 'site_checkout_admin_notification_emails';

    public function __construct(public WebshopOrder $order)
    {
    }

    public function build()
    {
        $this->order->loadMissing('items');

        return $this->from(config('app.shop_email'), config('app.shop_name'))
            ->subject('Új rendelés: ' . $this->order->order_number . ' – ' . $this->order->customer_name)
            ->view('mail.admin-order-mail')
            ->with([
                'order' => $this->order,
                'adminUrl' => \Illuminate\Support\Facades\Route::has('admin.webshop.orders.edit')
                    ? route('admin.webshop.orders.edit', $this->order)
                    : null,
            ]);
    }

    /** A beállított címzettek (érvényes e-mail-címek) — üres tömbnél nem megy levél. */
    public static function recipients(): array
    {
        $raw = (string) \Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService::get(self::SETTING_RECIPIENTS, '');

        return array_values(array_filter(
            array_map('trim', preg_split('/[,;\s]+/', $raw) ?: []),
            fn ($email) => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
        ));
    }
}
