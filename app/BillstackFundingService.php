<?php

namespace App;

use App\Models\BillstackAccount;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillstackFundingService
{
    public function __construct(private BillstackClient $client) {}

    public function reserve(User $user, string $bank, array $identity): BillstackAccount
    {
        abort_unless($user->fresh()?->is_active, 403);
        abort_unless(isset(BillstackAccount::BANKS[$bank]), 404);
        abort_unless($this->client->available(), 503, 'BillStack is unavailable.');

        $reserved = Cache::lock("billstack:reserve:{$user->id}:{$bank}", 60)->get(function () use ($user, $bank, $identity): BillstackAccount {
            $account = BillstackAccount::firstOrCreate(
                ['user_id' => $user->id, 'bank' => $bank],
                ['reference' => 'r2-'.Str::ulid()],
            );
            if ($account->account_number !== null) {
                return $account;
            }
            try {
                if ($account->generation_attempted) {
                    $lookup = $this->client->post('getVirtualAccount', ['reference' => $account->reference]);
                    if ($lookup->successful() && $lookup->json('status') === true) {
                        return $this->saveAccount($account, $lookup->json('data'));
                    }
                    $notFound = $lookup->status() === 404 || ($lookup->successful()
                        && $lookup->json('status') === false && $lookup->json('message') === 'Account not found');
                    if (! $notFound) {
                        throw ValidationException::withMessages(['funding' => 'Account status could not be confirmed. Try again shortly.']);
                    }
                }

                $phone = PhoneNumber::normalize($user->phone);
                if (is_string($phone) && preg_match('/\A234[0-9]{10}\z/', $phone)) {
                    $phone = '0'.substr($phone, 3);
                }
                $names = preg_split('/\s+/', trim($user->name), 2);
                $profile = Validator::make([
                    'email' => $user->email, 'phone' => $phone,
                    'firstName' => trim((string) $user->first_name) ?: ($names[0] ?? ''),
                    'lastName' => trim((string) $user->surname) ?: ($names[1] ?? ''),
                ], [
                    'email' => ['required', 'email', 'max:254'],
                    'phone' => ['required', 'string', 'regex:/\A0[0-9]{10}\z/'],
                    'firstName' => ['required', 'string', 'max:100'],
                    'lastName' => ['required', 'string', 'max:100'],
                ], [], ['phone' => 'profile phone number', 'lastName' => 'profile surname'])->validate();
                $payload = ['reference' => $account->reference] + $profile + ['bank' => $bank];
                if ($bank === 'PALMPAY') {
                    $payload += Validator::make($identity, [
                        'idType' => ['required', 'string', 'in:nin,bvn'],
                        'idNumber' => ['required', 'string', 'regex:/\A[0-9]{11}\z/'],
                    ], ['idNumber.regex' => 'Enter exactly 11 digits for the selected NIN or BVN.'],
                        ['idType' => 'ID type', 'idNumber' => 'NIN or BVN'])->validate();
                }
                $account->update(['generation_attempted' => true]);
                $response = $this->client->post('generateVirtualAccount', $payload);
                if (! $response->successful() || $response->json('status') !== true) {
                    $identityRejected = $bank === 'PALMPAY' && $response->json('status') === false
                        && is_string($response->json('message'))
                        && strcasecmp(trim($response->json('message')), 'PalmPay: LicenseNumber verification failed') === 0;
                    if ($identityRejected || in_array($response->status(), [400, 401, 403, 422, 429], true)) {
                        $account->update(['generation_attempted' => false]);
                    }

                    throw ValidationException::withMessages(['funding' => $identityRejected
                        ? 'PalmPay could not verify the supplied NIN or BVN. Check that the number and your profile name match your identity record, or contact support.'
                        : 'BillStack could not reserve the account. Check your details and try again.']);
                }

                return $this->saveAccount($account, $response->json('data'));
            } catch (ConnectionException) {
                throw ValidationException::withMessages(['funding' => 'BillStack did not respond. Try again to check the account status.']);
            }
        });

        if (! $reserved instanceof BillstackAccount) {
            throw ValidationException::withMessages(['funding' => 'An account request is already in progress.']);
        }

        return $reserved;
    }

    private function saveAccount(BillstackAccount $account, mixed $data): BillstackAccount
    {
        $valid = is_array($data) && is_string($data['reference'] ?? null)
            && strlen($data['reference']) <= 128 && trim($data['reference']) !== ''
            && (! isset($data['merchant_reference']) || $data['merchant_reference'] === $account->reference);
        $accounts = $valid && is_array($data['account'] ?? null) ? $data['account'] : [];
        foreach ($accounts as $bank) {
            if (! is_array($bank) || ($bank['bank_id'] ?? null) !== $account->bank
                || ! is_string($bank['account_number'] ?? null) || ! preg_match('/\A[0-9]{10}\z/', $bank['account_number'])
                || ! is_string($bank['account_name'] ?? null) || trim($bank['account_name']) === '') {
                continue;
            }

            $account->update([
                'provider_reference' => $data['reference'],
                'account_number' => $bank['account_number'],
                'account_name' => Str::limit($bank['account_name'], 255, ''),
                'bank_name' => BillstackAccount::BANKS[$account->bank],
            ]);

            return $account;
        }

        throw ValidationException::withMessages(['funding' => 'BillStack did not return account details for the selected bank.']);
    }

    public function credit(array $event): void
    {
        $session = $event['transaction_ref'] ?? $event['wiaxy_ref'] ?? null;
        $reference = $event['merchant_reference'] ?? $event['reference'] ?? null;
        $number = data_get($event, 'account.account_number');
        $amount = $this->amount($event['amount'] ?? null);
        abort_unless(is_string($session) && preg_match('/\A[A-Za-z0-9_-]{1,128}\z/', $session)
            && (! isset($event['wiaxy_ref']) || $event['wiaxy_ref'] === $session)
            && is_string($reference) && $reference !== '' && strlen($reference) <= 128
            && is_string($number) && preg_match('/\A[0-9]{10}\z/', $number) && $amount !== null, 422);

        ProviderResponseLogger::event('billstack', 'Payment notification received.', ['session_id' => $session, 'amount_naira' => Money::decimal($amount)]);

        if (DB::table('billstack_payments')->where('session_id', $session)->exists()) {
            ProviderResponseLogger::event('billstack', 'Payment already credited.', ['session_id' => $session]);

            return;
        }
        try {
            $response = $this->client->post('getTransaction', ['session_id' => $session]);
        } catch (ConnectionException) {
            abort(503, 'BillStack could not confirm the payment.');
        }
        $verified = $response->json('data');
        abort_unless($response->successful() && $response->json('status') === true && is_array($verified)
            && (($verified['status'] ?? null) === 'PAID' && ($verified['method'] ?? null) === 'INWARD'
                || ($verified['status'] ?? null) === 'SUCCESS' && ($verified['is_settled'] ?? null) === true),
            503, 'Payment is awaiting confirmation.');
        $bank = $verified['bank'] ?? null;
        abort_unless(is_string($bank) && isset(BillstackAccount::BANKS[$bank])
            && ($verified['session_id'] ?? $verified['transaction_ref'] ?? null) === $session
            && (! isset($verified['transaction_ref']) || $verified['transaction_ref'] === $session)
            && ($verified['nuban'] ?? null) === $number
            && in_array($verified['method'] ?? null, ['TRANSFER', 'INWARD'], true)
            && $this->amount($verified['amount'] ?? null) === $amount, 422);

        $account = BillstackAccount::query()->where('bank', $bank)->where('account_number', $number)->first();
        if ($account === null) {
            $email = $verified['email'] ?? $verified['customer'] ?? null;
            $ownerId = is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)
                ? User::query()->where('email', $email)->value('id') : null;
            if ($ownerId !== null) {
                $account = BillstackAccount::query()->where('user_id', $ownerId)->where('bank', $bank)
                    ->whereNull('account_number')->first();
            }
        }
        abort_if($account === null, 503, 'The virtual account is awaiting confirmation.');
        $references = array_filter([$account->reference, $account->provider_reference]);
        abort_unless(in_array($reference, $references, true)
            && in_array($verified['reference'] ?? null, $references, true), 422);

        $credit = DB::transaction(function () use ($account, $session, $amount): ?WalletTransaction {
            $owner = User::query()->lockForUpdate()->findOrFail($account->user_id);
            if (DB::table('billstack_payments')->where('session_id', $session)->exists()) {
                return null;
            }
            $feeBasisPoints = Money::parse(SiteSetting::walletFundingFeePercent());
            $fee = intdiv($amount * $feeBasisPoints + 5000, 10000);
            $netAmount = $amount - $fee;
            $oldBalance = $owner->wallet_balance;
            abort_if($oldBalance > Money::MAX_MINOR - $netAmount, 503, 'Wallet balance limit reached.');
            $owner->wallet_balance += $netAmount;
            $owner->save();

            $credit = WalletTransaction::create([
                'reference' => (string) Str::ulid(), 'request_key' => (string) Str::uuid(),
                'user_id' => $owner->id, 'actor_id' => $owner->id, 'service' => 'BillStack wallet funding',
                'type' => 'credit', 'status' => 'completed', 'amount' => $netAmount,
                'old_balance' => $oldBalance, 'new_balance' => $owner->wallet_balance,
                'reason' => $fee === 0 ? 'BillStack virtual account deposit'
                    : 'BillStack deposit of ₦'.Money::format($amount).' less funding fee of ₦'.Money::format($fee),
            ]);
            DB::table('billstack_payments')->insert([
                'billstack_account_id' => $account->id, 'session_id' => $session,
                'wallet_transaction_id' => $credit->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $credit;
        }, 3);

        ProviderResponseLogger::event('billstack', $credit ? 'Wallet credited.' : 'Payment already credited.', [
            'session_id' => $session, 'amount_naira' => Money::decimal($amount), 'bank' => $bank, 'wallet_reference' => $credit?->reference,
            'fee_naira' => $credit === null ? null : Money::decimal($amount - $credit->amount),
            'credited_naira' => $credit === null ? null : Money::decimal($credit->amount),
        ]);
    }

    private function amount(mixed $amount): ?int
    {
        if ((! is_string($amount) && ! is_int($amount) && ! is_float($amount))
            || ! preg_match(Money::INPUT_PATTERN, (string) $amount)) {
            return null;
        }
        $minor = Money::parse((string) $amount);

        return $minor > 0 ? $minor : null;
    }
}
