<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * OTP de récupération / vérification d'email. Le code n'existe qu'ici et dans le challenge (hashé).
 * ShouldQueue : l'envoi part en file Redis → hors du chemin requête, donc aucun oracle de timing/500
 * ne distingue un email connu d'un inconnu (anti-énumération, cf. revue M1). Ton sobre, sans red-list.
 */
class RecoveryOtpNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $code, public string $purpose) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $intro = $this->purpose === 'user_email_verify'
            ? 'Voici ton code pour confirmer cette adresse de récupération.'
            : 'Voici ton code pour retrouver ton espace sur un nouvel appareil.';

        return (new MailMessage)
            ->subject('Ton code Emolynx')
            ->greeting('Bonjour,')
            ->line($intro)
            ->line('Code : '.$this->code)
            ->line('Il expire dans 15 minutes. Si tu n\'es pas à l\'origine de cette demande, ignore ce message.');
    }
}
