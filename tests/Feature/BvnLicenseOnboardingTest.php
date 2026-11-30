<?php

namespace Tests\Feature;

use App\Models\User;
use App\NigeriaLocations;
use App\SubmitServiceRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BvnLicenseOnboardingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_location_options_cover_all_states_fct_and_774_lgas(): void
    {
        $states = NigeriaLocations::states();
        $this->assertCount(37, $states);
        $count = 0;
        foreach ($states as $state => $label) {
            $lgas = NigeriaLocations::lgas($state);
            $this->assertNotEmpty($lgas);
            $this->assertSame(count($lgas), count(array_unique($lgas)));
            $this->assertContains(NigeriaLocations::region($state), ['North Central', 'North East', 'North West', 'South East', 'South South', 'South West']);
            $count += count($lgas);
        }
        $this->assertSame(774, $count);
        $this->assertCount(44, NigeriaLocations::lgas('Kano'));
        $this->assertCount(20, NigeriaLocations::lgas('Lagos'));
        $this->assertCount(6, NigeriaLocations::lgas('FCT'));
        $this->assertContains('Bwari', NigeriaLocations::lgas('FCT'));
        $this->assertSame('North Central', NigeriaLocations::region('FCT'));
    }

    public function test_submission_action_rejects_a_forged_region_at_the_service_boundary(): void
    {
        $user = User::factory()->create();
        try {
            app(SubmitServiceRequest::class)->create($user, 'bvn-license-onboarding', 'enrollment', [...$this->details(), 'region' => 'North East'], (string) Str::uuid());
            $this->fail('A region that differs from the selected state must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('input.region', $exception->errors());
        }
        $this->assertDatabaseCount('service_requests', 0);
    }

    private function details(): array
    {
        return [
            'last_name' => 'Example', 'first_name' => 'Taylor', 'middle_name' => 'Alex',
            'dob' => '1990-01-01', 'email' => 'taylor@example.test', 'account_name' => 'Taylor Alex Example',
            'bank_name' => 'Example Bank', 'account_number' => '0012345678', 'bvn' => '01234567890',
            'address' => '12 Example Street', 'phone' => '08165072514', 'city' => 'Lagos',
            'location' => 'Example location', 'state' => 'Lagos', 'lga' => 'Ikeja',
        ];
    }
}
