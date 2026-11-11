<?php

namespace Tests\Feature\Services\WhatsApp;

use App\Services\WhatsApp\TwilioWhatsAppClient;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TwilioWhatsAppClientTest extends TestCase
{
    private const string ENDPOINT = 'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json';

    public function test_posts_the_message_to_twilio_with_whatsapp_addresses(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['sid' => 'SM1'], 201)]);

        (new TwilioWhatsAppClient('AC123', 'secret', '+14155238886'))->send('+91 98765 43210', 'Hello');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::ENDPOINT
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('AC123:secret'))
            && $request['From'] === 'whatsapp:+14155238886'
            && $request['To'] === 'whatsapp:+919876543210'
            && $request['Body'] === 'Hello');
    }

    public function test_throws_when_twilio_rejects_the_message_so_the_queue_retries(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['message' => 'Invalid To'], 400)]);

        $this->expectException(RequestException::class);

        (new TwilioWhatsAppClient('AC123', 'secret', '+14155238886'))->send('+919876543210', 'Hello');
    }
}
