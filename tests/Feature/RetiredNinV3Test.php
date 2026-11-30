<?php

namespace Tests\Feature;

use App\Models\NinVerificationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetiredNinV3Test extends TestCase
{
    use RefreshDatabase;

    public function test_nin_v3_is_removed_from_customer_and_admin_pages(): void
    {
        $administrator = User::factory()->administrator()->create();
        $record = NinVerificationRecord::factory()->for($administrator)->create(['version' => 'v3']);
        $this->actingAs($administrator);

        $this->get('/nin/v3')->assertNotFound();
        $this->post('/nin/v3')->assertNotFound();
        $this->get('/nin/v3/results/'.$record->reference)->assertNotFound();
        $this->get('/nin/v3/results/'.$record->reference.'/slips/regular')->assertNotFound();
        $this->get('/admin/requests/service/nin-v3')->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('NIN-V3');
        $this->get(route('admin.prices'))->assertOk()->assertDontSee('NIN V3');
        $this->get(route('admin.availability'))->assertOk()->assertDontSee('NIN V3');
        $this->assertModelExists($record);
        $this->assertModelExists($record->walletTransaction);
    }
}
