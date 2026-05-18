<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\App;

class PasswordResetSuccess extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @var mixed|true
     */
    public $is_soft;
    public $locale;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($is_soft = true, $locale = 'fr')
    {
        $this->is_soft = $is_soft;
        $this->locale = $locale;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        App::setLocale($this->locale);
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
        $company_name = $this->is_soft ? 'Docdialy SOFT' : 'Docdialy';

        return (new MailMessage)
            ->subject(__('notification.password_reset_success_subject'))
            ->greeting(__('notification.password_reset_success_greeting'))
            ->line(__('notification.password_reset_success_password_updated', ['company_name' => $company_name]))
            ->line(__('notification.password_reset_success_footer', ['company_name' => $company_name]))
            ->salutation(__('notification.password_reset_success_docdialy_team'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}