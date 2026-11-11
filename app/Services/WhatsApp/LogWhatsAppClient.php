<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;

/**
 * Sandbox driver: records the message in the log instead of sending it. The default for
 * development and the public demo, so no real patient is ever messaged.
 */
class LogWhatsAppClient implements WhatsAppClient
{
    public function send(string $toPhone, string $message): void
    {
        Log::info('WhatsApp (sandbox)', ['to' => $toPhone, 'message' => $message]);
    }
}
