<?php

namespace App\Services\WhatsApp;

/**
 * Sends a WhatsApp text message. Implementations: LogWhatsAppClient (sandbox, default) and
 * TwilioWhatsAppClient (real delivery through Twilio's WhatsApp API).
 */
interface WhatsAppClient
{
    public function send(string $toPhone, string $message): void;
}
