<?php

namespace App;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Throwable;

class ProviderResponseLogger
{
    /**
     * @param  array<string, int|string|null>  $context
     * @param  list<string|null>  $credentials
     */
    public static function response(string $service, Response $response, array $context = [], array $credentials = []): void
    {
        $body = $response->body();
        foreach ([config('services.verify.token'), ...$credentials] as $credential) {
            if (! is_string($credential) || $credential === '') {
                continue;
            }

            $json = json_encode($credential, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
            $body = str_replace([substr($json, 1, -1), $credential], '[REDACTED]', $body);
        }

        $body = preg_replace(
            '/("(?:access[_-]?token|refresh[_-]?token|token|api[_-]?key|secret[_-]?key|client[_-]?secret|webhook[_-]?secret|password|authorization)"\s*:\s*)"(?:[^"\\\\]|\\\\.)*"/i',
            '$1"[REDACTED]"',
            $body,
        );

        if ($service === 'billstack') {
            $body = preg_replace(
                '/("(?:id_?number|nin|bvn|nuban|account_?number|account_?name|first_?name|last_?name|phone(?:_?number)?|email|customer)"\s*:\s*)(?:"(?:[^"\\\\]|\\\\.)*"|[0-9]+)/i',
                '$1"[REDACTED]"',
                $body,
            );
        }

        $context['http_status'] = $response->status();
        if ($service === 'billstack') {
            self::write($service, 'info', "Provider response received.\n".$body, $context);

            return;
        }

        self::write($service, 'info', 'Provider response received.', [...$context, 'response_body' => $body]);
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
