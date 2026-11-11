<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;

/**
 * Real delivery via Twilio's WhatsApp API (works with Twilio's free sandbox number).
 * Failures throw, so the queued notification is retried by the queue worker.
 */
class TwilioWhatsAppClient implements WhatsAppClient
{
    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
        private readonly string $fromNumber,
    ) {}

    public function send(string $toPhone, string $message): void
    {
        Http::withBasicAuth($this->accountSid, $this->authToken)
            ->asForm()
            ->timeout(10)
            ->retry(2, 500, throw: false)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", [
                'From' => 'whatsapp:'.$this->fromNumber,
                'To' => 'whatsapp:'.preg_replace('/[^\d+]/', '', $toPhone),
                'Body' => $message,
            ])
            ->throw();
    }
}
