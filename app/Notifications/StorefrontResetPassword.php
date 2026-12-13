<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StorefrontResetPassword extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $locale = app()->getLocale();

        $url = route('storefront.password.reset', [
            'locale' => $locale,
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage())
            ->subject(trans('storefront.auth.reset_title'))
            ->line(trans('storefront.auth.forgot_subtitle'))
            ->action(trans('storefront.auth.reset_button'), $url)
            ->line(trans('storefront.footer.about'));
    }
}
