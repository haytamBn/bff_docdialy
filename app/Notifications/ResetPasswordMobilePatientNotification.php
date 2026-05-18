<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\App;

class ResetPasswordMobilePatientNotification extends Notification
{
    private static $toMailCallback;
    /**
     * @var mixed
     */
    public $token;
    public $locale;

    public function __construct($token, $locale)
    {
        $this->token = $token;
        $this->locale = $locale;
    }

    public function via($notifiable): array
    {
        App::setLocale($this->locale);
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $this->token);
        }

        return (new MailMessage)
            ->subject(__('notification.reset_password_object'))
            ->greeting(__('notification.reset_password_header'))
            ->line(__('notification.reset_password_body_mobile_1'))
            ->line(__('notification.reset_password_action_mobile') . $this->token)
            ->line(__('notification.reset_password_body_mobile_2'))
            ->line(__('notification.reset_password_footer'))
            ->salutation(__('notification.reset_password_docdialy_team'));
    }

    public function toArray($notifiable): array
    {
        return [];
    }
}
