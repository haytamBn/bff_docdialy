<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegisteredNotification extends Notification
{
    use Queueable;


    public $password;
    public $login;
    public $domains;
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($login, $password, $domains)
    {
        $this->login = $login;
        $this->password = $password;
        $this->domains = $domains;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->line('Vous avez bien été enregistré sur notre site !')
            ->action('Acceder a votre Application', 'https://' . $this->domains)
            ->line('Votre login :' . $this->login)
            ->line('Votre mot de passe :' . $this->password)
            ->line('Merci d\'utiliser notre application!');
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
