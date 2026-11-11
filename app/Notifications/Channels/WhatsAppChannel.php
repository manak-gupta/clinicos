<?php

namespace App\Notifications\Channels;

use App\Services\WhatsApp\WhatsAppClient;
use Illuminate\Notifications\Notification;

/**
 * Custom notification channel: a notification opts in by listing this class in via() and
 * implementing toWhatsApp(). The recipient's number comes from routeNotificationForWhatsApp().
 */
class WhatsAppChannel
{
    public function __construct(private readonly WhatsAppClient $client) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('whatsApp', $notification);
        if (! $phone || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $this->client->send($phone, $notification->toWhatsApp($notifiable));
    }
}
