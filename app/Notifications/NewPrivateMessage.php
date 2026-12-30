<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso genérico: no contiene texto privado, título del anuncio ni nombre del interlocutor. */
class NewPrivateMessage extends Notification
{
    /** El job de salida ya gestiona la cola y los reintentos; esta notificación solo entrega correo. */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** La bandeja exige autenticación y autorización; el enlace no incorpora credenciales ni acceso directo al texto. */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Tienes un nuevo mensaje en TradeVector')->greeting('Hola.')
            ->line('Hay novedades en tu bandeja privada. Accede a tu cuenta para consultarlas.')
            ->action('Abrir mi bandeja', route('messages.index'))->salutation('TradeVector');
    }
}
