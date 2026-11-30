<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SiteAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiteAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_a_super_admin_and_preserves_the_password_on_reruns(): void
    {
        config(['admin.seed.email' => 'admin@example.test', 'admin.seed.password' => 'An example password']);
        $this->seed(SiteAdminSeeder::class);

        config(['admin.seed.password' => 'A different password']);
        $this->seed(SiteAdminSeeder::class);

        $user = User::sole();
        $this->assertSame('admin@example.test', $user->email);
        $this->assertTrue($user->can('access-admin'));
        $this->assertTrue(Hash::check('An example password', $user->password));
        $this->assertDatabaseCount('admin_audits', 1);
    }

    public function test_seeder_promotes_an_existing_active_account_without_resetting_its_password(): void
    {
        $user = User::factory()->create();
        config(['admin.seed.email' => $user->email, 'admin.seed.password' => null]);

        $this->seed(SiteAdminSeeder::class);

        $this->assertSame('super_admin', $user->fresh()->role);
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_seeder_accepts_a_short_configured_password(): void
    {
        config(['admin.seed.email' => 'admin@example.test', 'admin.seed.password' => 'short']);

        $this->seed(SiteAdminSeeder::class);

        $this->assertTrue(Hash::check('short', User::sole()->password));
    }
}
