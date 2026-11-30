<?php

namespace Tests\Feature;

use App\Models\AdminAudit;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\Models\User;
use App\RefundServiceRequest;
use App\SubmitServiceRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceRequestRefundTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_table_shows_all_user_inputs_and_private_proof_links(): void
    {
        $records = [
            ServiceRequest::factory()->create(['service' => 'validations', 'method' => 'nin', 'payload' => ['nin' => '01234567890']]),
            ServiceRequest::factory()->create(['service' => 'delinking', 'method' => 'nin', 'payload' => ['nin' => '12345678901']]),
            ServiceRequest::factory()->create(['service' => 'ipe-clearing', 'method' => 'tracking', 'payload' => ['tracking_id' => 'ABC123DEF456GH7']]),
            ServiceRequest::factory()->create(['service' => 'mod-ipe', 'method' => 'tracking', 'payload' => ['tracking_id' => 'XYZ123DEF456GH7']]),
            ServiceRequest::factory()->create(['service' => 'bvn-retrieval', 'method' => 'phone', 'payload' => ['phone' => '08012345678', 'full_name' => 'Taylor Example']]),
            ServiceRequest::factory()->create(['service' => 'bvn-retrieval', 'method' => 'crm', 'payload' => ['agent_code' => 'AG001', 'ticket_id' => 'TKT001', 'bms_ticket' => 'BMS001'], 'screenshot_path' => 'private/proof.png']),
        ];
        $this->actingAs(User::factory()->administrator()->create());
        $page = $this->get(route('admin.requests'))->assertOk()->assertSee('Submitted inputs')->assertSee('Reply to user');
        foreach ($records as $record) {
            foreach ($record->inputDetails() as $value) {
                $page->assertSee($value);
            }
        }
        $page->assertSee(route('service-requests.proof', $records[5]), false);
    }

    public function test_failed_audit_rolls_back_the_refund_and_status_change(): void
    {
        $record = $this->paidRequest();
        $admin = User::factory()->administrator()->create();
        AdminAudit::creating(function (): void {
            throw new \RuntimeException('Audit unavailable');
        });
        try {
            app(RefundServiceRequest::class)->refund($admin, $record->id);
            $this->fail('Refund succeeded without audit.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        } finally {
            AdminAudit::flushEventListeners();
        }
        $this->assertSame(37500, $record->user->fresh()->wallet_balance);
        $this->assertSame('pending', $record->fresh()->status);
        $this->assertSame(0, $record->fresh()->revision);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_admin_table_escapes_submitted_inputs_and_replies(): void
    {
        $record = ServiceRequest::factory()->create(['service' => 'bvn-retrieval', 'method' => 'phone', 'payload' => ['phone' => '08012345678', 'full_name' => '<img src=x onerror=alert(1)>'], 'reply' => '<script>alert(1)</script>']);
        $this->actingAs(User::factory()->administrator()->create());
        $this->get(route('admin.requests'))->assertOk()
            ->assertSee('<img src=x onerror=alert(1)>')->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    private function paidRequest(int $price = 12500): ServiceRequest
    {
        ServicePrice::factory()->create(['service' => 'validations', 'method' => 'nin', 'amount' => $price]);

        return app(SubmitServiceRequest::class)->create(User::factory()->create(['wallet_balance' => 50000]), 'validations', 'nin', ['nin' => '01234567890'], (string) Str::uuid());
    }
}
