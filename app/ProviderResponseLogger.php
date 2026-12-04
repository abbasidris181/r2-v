<?php

namespace App;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Throwable;

class ProviderResponseLogger
{
    /** @param array<string, int|string|null> $context */
    public static function response(string $service, Response $response, array $context = []): void
    {
        $context['http_status'] = $response->status();
        if ($service === 'billstack') {
            self::billstackPayload('Provider response received.', $response->body(), $context);

            return;
        }

        self::write($service, 'info', 'Provider response received.', [
            ...$context, 'response_body' => self::redactCredentials($response->body()),
        ]);
    }

    /** @param array<string, int|string|null> $context */
    public static function billstackPayload(string $message, string $body, array $context = []): void
    {
        $decoded = json_decode($body, flags: JSON_BIGINT_AS_STRING);
        if (json_last_error() === JSON_ERROR_NONE) {
            $body = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        }

        self::write('billstack', 'info', $message."\n".$body, $context);
    }

    private static function redactCredentials(string $body): string
    {
        $token = config('services.verify.token');
        if (is_string($token) && $token !== '') {
            $json = json_encode($token, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
            $body = str_replace([substr($json, 1, -1), $token], '[REDACTED]', $body);
        }

        return preg_replace(
            '/("(?:access[_-]?token|refresh[_-]?token|token|api[_-]?key|secret[_-]?key|client[_-]?secret|webhook[_-]?secret|password|authorization)"\s*:\s*)"(?:[^"\\\\]|\\\\.)*"/i',
            '$1"[REDACTED]"',
            $body,
        );
    }

    /** @param array<string, int|string|null> $context */
    public static function failure(string $service, Throwable $exception, array $context = []): void
    {
        self::write($service, 'warning', 'Provider request could not complete.', [...$context, 'error_type' => $exception::class]);
    }

    /** @param array<string, int|string|null> $context */
    public static function event(string $service, string $message, array $context = []): void
    {
        self::write($service, 'info', $message, $context);
    }

    /** @param array<string, int|string|null> $context */
    private static function write(string $service, string $level, string $message, array $context): void
    {
        try {
            $date = now('Africa/Lagos')->toDateString();
            $safeName = preg_replace('/[^a-z0-9-]/', '-', strtolower($service));
            $billstack = $service === 'billstack';
            $filename = $billstack ? 'billstack.log' : "{$safeName}-{$date}.log";
            Log::build([
                'driver' => 'single',
                'path' => config('logging.provider_path').'/'.$filename,
                'permission' => 0600,
                'locking' => true,
                'formatter' => $billstack ? LineFormatter::class : JsonFormatter::class,
                'formatter_with' => $billstack ? [
                    'format' => "[%datetime%] %level_name% %context% %message%\n",
                    'allowInlineLineBreaks' => true,
                ] : [],
            ])->log($level, $message, ['service' => $service, ...$context]);
        } catch (Throwable) {
            error_log('Provider response log could not be written.');
        }
    }
}
