<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_demographics_queue_is_permissioned_and_second_stage_is_absent(): void
    {
        $this->actingAs(User::factory()->staff(['requests.view'])->create());
        $this->get(route('admin.requests.service', 'nin-v2'))->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create());
        $this->get(route('admin.requests.service', 'nin-v2'))->assertOk();
        $this->get('/nin/modification/second')->assertNotFound();
        $this->assertContains('nin-v2', ServiceRequest::ADMIN_SERVICES);
    }

    public function test_every_service_has_an_authenticated_page(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            'dashboard', 'transactions', 'complaints', 'nin.v1', 'nin.v2',
            'bvn.verify', 'bvn.v2', 'bvn.retrieval', 'bvn.modification', 'bvn.onboarding',
            'demographics.search', 'personalization', 'nin.modification', 'ipe.clearing',
            'ipe.mod', 'ipe.instant', 'validations', 'delinking',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
