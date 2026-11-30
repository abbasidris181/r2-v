<?php

namespace App;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class BillstackClient
{
    public function available(): bool
    {
        $url = config('services.billstack.url');

        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && $this->secret() !== '';
    }

    public function secret(): string
    {
        return trim((string) config('services.billstack.secret_key'));
    }

    public function post(string $operation, array $data): Response
    {
        abort_unless($this->available(), 503, 'BillStack is unavailable.');

        try {
            $response = Http::asJson()->acceptJson()->withToken($this->secret())
                ->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post(rtrim(config('services.billstack.url'), '/').'/thirdparty/'.$operation.'/', $data);
        } catch (Throwable $exception) {
            ProviderResponseLogger::failure('billstack', $exception, ['operation' => $operation]);
            throw $exception;
        }

        ProviderResponseLogger::response('billstack', $response, ['operation' => $operation], [$this->secret()]);

        return $response;
    }
}
