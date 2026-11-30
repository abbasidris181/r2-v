<?php

namespace App;

use App\Models\BvnVerificationRecord;
use App\Models\NinVerificationRecord;
use App\Models\ServicePrice;
use App\Models\User;
use App\Models\VerificationRecord;
use App\Models\WalletTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function verify(User $user, string $identifier, string $requestKey, string $method = 'nin', string $version = 'v1'): VerificationRecord
    {
        $isBvn = in_array($method, ['bvn', 'bvn_phone'], true);
        $phoneLookup = in_array($method, ['phone', 'bvn_phone'], true);
        $lookupMethod = $method === 'bvn_phone' ? 'phone' : $method;
        Validator::make(compact('identifier', 'requestKey', 'method', 'version'), [
            'method' => ['required', 'in:nin,phone,bvn,bvn_phone'],
            'version' => ['required', 'in:v1,v2'],

            'identifier' => ['required', 'string', $method === 'bvn_phone' ? 'regex:/\A0[0-9]{10}\z/' : ($method === 'phone' ? 'regex:/\A(?:0[1-9][0-9]{9}|(?:\+?234)?[1-9][0-9]{9})\z/' : 'regex:/\A[0-9]{11}\z/')],
            'requestKey' => ['required', 'uuid'],
        ])->validate();
        $recordClass = $isBvn ? BvnVerificationRecord::class : NinVerificationRecord::class;
        $service = $isBvn ? ($version === 'v2' ? 'bvn-verification-v2' : 'bvn-verification') : 'nin-'.$version;
        $label = $isBvn ? ($version === 'v2' ? 'BVN V2' : 'BVN') : 'NIN '.strtoupper($version);
        $identifierField = $isBvn ? 'bvn' : 'nin';
        if ($phoneLookup) {
            $identifier = '0'.substr($identifier, -10);
        }
        $url = config('services.verify.url');
        $token = config('services.verify.token');
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) || ! is_string($token) || trim($token) === '') {
            throw ValidationException::withMessages(['verification' => $label.' verification is not configured. Please try again later.']);
        }

        [$record, $created] = DB::transaction(function () use ($user, $identifier, $requestKey, $method, $recordClass, $service, $label, $identifierField, $version, $isBvn, $phoneLookup, $lookupMethod): array {
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($owner->is_active, 403);
            ServiceAvailability::validateSubmission($service, $lookupMethod);
            $existing = $recordClass::query()->where('request_key', $requestKey)->first();
            if ($existing !== null) {
                $existingIdentifier = $phoneLookup ? $existing->phone : $existing->{$identifierField};
                if ($existing->user_id !== $owner->id || $existing->method !== $lookupMethod || $existing->version !== $version || $existingIdentifier !== $identifier) {
                    throw ValidationException::withMessages(['verification' => 'This request reference has already been used. Reload the page.']);
                }

                return [$existing, false];
            }
            $pricing = ServicePrice::query()->where('service', $service)->where('method', $lookupMethod)->first();
            $price = $pricing?->amount;
            if ($price === null) {
                throw ValidationException::withMessages(['verification' => 'Pricing is not configured for '.$label.' yet.']);
            }
            if ($owner->wallet_balance < $price) {
                throw ValidationException::withMessages(['verification' => 'Your wallet balance is insufficient. Fund your wallet before verifying.']);
            }
            $reference = (string) Str::ulid();
            $oldBalance = $owner->wallet_balance;
            $owner->wallet_balance -= $price;
            $owner->save();
            $charge = WalletTransaction::create([
                'reference' => $reference, 'request_key' => $requestKey, 'user_id' => $owner->id, 'actor_id' => $owner->id,
                'service' => $label, 'type' => 'service_debit', 'status' => 'completed', 'amount' => $price,
                'old_balance' => $oldBalance, 'new_balance' => $owner->wallet_balance, 'reason' => $label.' verification '.$reference,
            ]);

            return [$recordClass::create([
                'user_id' => $owner->id, 'wallet_transaction_id' => $charge->id, 'reference' => $reference,
                'request_key' => $requestKey, 'method' => $lookupMethod, 'version' => $version,
                ...($isBvn ? ['bvn' => $phoneLookup ? '' : $identifier, 'phone' => $phoneLookup ? $identifier : null] : ['nin' => $method === 'nin' ? $identifier : '', 'phone' => $phoneLookup ? $identifier : null]),
                'price' => $price, 'status' => 'processing',
                'charge_errors' => ! $isBvn && (bool) $pricing->charge_errors,
            ]), true];
        }, 3);
        if (! $created) {
            return $record;
        }

        $endpoint = $method === 'bvn_phone' ? '/api/v1/bvn-by-phone' : "/api/{$version}/{$method}";
        $providerType = $method === 'bvn_phone' ? 'bvn_with_phone' : $method;
        $chargeError = false;
        $failureMessage = null;
        $providerReference = null;
        try {
            $response = Http::withToken($token)->asJson()->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post(rtrim($url, '/').$endpoint, ['idNumber' => $identifier, 'type' => $providerType, 'consent' => true]);
            ProviderResponseLogger::response($service, $response, ['reference' => $record->reference, 'method' => $method, 'endpoint' => $endpoint]);
            $body = $response->json();
            if (is_array($body) && is_string($body['transID'] ?? null) && trim($body['transID']) !== '') {
                $providerReference = Str::limit(trim($body['transID']), 255, '');
            }
            $message = is_array($body) ? ($body['message'] ?? null) : null;
            if ($response->successful() && is_array($body) && ($body['status'] ?? null) === true && is_array($message)
                && ! array_is_list($message) && is_string($message['idNumber'] ?? null)
                && preg_match('/\A[0-9]{11}\z/', $message['idNumber']) === 1
                && ($phoneLookup || $message['idNumber'] === $identifier)
                && is_string($message['firstName'] ?? null) && trim($message['firstName']) !== ''
                && is_string($message['lastName'] ?? null) && trim($message['lastName']) !== '') {
                if ($isBvn) {
                    if (! is_string($message['photo'] ?? null) || trim($message['photo']) === '') {
                        $message['photo'] = is_string($message['base64Image'] ?? null) ? $message['base64Image'] : '';
                    }
                    if (! is_string($message['mobile'] ?? null) || trim($message['mobile']) === '') {
                        $message['mobile'] = is_string($message['phoneNumber1'] ?? null) && trim($message['phoneNumber1']) !== '' ? $message['phoneNumber1'] : ($phoneLookup ? $identifier : '');
                    }
                }
                $record->result = $message;
                $record->{$identifierField} = $message['idNumber'];
                $record->provider_reference = $providerReference;
                $record->status = 'successful';
                $record->save();

                return $record;
            }
            $chargeError = $record->charge_errors && $this->isChargeableError($response, $body);
            $failureMessage = match ($response->status()) {
                401 => 'The provider credentials could not be accepted. Please contact support.',
                402 => 'The provider has insufficient balance to process this request. Please contact support.',
                403 => 'The provider denied account access. Please contact support.',
                422 => 'The provider rejected the input. Please check the supplied details.',
                429 => 'The provider request limit has been reached. Please try again later.',
                500 => 'The verification provider returned a server error. Please try again later or contact support.',
                501 => 'The provider reports that this service is pending. Please try again later.',
                502 => 'The provider returned an invalid response. Please try again later.',
                503 => 'The verification service is temporarily unavailable. Please try again later.',
                default => 'The provider returned an unsuccessful or invalid verification result.',
            };
        } catch (ConnectionException $exception) {
            ProviderResponseLogger::failure($service, $exception, ['reference' => $record->reference, 'method' => $method, 'endpoint' => $endpoint]);
            $failureMessage = 'The verification service could not be reached. Please try again later.';
        }

        return DB::transaction(function () use ($record, $chargeError, $recordClass, $label, $failureMessage, $providerReference): VerificationRecord {
            $owner = User::query()->lockForUpdate()->findOrFail($record->user_id);
            $current = $recordClass::query()->lockForUpdate()->findOrFail($record->id);
            if ($current->status !== 'processing') {
                return $current;
            }
            $current->provider_reference = $providerReference;
            if ($chargeError) {
                $current->status = 'charged_error';
                $current->save();

                return $current;
            }
            $oldBalance = $owner->wallet_balance;
            $owner->wallet_balance += $current->price;
            $owner->save();
            WalletTransaction::create([
                'refund_of_id' => $current->wallet_transaction_id, 'reference' => (string) Str::ulid(), 'request_key' => (string) Str::uuid(),
                'user_id' => $owner->id, 'actor_id' => $owner->id, 'service' => $label, 'type' => 'service_refund', 'status' => 'completed',
                'amount' => $current->price, 'old_balance' => $oldBalance, 'new_balance' => $owner->wallet_balance,
                'reason' => 'Unsuccessful '.$label.' verification '.$current->reference,
            ]);
            $current->status = 'failed';
            if ($failureMessage !== null) {
                $current->result = ['error' => $failureMessage];
            }
            $current->save();

            return $current;
        }, 3);
    }

    private function isChargeableError(Response $response, mixed $body): bool
    {
        if (! in_array($response->status(), [200, 201, 400, 404, 409, 422], true)
            || ! is_array($body) || ($body['status'] ?? null) !== false) {
            return false;
        }

        $parts = [];
        foreach (['message', 'error', 'code', 'errorCode', 'error_code', 'message.message', 'message.error', 'message.description'] as $key) {
            $value = data_get($body, $key);
            if (is_string($value) && trim($value) !== '') {
                $parts[] = $value;
            }
        }
        if ($parts === []) {
            return false;
        }
        $description = implode(' ', $parts);

        return preg_match('/server|internal[ _-]*error|unavail|not[ _-]*available|insuff|fund|balance|credit|quota|limit|timeout|timed[ _-]*out|temporar|maintenance|network|connect|upstream|gateway|provider[ _-]*(?:error|fail)|system[ _-]*(?:error|fail)|service[ _-]*(?:error|fail|down)|busy|auth|token|credential|permission|access[ _-]*denied|account[ _-]*(?:disabled|suspend)|endpoint|route[ _-]*not[ _-]*found|method[ _-]*not[ _-]*allowed/i', $description) !== 1;
    }
}
