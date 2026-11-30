<?php

namespace Tests\Feature;

use App\Models\AdminAudit;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\Models\User;
use App\SubmitServiceRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ManualServiceRequestsTest extends TestCase
{
    use LazilyRefreshDatabase;

    /** @return array<string, array{string, class-string, array<string, string>, array<string, string>, string}> */
    public static function serviceForms(): array
    {
        return [
            'validations' => ['validations', NinValidation::class, [], ['nin' => '01234567890'], 'nin'],
            'delinking' => ['delinking', Delinking::class, [], ['nin' => '01234567890'], 'nin'],
            'ipe clearing' => ['ipe-clearing', IpeRequest::class, ['service' => 'ipe-clearing'], ['trackingId' => 'ABC123DEF456GH7'], 'tracking'],
            'mod ipe' => ['mod-ipe', IpeRequest::class, ['service' => 'mod-ipe'], ['trackingId' => 'ABC123DEF456GH7'], 'tracking'],
            'bvn phone' => ['bvn-retrieval', BvnRetrieval::class, [], ['phone' => '08012345678', 'fullName' => 'Taylor Example'], 'phone'],
        ];
    }

    public function test_crm_proof_is_kept_private_and_accessible_only_to_owner_or_authorized_admin(): void
    {
        ServicePrice::factory()->create(['service' => 'bvn-retrieval', 'method' => 'crm', 'amount' => 0]);
        Storage::fake('local');
        $owner = User::factory()->create();
        $record = app(SubmitServiceRequest::class)->create($owner, 'bvn-retrieval', 'crm', ['agent_code' => 'AG001', 'ticket_id' => 'TKT001', 'bms_ticket' => 'BMS001'], (string) Str::uuid(), UploadedFile::fake()->image('proof.png'));
        Storage::disk('local')->assertExists($record->screenshot_path);
        $this->assertStringStartsWith('service-request-proofs/'.$owner->id.'/', $record->screenshot_path);
        $url = route('service-requests.proof', $record);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($owner)->get($url)->assertOk()->assertDownload('proof-'.$record->reference.'.png');
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs(User::factory()->staff()->create())->get($url)->assertNotFound();
        $this->actingAs(User::factory()->administrator()->create())->get($url)->assertOk();
        $this->get(route('admin.requests.show', ['requestId' => $record->id]))->assertOk()->assertSee('AG001')->assertSee('TKT001')->assertSee('BMS001')->assertSee('Download screenshot proof');
    }

    public function test_input_and_replies_are_encrypted_and_not_serialized(): void
    {
        $record = ServiceRequest::factory()->create(['payload' => ['nin' => '01234567890'], 'reply' => 'Sensitive reply example']);
        $stored = DB::table('service_requests')->where('id', $record->id)->first();
        $this->assertSame(['nin' => '01234567890'], json_decode(Crypt::decryptString($stored->payload), true));
        $this->assertSame('Sensitive reply example', Crypt::decryptString($stored->reply));
        $this->assertSame('01234567890', $record->fresh()->payload['nin']);
        $this->assertArrayNotHasKey('payload', $record->toArray());
        $this->assertArrayNotHasKey('reply', $record->toArray());
        $this->assertArrayNotHasKey('screenshot_path', $record->toArray());
    }

    public function test_repeat_submission_uses_one_reference_and_charges_the_original_price_once(): void
    {
        $owner = User::factory()->create(['wallet_balance' => 25000]);
        $price = ServicePrice::factory()->create(['service' => 'validations', 'method' => 'nin', 'amount' => 25000]);
        $key = (string) Str::uuid();
        $action = app(SubmitServiceRequest::class);
        $first = $action->create($owner, 'validations', 'nin', ['nin' => '01234567890'], $key);
        $price->update(['amount' => 30000]);
        $repeat = $action->create($owner, 'validations', 'nin', ['nin' => '01234567890'], $key);
        $this->assertSame($first->id, $repeat->id);
        $this->assertSame(25000, $repeat->quoted_price);
        $this->assertSame(0, $owner->fresh()->wallet_balance);
        $this->assertDatabaseCount('wallet_transactions', 1);
        $this->assertDatabaseCount('service_requests', 1);
        $this->assertDatabaseCount('admin_audits', 1);
        try {
            $action->create($owner, 'validations', 'nin', ['nin' => '12345678901'], $key);
            $this->fail('Changed repeated request was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serviceAvailability', $exception->errors());
        }
        $this->assertDatabaseCount('service_requests', 1);
    }

    public function test_duplicate_crm_submission_does_not_store_the_proof_twice(): void
    {
        ServicePrice::factory()->create(['service' => 'bvn-retrieval', 'method' => 'crm', 'amount' => 0]);
        Storage::fake('local');
        $owner = User::factory()->create();
        $proof = UploadedFile::fake()->image('proof.png');
        $key = (string) Str::uuid();
        $action = app(SubmitServiceRequest::class);
        $input = ['agent_code' => 'A1', 'ticket_id' => 'T1', 'bms_ticket' => 'B1'];
        $first = $action->create($owner, 'bvn-retrieval', 'crm', $input, $key, $proof);
        $again = $action->create($owner, 'bvn-retrieval', 'crm', $input, $key, $proof);
        $this->assertSame($first->id, $again->id);
        $this->assertCount(1, Storage::disk('local')->allFiles('service-request-proofs'));
    }

    public function test_request_and_private_proof_are_removed_if_auditing_fails(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['wallet_balance' => 50000]);
        ServicePrice::factory()->create(['service' => 'bvn-retrieval', 'method' => 'crm', 'amount' => 12500]);
        AdminAudit::creating(function (): void {
            throw new \RuntimeException('Audit unavailable');
        });
        try {
            app(SubmitServiceRequest::class)->create($owner, 'bvn-retrieval', 'crm', ['agent_code' => 'A1', 'ticket_id' => 'T1', 'bms_ticket' => 'B1'], (string) Str::uuid(), UploadedFile::fake()->image('proof.png'));
            $this->fail('A request was committed without its audit.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        } finally {
            AdminAudit::flushEventListeners();
        }
        $this->assertDatabaseCount('service_requests', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles('service-request-proofs'));
        $this->assertSame(50000, $owner->fresh()->wallet_balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_explicit_zero_price_records_a_free_submission_without_changing_balance(): void
    {
        ServicePrice::factory()->create(['service' => 'validations', 'method' => 'nin', 'amount' => 0]);
        $owner = User::factory()->create(['wallet_balance' => 0]);
        $record = app(SubmitServiceRequest::class)->create($owner, 'validations', 'nin', ['nin' => '01234567890'], (string) Str::uuid());
        $this->assertSame(0, $owner->fresh()->wallet_balance);
        $this->assertSame(0, $record->walletTransaction->amount);
        $this->assertSame(0, $record->quoted_price);
        $this->assertDatabaseCount('service_requests', 1);
    }
}
