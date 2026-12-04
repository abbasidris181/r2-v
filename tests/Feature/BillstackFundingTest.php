<?php

namespace Tests\Feature;

use App\Models\BillstackAccount;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BillstackFundingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.billstack.url' => 'https://billstack.example.test/v2', 'services.billstack.secret_key' => 'test-billstack-secret']);
        Http::preventStrayRequests();
    }

    #[TestWith(['9PSB'])]
    #[TestWith(['PALMPAY'])]
    public function test_reservation_is_bank_specific_and_repeated_submission_reuses_the_account(string $bank): void
    {
        $user = User::factory()->create(['phone' => '+2348012345678', 'nin' => '01234567890']);
        $this->actingAs($user);
        Http::fake(['https://billstack.example.test/v2/thirdparty/generateVirtualAccount/' => Http::response([
            'status' => true, 'data' => ['reference' => 'provider-ref', 'account' => [
                ['bank_id' => $bank, 'account_number' => '0123456789', 'account_name' => $user->name],
            ]],
        ])]);
        $identity = $bank === 'PALMPAY' ? ['idType' => 'nin', 'idNumber' => '01234567890'] : [];

        $this->post(route('wallet.billstack.reserve', $bank), $identity)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('wallet.billstack.reserve', $bank), $identity)->assertRedirect()->assertSessionHasNoErrors();
        $account = BillstackAccount::sole();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer test-billstack-secret')
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->data() === [
                'reference' => $account->reference,
                'email' => $user->email, 'phone' => '08012345678', 'firstName' => $user->first_name, 'lastName' => $user->surname,
                'bank' => $bank,
            ] + $identity);

        $this->get(route('dashboard', ['funding' => 1]))->assertOk()->assertSee('0123456789')
            ->assertDontSee('Wema')->assertDontSee('Monnify')->assertDontSee('Monielinks');
    }

    public function test_palmpay_reservation_error_is_displayed_after_redirect(): void
    {
        $user = User::factory()->create(['phone' => '+2348012345678', 'nin' => '01234567890']);
        Http::fake(['https://billstack.example.test/v2/thirdparty/generateVirtualAccount/' => Http::response([
            'status' => false,
        ], 422)]);

        $dashboard = route('dashboard', ['funding' => 1]);
        $this->actingAs($user)->from($dashboard)->followingRedirects()
            ->post(route('wallet.billstack.reserve', 'PALMPAY'), ['idType' => 'nin', 'idNumber' => '01234567890'])
            ->assertOk()->assertSee('BillStack could not reserve the account. Check your details and try again.');
        Http::assertSentCount(1);
    }

    public function test_palmpay_identity_rejection_over_http_200_allows_a_new_attempt(): void
    {
        $user = User::factory()->create(['phone' => '+2348012345678', 'nin' => '01234567890']);
        Http::fake(['https://billstack.example.test/v2/thirdparty/generateVirtualAccount/' => Http::sequence()
            ->push(['status' => false, 'message' => 'PalmPay: LicenseNumber verification failed'])
            ->push(['status' => true, 'data' => ['reference' => 'provider-ref', 'account' => [
                ['bank_id' => 'PALMPAY', 'account_number' => '0123456789', 'account_name' => $user->name],
            ]]])]);

        $dashboard = route('dashboard', ['funding' => 1]);
        $this->actingAs($user)->from($dashboard)->followingRedirects()
            ->post(route('wallet.billstack.reserve', 'PALMPAY'), ['idType' => 'nin', 'idNumber' => '01234567890'])
            ->assertOk()->assertSee('PalmPay could not verify the supplied NIN or BVN.');
        $account = BillstackAccount::sole();
        $this->assertFalse($account->generation_attempted);

        $this->post(route('wallet.billstack.reserve', 'PALMPAY'), ['idType' => 'nin', 'idNumber' => '01234567890'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('0123456789', $account->refresh()->account_number);
        Http::assertSentCount(2);
    }

    public function test_palmpay_retry_uses_selected_bvn_after_provider_reports_account_not_found(): void
    {
        $user = User::factory()->create(['phone' => '+2348012345678', 'nin' => '01234567890']);
        BillstackAccount::create([
            'user_id' => $user->id, 'bank' => 'PALMPAY', 'reference' => 'merchant-ref', 'generation_attempted' => true,
        ]);
        Http::fake([
            'https://billstack.example.test/v2/thirdparty/getVirtualAccount/' => Http::response(['status' => false, 'message' => 'Account not found']),
            'https://billstack.example.test/v2/thirdparty/generateVirtualAccount/' => Http::response([
                'status' => true, 'data' => ['reference' => 'provider-ref', 'account' => [
                    ['bank_id' => 'PALMPAY', 'account_number' => '0123456789', 'account_name' => $user->name],
                ]],
            ]),
        ]);

        $this->actingAs($user)->post(route('wallet.billstack.reserve', 'PALMPAY'), [
            'idType' => 'bvn', 'idNumber' => '99999999999',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/generateVirtualAccount/')
            && $request['idType'] === 'bvn' && $request['idNumber'] === '99999999999');
        $this->assertSame('0123456789', BillstackAccount::sole()->account_number);
    }

    public function test_signed_webhook_verifies_the_settled_payment_and_credits_once(): void
    {
        $owner = User::factory()->create(['wallet_balance' => 1000]);
        BillstackAccount::create([
            'user_id' => $owner->id, 'bank' => '9PSB', 'reference' => 'merchant-ref',
            'provider_reference' => 'provider-ref', 'account_number' => '0123456789', 'account_name' => $owner->name,
        ]);
        Http::fake(['https://billstack.example.test/v2/thirdparty/getTransaction/' => Http::response([
            'status' => true, 'data' => [
                'reference' => 'provider-ref', 'session_id' => 'interbank-ref', 'transaction_ref' => 'interbank-ref',
                'status' => 'SUCCESS', 'is_settled' => true, 'method' => 'TRANSFER',
                'bank' => '9PSB', 'nuban' => '0123456789', 'amount' => 5000,
            ],
        ])]);

        $this->deliver('invalid')->assertUnauthorized();
        Http::assertNothingSent();
        $this->deliver()->assertExactJson(['status' => true, 'message' => 'successful']);
        $this->deliver()->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data() === ['session_id' => 'interbank-ref']);
        $this->assertSame(501000, $owner->fresh()->wallet_balance);
        $this->assertSame(500000, WalletTransaction::sole()->amount);
        $this->assertDatabaseCount('billstack_payments', 1);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_paid_inward_payment_credits_the_matching_wallet_once(bool $accountNumberSaved): void
    {
        $owner = User::factory()->create(['wallet_balance' => 0]);
        BillstackAccount::create([
            'user_id' => $owner->id, 'bank' => '9PSB', 'reference' => 'merchant-ref',
            'provider_reference' => 'provider-ref', 'account_number' => $accountNumberSaved ? '0123456789' : null,
        ]);
        Http::fake(['https://billstack.example.test/v2/thirdparty/getTransaction/' => Http::response([
            'status' => true, 'data' => [
                'reference' => 'provider-ref', 'session_id' => 'interbank-ref', 'transaction_ref' => 'interbank-ref',
                'status' => 'PAID', 'is_settled' => false, 'method' => 'INWARD',
                'bank' => '9PSB', 'nuban' => '0123456789', 'amount' => 5000, 'email' => $owner->email,
            ],
        ])]);

        $this->deliver()->assertOk();
        $this->deliver()->assertOk();
        Http::assertSentCount(1);
        $this->assertSame(500000, $owner->fresh()->wallet_balance);
        $this->assertDatabaseCount('billstack_payments', 1);
    }

    public function test_admin_funding_fee_is_deducted_once_from_the_deposit(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->post(route('admin.settings.save'), ['walletFundingFeePercent' => '2.50'])
            ->assertRedirectToRoute('admin.settings')->assertSessionHasNoErrors();
        $this->post(route('admin.settings.save'), ['walletFundingFeePercent' => '101'])
            ->assertSessionHasErrors('walletFundingFeePercent');
        $this->assertSame('2.50', SiteSetting::walletFundingFeePercent());

        $owner = User::factory()->create(['wallet_balance' => 0]);
        BillstackAccount::create([
            'user_id' => $owner->id, 'bank' => '9PSB', 'reference' => 'merchant-ref',
            'provider_reference' => 'provider-ref', 'account_number' => '0123456789',
        ]);
        Http::fake(['https://billstack.example.test/v2/thirdparty/getTransaction/' => Http::response([
            'status' => true, 'data' => [
                'reference' => 'provider-ref', 'session_id' => 'interbank-ref',
                'status' => 'PAID', 'is_settled' => false, 'method' => 'INWARD',
                'bank' => '9PSB', 'nuban' => '0123456789', 'amount' => 5000,
            ],
        ])]);

        $this->deliver()->assertOk();
        $this->deliver()->assertOk();

        $this->assertSame(487500, $owner->refresh()->wallet_balance);
        $this->assertSame(487500, WalletTransaction::sole()->amount);
        $this->assertDatabaseCount('billstack_payments', 1);
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertSee('2.50% funding fee');
    }

    public function test_unsettled_payments_are_not_credited(): void
    {
        Http::fake(['https://billstack.example.test/v2/thirdparty/getTransaction/' => Http::response([
            'status' => true, 'data' => ['status' => 'SUCCESS', 'is_settled' => false],
        ])]);

        $this->deliver()->assertServiceUnavailable();
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_retired_gateways_have_no_routes_or_admin_settings(): void
    {
        $this->actingAs(User::factory()->administrator()->create());

        foreach (['monnify', 'monielinks'] as $gateway) {
            $this->post('/api/payments/'.$gateway.'/webhook')->assertNotFound();
            $this->post('/wallet/'.$gateway.'/account')->assertNotFound();
            $this->post('/admin/settings/'.$gateway)->assertNotFound();
        }

        $this->get(route('admin.settings'))->assertOk()->assertDontSee('Monnify')->assertDontSee('Monielinks');
    }

    private function deliver(?string $signature = null): TestResponse
    {
        $timestamp = (string) now()->timestamp;
        $body = json_encode([
            'event' => 'PAYMENT_NOTIFICATION', 'data' => [
                'type' => 'RESERVED_ACCOUNT_TRANSACTION', 'merchant_reference' => 'merchant-ref',
                'transaction_ref' => 'interbank-ref', 'amount' => '5000.00', 'account' => ['account_number' => '0123456789'],
            ],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', route('billstack.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WIAXY_TIMESTAMP' => $timestamp,
            'HTTP_X_WIAXY_SIGNATURE_256' => $signature ?? hash_hmac('sha256', $timestamp.'.'.$body, 'test-billstack-secret'),
        ], $body);
    }
}
