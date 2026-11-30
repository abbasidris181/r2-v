<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTransaction;
use App\WalletAdjustment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['users', false])]
    #[TestWith(['agent', false])]
    #[TestWith(['staff', false])]
    #[TestWith(['super_admin', true])]
    public function test_role_access_matrix(string $role, bool $admin): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);
        $this->assertSame($admin, Gate::allows('access-admin'));
        $this->get(route('admin.dashboard'))->assertStatus($admin ? 200 : 403);
        $user->is_active = false;
        $user->save();
        $this->assertFalse(Gate::allows('access-admin'));
    }

    public function test_staff_hidden_fields_are_absent_from_views_and_public_state(): void
    {
        $this->actingAs(User::factory()->staff(['users.view', 'dashboard.view'])->create());
        $customer = User::factory()->create();
        $this->get(route('admin.users.show', ['userId' => $customer->id]))->assertForbidden();
    }

    public function test_privileged_fields_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();
        $user->fill(['role' => 'super_admin', 'staff_permissions' => ['prices.edit'], 'normalized_phone' => '2348000000000'])->save();
        $this->assertSame('users', $user->fresh()->role);
        $this->assertNull($user->fresh()->staff_permissions);
        $this->assertNotSame('2348000000000', $user->fresh()->normalized_phone);
    }

    #[TestWith(['users'])]
    #[TestWith(['staff'])]
    public function test_unauthorized_roles_cannot_adjust_balances(string $role): void
    {
        $sender = User::factory()->create(['role' => $role, 'wallet_balance' => 10000]);
        $recipient = User::factory()->create();
        try {
            app(WalletAdjustment::class)->apply($sender, $recipient->id, 'credit', '5', 'Not allowed', (string) Str::uuid());
            $this->fail('Unauthorized adjustment succeeded.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(0, $recipient->fresh()->wallet_balance);
        }
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_transfer_route_and_navigation_are_removed_for_administrators(): void
    {
        $this->actingAs(User::factory()->administrator()->create());

        $this->get('/wallet/transfer')->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Transfer from wallet');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Transfer from wallet');
    }

    public function test_past_wallet_transfers_remain_visible_in_transaction_history(): void
    {
        $transaction = WalletTransaction::factory()->create([
            'type' => 'transfer_credit',
            'service' => 'Wallet transfer received',
            'transfer_reference' => (string) Str::ulid(),
        ]);

        $this->actingAs($transaction->user);
        $this->get(route('transactions'))->assertOk()
            ->assertSee($transaction->reference)->assertSee($transaction->transfer_reference);
    }
}
