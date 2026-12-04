<?php

namespace Tests\Feature;

use App\ProviderResponseLogger;
use GuzzleHttp\Psr7\Response as HttpResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProviderResponseLoggerTest extends TestCase
{
    public function test_provider_bodies_are_logged_by_service_and_lagos_date(): void
    {
        $directory = storage_path('framework/testing/provider-log-'.Str::uuid());
        config(['logging.provider_path' => $directory]);
        $body = '{ "status": false, "accessToken": "provider-secret", "message": "No result" }';
        $redacted = str_replace('provider-secret', '[REDACTED]', $body);

        try {
            $this->travelTo(now('Africa/Lagos')->setDate(2026, 11, 30)->setTime(23, 59));
            ProviderResponseLogger::response('nin-v1', new Response(new HttpResponse(422, [], $body)));
            ProviderResponseLogger::response('personalization', new Response(new HttpResponse(502, [], 'Upstream error')));

            $this->travel(2)->minutes();
            ProviderResponseLogger::response('nin-v1', new Response(new HttpResponse(200, [], '{"status":true}')));

            $first = json_decode(file_get_contents($directory.'/nin-v1-2026-11-30.log'), true, flags: JSON_THROW_ON_ERROR);
            $second = json_decode(file_get_contents($directory.'/nin-v1-2026-12-01.log'), true, flags: JSON_THROW_ON_ERROR);
            $personalization = json_decode(file_get_contents($directory.'/personalization-2026-11-30.log'), true, flags: JSON_THROW_ON_ERROR);

            $this->assertSame($redacted, $first['context']['response_body']);
            $this->assertSame(422, $first['context']['http_status']);
            $this->assertSame('{"status":true}', $second['context']['response_body']);
            $this->assertSame('Upstream error', $personalization['context']['response_body']);
            $this->assertSame(0600, fileperms($directory.'/nin-v1-2026-11-30.log') & 0777);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_billstack_events_share_one_file_and_response_is_written_as_plain_text(): void
    {
        $directory = storage_path('framework/testing/provider-log-'.Str::uuid());
        config(['logging.provider_path' => $directory]);
        $body = "{\n  \"status\": true, \"url\": \"https://example.test/receipt\", \"nuban\": \"0123456789\"\n}";

        try {
            $this->travelTo(now('Africa/Lagos')->setTime(23, 59));
            ProviderResponseLogger::billstackPayload('Payment webhook received.', '{"event":"PAYMENT_NOTIFICATION","data":{"payer":{"account_number":"1234567890"}}}');
            $this->travel(2)->minutes();
            ProviderResponseLogger::response('billstack', new Response(new HttpResponse(200, [], $body)));

            $log = file_get_contents($directory.'/billstack.log');

            $this->assertCount(1, File::files($directory));
            $this->assertStringContainsString("Payment webhook received.\n{\n    \"event\": \"PAYMENT_NOTIFICATION\"", $log);
            $this->assertStringContainsString('https://example.test/receipt', $log);
            $this->assertStringContainsString('"nuban": "0123456789"', $log);
            $this->assertStringContainsString('"account_number": "1234567890"', $log);
            $this->assertStringNotContainsString('[REDACTED]', $log);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
