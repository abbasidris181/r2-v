<?php

namespace Tests\Feature;

use App\Jobs\CheckInstantIpeStatus;
use App\Jobs\SubmitInstantIpeRequest;
use App\Models\AdminAudit;
use App\Models\BvnVerificationRecord;
use App\Models\InstantIpeRequest;
use App\Models\InstantIpeSubmission;
use App\Models\NinVerificationRecord;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\Models\User;
use App\ServiceAvailability;
use App\ServiceCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class NativePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_service_pages_render_with_native_forms(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            'dashboard', 'transactions', 'complaints', 'nin.v1', 'nin.v2',
            'bvn.verify', 'bvn.v2', 'bvn.retrieval', 'bvn.modification', 'bvn.onboarding',
            'demographics.search', 'personalization', 'nin.modification', 'ipe.clearing',
            'ipe.mod', 'ipe.instant', 'validations', 'delinking',
        ] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('/livewire/', false);
        }
    }

    public function test_admin_overview_shows_only_site_settings_activity(): void
    {
        $admin = User::factory()->administrator()->create();
        AdminAudit::factory()->for($admin, 'actor')->create(['event' => 'settings.updated']);
        AdminAudit::factory()->count(10)->for($admin, 'actor')->create(['event' => 'service_request.submitted']);
        AdminAudit::factory()->for($admin, 'actor')->create(['event' => 'prices.updated']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Site settings updated')
            ->assertDontSee('service request submitted')
            ->assertDontSee('prices updated');
    }

    public function test_admin_pages_and_separate_settings_forms(): void
    {
        $administrator = User::factory()->administrator()->create();
        $customer = User::factory()->create();
        $manual = ServiceRequest::factory()->for($customer)->create();
        $this->actingAs($administrator);

        foreach (['admin.dashboard', 'admin.prices', 'admin.availability', 'admin.settings', 'admin.requests', 'admin.transactions', 'admin.users'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('/livewire/', false);
        }
        $this->get(route('admin.requests.show', $manual->id))->assertOk();
        $this->get(route('admin.users.show', $customer->id))->assertOk();
        $this->get(route('admin.requests.service', 'nin-v2'))->assertOk();
        $this->get('/nin/modification/second')->assertNotFound();

        $prices = [];
        foreach (ServiceCatalog::pricedGroups() as $service => $group) {
            $prices[$service] = array_fill_keys(array_keys($group['methods']), null);
        }
        $prices['bvn-verification-v2']['phone'] = '150.50';
        $this->post(route('admin.prices.save'), ['prices' => $prices])->assertRedirectToRoute('admin.prices');
        $this->assertSame(15050, ServicePrice::amountFor('bvn-verification-v2', 'phone'));
        $this->post(route('admin.availability.save'), [
            'visibility' => array_fill_keys(array_keys(ServiceCatalog::all()), '1'),
            'methods' => ['bvn-verification-v2' => ['phone' => '1']],
        ])->assertRedirectToRoute('admin.availability');
        $this->assertSame(15050, ServicePrice::amountFor('bvn-verification-v2', 'phone'));
        $this->assertFalse(ServiceAvailability::canSubmit('bvn-verification-v2', 'phone'));
        $this->assertTrue(ServiceAvailability::canSubmit('bvn-verification-v2', 'bvn'));

        $this->actingAs($customer)->post(route('admin.prices.save'), ['prices' => $prices])->assertForbidden();
    }

    public function test_verification_form_switches_methods_and_uses_the_versioned_provider(): void
    {
        $this->actingAs(User::factory()->create(['wallet_balance' => 5000]));
        ServicePrice::factory()->create(['service' => 'bvn-verification-v2', 'method' => 'phone', 'amount' => 2000]);
        config(['services.verify.url' => 'https://verify.example.test', 'services.verify.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake(['https://verify.example.test/api/v1/bvn-by-phone' => Http::response([
            'status' => true,
            'message' => ['idNumber' => '01234567890', 'firstName' => 'Test', 'lastName' => 'User'],
        ])]);
        $this->post(route('bvn.v2.submit'), ['method' => 'phone', '_configure' => '1'])
            ->assertOk()->assertSee('verification-bvn-phone');
        Http::assertNothingSent();

        $response = $this->post(route('bvn.v2.submit'), ['method' => 'phone', 'phone' => '08012345678', 'consent' => '1', 'requestKey' => (string) Str::uuid()]);
        $result = BvnVerificationRecord::sole();
        $response->assertRedirectToRoute('bvn.result', $result->reference)
            ->assertSessionHas('toast', ['type' => 'success', 'message' => 'Verification successful.']);
        $this->get(route('bvn.result', $result->reference))->assertOk()
            ->assertSee('Verification successful.')
            ->assertSee('data-request-progress hidden', false);
        Http::assertSent(fn (Request $request): bool => $request['type'] === 'bvn_with_phone' && $request['idNumber'] === '08012345678');
        $this->get(route('bvn.slip', [$result->reference, 'slip']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('bvn.v2'))->assertOk()
            ->assertSee('>View</th>', false)
            ->assertSee('aria-label="View verification '.$result->reference.'">View</a>', false)
            ->assertDontSee('>'.$result->reference.'</a>', false);
    }

    public function test_manual_service_submission_and_admin_reply_use_standard_posts(): void
    {
        $customer = User::factory()->create(['wallet_balance' => 5000]);
        $this->actingAs($customer);
        ServicePrice::factory()->create(['service' => 'validations', 'method' => 'nin', 'amount' => 2000]);
        $payload = ['requestKey' => (string) Str::uuid(), 'nin' => '01234567890'];

        $this->post(route('validations.submit'), $payload)->assertRedirectToRoute('validations');
        $this->post(route('validations.submit'), $payload)->assertRedirectToRoute('validations');
        $record = ServiceRequest::sole();
        $this->assertSame(3000, $customer->fresh()->wallet_balance);
        $this->actingAs(User::factory()->administrator()->create())
            ->post(route('admin.requests.save', $record->id), ['revision' => 0, 'status' => 'completed', 'reply' => 'Review complete'])
            ->assertRedirectToRoute('admin.requests.show', $record->id);

        $this->actingAs($customer)->get(route('validations'))->assertOk()->assertSee('Review complete');
    }

    public function test_nin_modification_accepts_a_private_proof_through_a_standard_upload(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['wallet_balance' => 5000]);
        $this->actingAs($customer);
        ServicePrice::factory()->create(['service' => 'nin-modification', 'method' => 'first_name', 'amount' => 2000]);

        $this->get(route('nin.modification'))->assertOk()->assertSee('enctype="multipart/form-data"', false);
        $this->from(route('nin.modification'))->post(route('nin.modification.submit'), [
            'types' => ['name'],
            'nin' => '01234567890',
            'details' => ['first_name' => 'Example', 'surname' => 'User'],
            'photo' => UploadedFile::fake()->image('proof.png'),
            'requestKey' => (string) Str::uuid(),
        ])->assertRedirectToRoute('nin.modification')->assertSessionHasNoErrors();

        $record = ServiceRequest::sole();
        Storage::disk('local')->assertExists($record->screenshot_path);
        $this->get(route('service-requests.proof', $record))->assertDownload();
        $this->actingAs(User::factory()->create())->get(route('service-requests.proof', $record))->assertNotFound();
    }

    public function test_ipe_clearing_submits_each_tracking_id_and_charges_once_on_retry(): void
    {
        $customer = User::factory()->create(['wallet_balance' => 5000]);
        $this->actingAs($customer);
        ServicePrice::factory()->create(['service' => 'ipe-clearing', 'method' => 'tracking', 'amount' => 1000]);

        $ids = ['ABC123DEF456GH7', 'XYZ987UVW654RST'];
        $data = ['trackingId' => implode("\r\n", $ids), 'requestKey' => (string) Str::uuid()];

        $this->get(route('ipe.clearing'))->assertOk()->assertSee('<textarea name="trackingId"', false);
        $this->post(route('ipe.clearing.submit'), $data)->assertRedirectToRoute('ipe.clearing');
        $this->get(route('ipe.clearing'))->assertOk()->assertSee('2 requests submitted for admin review.');
        $this->post(route('ipe.clearing.submit'), $data)->assertRedirectToRoute('ipe.clearing');

        $requests = ServiceRequest::query()->where('service', 'ipe-clearing')->orderBy('id')->get();
        $this->assertSame($ids, $requests->pluck('payload.tracking_id')->all());
        $this->assertSame(3000, $customer->refresh()->wallet_balance);
        $this->assertDatabaseCount('wallet_transactions', 2);
    }

    public function test_ipe_clearing_batch_creates_no_requests_if_wallet_cannot_cover_it(): void
    {
        $customer = User::factory()->create(['wallet_balance' => 1500]);
        $this->actingAs($customer);
        ServicePrice::factory()->create(['service' => 'ipe-clearing', 'method' => 'tracking', 'amount' => 1000]);

        $this->from(route('ipe.clearing'))->post(route('ipe.clearing.submit'), [
            'trackingId' => "ABC123DEF456GH7\nXYZ987UVW654RST",
            'requestKey' => (string) Str::uuid(),
        ])->assertRedirectToRoute('ipe.clearing')->assertSessionHasErrors('serviceAvailability');

        $this->assertSame(1500, $customer->refresh()->wallet_balance);
        $this->assertDatabaseCount('service_requests', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_instant_ipe_bulk_posts_queue_work_and_show_the_batch(): void
    {
        Queue::fake();
        Http::preventStrayRequests();
        Http::fake();
        config(['services.verify.url' => 'https://tracking.example.test', 'services.verify.token' => 'test-token']);
        $customer = User::factory()->create(['wallet_balance' => 5000]);
        $this->actingAs($customer);
        ServicePrice::factory()->create(['service' => 'instant-ipe', 'method' => 'bulk', 'amount' => 1000]);

        $this->post(route('ipe.instant.submit'), [
            'mode' => 'bulk',
            'trackingInput' => 'ABC123DEF456GH7,XYZ987UVW654ST3',
            'requestKey' => (string) Str::uuid(),
        ])->assertRedirectToRoute('ipe.instant')->assertSessionHasNoErrors();
        Queue::assertPushed(SubmitInstantIpeRequest::class, 2);
        Http::assertNothingSent();
        $this->assertSame(3000, $customer->fresh()->wallet_balance);
        $this->get(route('ipe.instant'))->assertOk()->assertSee('2 tracking IDs submitted.');
        $batch = InstantIpeSubmission::sole();
        $this->get(route('ipe.instant', ['batch' => $batch->batch_id]))->assertOk()->assertSee('ABC123DEF456GH7');
    }

    public function test_admin_user_role_and_profile_can_be_saved_from_forms(): void
    {
        $administrator = User::factory()->administrator()->create();
        $customer = User::factory()->create();
        $this->actingAs($administrator);

        $this->get(route('admin.users.show', $customer->id))->assertOk()
            ->assertSee('action="'.route('admin.users.role', $customer->id).'"', false);
        $this->post(route('admin.users.profile', $customer->id), [
            'firstName' => 'Updated',
            'surname' => 'User',
            'email' => $customer->email,
            'phone' => $customer->phone,
            'business' => 'Example business',
            'address' => 'Example address',
        ])->assertRedirectToRoute('admin.users.show', $customer->id)->assertSessionHasNoErrors();
        $this->post(route('admin.users.role', $customer->id), ['role' => 'super_admin'])
            ->assertRedirectToRoute('admin.users.show', $customer->id)->assertSessionHasNoErrors();

        $this->assertSame('Updated User', $customer->fresh()->name);
        $this->assertSame('super_admin', $customer->fresh()->role);
    }

    #[TestWith(['v1', 'nin', '/api/v1/nin', 'nin'])]
    #[TestWith(['v1', 'phone', '/api/v1/phone', 'phone'])]
    #[TestWith(['v2', 'nin', '/api/v2/nin', 'nin'])]
    #[TestWith(['v2', 'phone', '/api/v2/phone', 'phone'])]
    public function test_nin_forms_send_the_correct_provider_contract(string $version, string $method, string $path, string $type): void
    {
        $user = User::factory()->create(['wallet_balance' => 5000]);
        $this->actingAs($user);
        ServicePrice::factory()->create(['service' => 'nin-'.$version, 'method' => $method, 'amount' => 1000]);
        config(['services.verify.url' => 'https://verify.example.test', 'services.verify.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake(['https://verify.example.test'.$path => Http::response([
            'status' => true,
            'message' => ['idNumber' => '01234567890', 'firstName' => 'Test', 'lastName' => 'User'],
        ])]);

        $response = $this->post(route('nin.'.$version.'.submit'), [
            'method' => $method,
            $method => $method === 'phone' ? '+2348012345678' : '01234567890',
            'consent' => '1',
            'requestKey' => (string) Str::uuid(),
        ]);

        $record = NinVerificationRecord::sole();
        $response->assertRedirectToRoute('nin.'.$version.'.result', $record->reference);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://verify.example.test'.$path
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->data() === ['idNumber' => $method === 'phone' ? '08012345678' : '01234567890', 'type' => $type, 'consent' => true]);
        $this->assertSame(4000, $user->fresh()->wallet_balance);
    }

    public function test_scheduler_queues_due_status_checks_and_legacy_queued_work(): void
    {
        Queue::fake();
        config(['services.verify.url' => 'https://tracking.example.test', 'services.verify.token' => 'test-token']);
        $queued = InstantIpeRequest::factory()->create(['status' => 'queued', 'dispatch_started_at' => null]);
        $due = InstantIpeRequest::factory()->create([
            'status' => 'pending', 'dispatch_started_at' => now()->subHour(), 'next_check_at' => now()->subMinute(),
        ]);
        InstantIpeRequest::factory()->create([
            'status' => 'pending', 'dispatch_started_at' => now(), 'next_check_at' => now()->addMinute(),
        ]);

        $this->artisan('ipe:dispatch')->assertSuccessful();
        Queue::assertPushed(SubmitInstantIpeRequest::class, fn ($job) => $job->requestId === $queued->id);
        Queue::assertPushed(CheckInstantIpeStatus::class, 1);
        Queue::assertPushed(CheckInstantIpeStatus::class, fn ($job) => $job->requestId === $due->id);
    }

    #[TestWith(['v1', 'bvn', '/api/v1/bvn'])]
    #[TestWith(['v2', 'bvn', '/api/v2/bvn'])]
    #[TestWith(['v1', 'phone', '/api/v1/bvn-by-phone'])]
    #[TestWith(['v2', 'phone', '/api/v1/bvn-by-phone'])]
    public function test_bvn_methods_send_the_loprecord_contract(string $version, string $method, string $path): void
    {
        $user = User::factory()->create(['wallet_balance' => 5000]);
        $this->actingAs($user);
        $service = $version === 'v2' ? 'bvn-verification-v2' : 'bvn-verification';
        $route = $version === 'v2' ? 'bvn.v2.submit' : 'bvn.verify.submit';
        ServicePrice::factory()->create(['service' => $service, 'method' => $method, 'amount' => 1000]);
        config(['services.verify.url' => 'https://verify.example.test', 'services.verify.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake(['https://verify.example.test'.$path => Http::response([
            'status' => true, 'cached' => false, 'transID' => 'test-reference',
            'message' => ['idNumber' => '01234567890', 'firstName' => 'Example', 'lastName' => 'User'],
        ])]);
        $input = $method === 'bvn' ? '01234567890' : '08000000000';

        $response = $this->post(route($route), ['method' => $method, $method => $input, 'consent' => '1', 'requestKey' => (string) Str::uuid()]);

        $record = BvnVerificationRecord::sole();
        $response->assertRedirectToRoute('bvn.result', $record->reference);
        $this->assertSame('test-reference', $record->provider_reference);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://verify.example.test'.$path
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->data() === ['idNumber' => $input, 'type' => $method === 'bvn' ? 'bvn' : 'bvn_with_phone', 'consent' => true]);
    }

    public function test_validation_batch_rolls_back_when_underfunded_and_can_be_retried_safely(): void
    {
        $user = User::factory()->create(['wallet_balance' => 1500]);
        $this->actingAs($user);
        ServicePrice::factory()->create(['service' => 'validations', 'method' => 'nin', 'amount' => 1000]);
        $payload = ['nin' => '01234567890, 12345678901', 'requestKey' => (string) Str::uuid()];

        $this->from(route('validations'))->post(route('validations.submit'), $payload)->assertSessionHasErrors('serviceAvailability');
        $this->assertDatabaseCount('service_requests', 0);
        $this->assertSame(1500, $user->fresh()->wallet_balance);

        $user->forceFill(['wallet_balance' => 3000])->save();
        $this->post(route('validations.submit'), $payload)->assertSessionHasNoErrors();
        $this->post(route('validations.submit'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('service_requests', 2);
        $this->assertSame(1000, $user->fresh()->wallet_balance);
    }

    public function test_personalization_batch_reserves_and_queues_only_new_tracking_ids(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        config(['services.verify.url' => 'https://tracking.example.test', 'services.verify.token' => 'test-token']);
        $user = User::factory()->create(['wallet_balance' => 1500]);
        $this->actingAs($user);
        ServicePrice::factory()->create(['service' => 'personalization', 'method' => 'tracking', 'amount' => 1000]);
        $payload = ['trackingId' => 'ABC123DEF456GH7;XYZ987UVW654ST3'];

        $this->from(route('personalization'))->post(route('personalization.submit'), $payload)->assertSessionHasErrors('personalization');
        $this->assertDatabaseCount('personalization_requests', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(1500, $user->fresh()->wallet_balance);

        $user->forceFill(['wallet_balance' => 3000])->save();
        $this->post(route('personalization.submit'), $payload)->assertSessionHasNoErrors();
        $this->post(route('personalization.submit'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('personalization_requests', 2);
        $this->assertDatabaseCount('jobs', 2);
        $this->assertSame(1000, $user->fresh()->wallet_balance);
        Http::assertNothingSent();
    }
}
