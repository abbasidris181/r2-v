<?php

namespace Tests\Feature;

use App\Models\BvnVerificationRecord;
use App\Models\NinVerificationRecord;
use App\Models\ServicePrice;
use App\Models\SlipPurchase;
use App\Models\User;
use App\Models\VerificationRecord;
use App\NinSlipRenderer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class SlipPricingTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['nin'])]
    #[TestWith(['bvn'])]
    public function test_paid_slips_charge_once_and_allow_free_repeat_downloads(string $kind): void
    {
        $user = User::factory()->create(['wallet_balance' => 100000]);
        $record = $this->record($kind, $user);
        $slip = $kind === 'nin' ? 'premium' : 'plastic';
        $route = $kind === 'nin' ? 'nin.v1.slip' : 'bvn.slip';
        $resultRoute = $kind === 'nin' ? 'nin.v1.result' : 'bvn.result';
        $pricing = ServicePrice::factory()->create(['service' => $kind.'-slips', 'method' => $slip, 'amount' => 7500]);
        $url = route($route, ['verification' => $record->reference, 'slip' => $slip]);
        $this->actingAs($user);
        $this->get(route($resultRoute, ['verification' => $record->reference]))->assertOk()->assertSee('₦75.00')->assertSee('Buy &amp; download', false);
        $this->get($url)->assertForbidden();
        $this->assertSame(100000, $user->fresh()->wallet_balance);

        $this->post($url, ['expected_price' => '7500'])->assertOk();

        $this->assertSame(92500, $user->fresh()->wallet_balance);
        $purchase = SlipPurchase::query()->sole();
        $this->assertSame(7500, $purchase->price);
        $this->assertDatabaseHas('wallet_transactions', ['id' => $purchase->wallet_transaction_id, 'type' => 'service_debit', 'amount' => '75.00']);
        $this->post($url, ['expected_price' => '7500'])->assertOk();
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('slip_purchases', 1);
        $this->assertSame(92500, $user->fresh()->wallet_balance);

        $pricing->update(['amount' => null]);
        $this->get($url)->assertOk();
        $this->get(route($resultRoute, ['verification' => $record->reference]))->assertOk()->assertSee('Purchased');
        $this->assertSame(92500, $user->fresh()->wallet_balance);
    }

    #[TestWith(['nin', 'insufficient-balance'])]
    #[TestWith(['bvn', 'insufficient-balance'])]
    #[TestWith(['nin', 'price-changed'])]
    #[TestWith(['bvn', 'price-changed'])]
    #[TestWith(['nin', 'unavailable'])]
    #[TestWith(['bvn', 'unavailable'])]
    public function test_failed_purchases_do_not_debit_wallets(string $kind, string $scenario): void
    {
        $user = User::factory()->create(['wallet_balance' => $scenario === 'insufficient-balance' ? 100 : 100000]);
        $record = $this->record($kind, $user);
        $slip = $kind === 'nin' ? 'premium' : 'plastic';
        $route = $kind === 'nin' ? 'nin.v1.slip' : 'bvn.slip';
        $resultRoute = $kind === 'nin' ? 'nin.v1.result' : 'bvn.result';
        ServicePrice::factory()->create(['service' => $kind.'-slips', 'method' => $slip, 'amount' => $scenario === 'unavailable' ? null : 7500]);
        $this->actingAs($user);
        $resultUrl = route($resultRoute, ['verification' => $record->reference]);

        $this->from($resultUrl)->post(route($route, ['verification' => $record->reference, 'slip' => $slip]), [
            'expected_price' => $scenario === 'price-changed' ? '0' : '7500',
        ])->assertRedirect($resultUrl)->assertSessionHasErrors('slipDownload');

        $this->assertSame($scenario === 'insufficient-balance' ? 100 : 100000, $user->fresh()->wallet_balance);
        $this->assertDatabaseCount('slip_purchases', 0);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    #[TestWith(['nin'])]
    #[TestWith(['bvn'])]
    public function test_slip_purchases_require_authentication_and_record_ownership(string $kind): void
    {
        $owner = User::factory()->create(['wallet_balance' => 100000]);
        $record = $this->record($kind, $owner);
        $slip = $kind === 'nin' ? 'premium' : 'plastic';
        $route = $kind === 'nin' ? 'nin.v1.slip' : 'bvn.slip';
        ServicePrice::factory()->create(['service' => $kind.'-slips', 'method' => $slip, 'amount' => 7500]);
        $url = route($route, ['verification' => $record->reference, 'slip' => $slip]);

        $this->post($url, ['expected_price' => '7500'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['wallet_balance' => 100000]))->post($url, ['expected_price' => '7500'])->assertNotFound();
        $this->actingAs($owner);
        $record->update(['status' => 'failed']);
        $this->post($url, ['expected_price' => '7500'])->assertNotFound();

        $this->assertSame(100000, $owner->fresh()->wallet_balance);
        $this->assertDatabaseCount('slip_purchases', 0);
    }

    public function test_failed_slip_rendering_does_not_charge_the_wallet(): void
    {
        $user = User::factory()->create(['wallet_balance' => 100000]);
        $record = NinVerificationRecord::factory()->for($user)->create();
        ServicePrice::factory()->create(['service' => 'nin-slips', 'method' => 'premium', 'amount' => 7500]);
        $this->mock(NinSlipRenderer::class)->shouldReceive('render')->once()->andThrow(new RuntimeException('Rendering failed'));
        $this->actingAs($user);

        $this->post(route('nin.v1.slip', ['verification' => $record->reference, 'slip' => 'premium']), ['expected_price' => '7500'])->assertServerError();

        $this->assertSame(100000, $user->fresh()->wallet_balance);
        $this->assertDatabaseCount('slip_purchases', 0);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    private function record(string $kind, User $user): VerificationRecord
    {
        return $kind === 'nin' ? NinVerificationRecord::factory()->for($user)->create() : BvnVerificationRecord::factory()->for($user)->create();
    }
}
