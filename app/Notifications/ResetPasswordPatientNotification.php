<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\App;

class ResetPasswordPatientNotification extends ResetPassword
{

    public $token;

    public function __construct($token, $locale)
    {
        $this->token = $token;
        App::setLocale($locale);
    }

    /**
     * Build the mail representation of the notification.
     *
     * @param mixed $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $this->token);
        }

        $link = env('URL_RESET_PASSWORD_WEBSITE') . $this->token;

        return (new MailMessage)
            ->subject(__('notification.reset_password_object'))
            ->greeting(__('notification.reset_password_header'))
            ->line(__('notification.reset_password_body'))
            ->action(__('notification.reset_password_action'), $link)
            ->line(__('notification.reset_password_footer'))
            ->line(__('notification.reset_password_docdialy_team'));
    }
}
