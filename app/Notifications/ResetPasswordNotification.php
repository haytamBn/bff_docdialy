<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    /**
     * Build the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $this->token);
        }

        $link = url("/new-password/" . $this->token);

        return (new MailMessage)
            ->subject('Changement de mot de passe')
            ->line("Bonjour ,")
            ->line("Cet email vous a été envoyé suite à votre demande de changement de mot de passe.")
            ->line("Merci de cliquer sur le bouton suivant pour changer votre mot de passe:")
            ->action('Changer votre mot de passe', $link)
            ->line('Ce lien expirera après 12 heures. Pour demander un nouveau lien ou si votre lien a expiré, merci de refaire une demande de réinitialisation à partir de l’application Docdialy Soft.')
            ->line('Merci d\'avoir choisi Docdialy SOFT!')
            ->line('L\'équipe Docdialy !');
    }
}