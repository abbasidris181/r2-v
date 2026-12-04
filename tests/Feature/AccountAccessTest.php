<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_registration_at_the_home_page(): void
    {
        $this->get(route('home'))->assertOk()->assertViewIs('auth.register');
        $this->get(route('register'))->assertOk()->assertViewIs('auth.register');
    }

    public function test_admin_can_upload_and_replace_the_public_website_logo(): void
    {
        $disk = Storage::fake('local');
        $this->get(route('site.logo'))->assertNotFound();

        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->post(route('admin.settings.save'), [
            'siteLogo' => UploadedFile::fake()->image('first.png'),
        ])->assertRedirectToRoute('admin.settings')->assertSessionHasNoErrors();

        $first = SiteSetting::query()->where('key', 'site_logo_path')->value('value');
        $disk->assertExists($first);

        $this->post(route('admin.settings.save'), [
            'siteLogo' => UploadedFile::fake()->image('replacement.png'),
        ])->assertRedirectToRoute('admin.settings')->assertSessionHasNoErrors();

        $replacement = SiteSetting::query()->where('key', 'site_logo_path')->value('value');
        $disk->assertExists($replacement);
        $disk->assertMissing($first);

        auth()->forgetGuards();
        $this->get(route('login'))->assertOk()->assertSee(route('site.logo'));
        $this->get(route('site.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_registration_creates_an_account_and_signs_the_user_in(): void
    {
        $this->post(route('register.store'), [
            'first_name' => 'Taylor',
            'surname' => 'Reed',
            'nin' => '01234567890',
            'phone' => '+2348012345678',
            'business' => 'Reed Studio',
            'email' => 'taylor@example.test',
            'password' => 'A valid password',
            'password_confirmation' => 'A valid password',
        ])->assertRedirectToRoute('dashboard');

        $user = User::sole();
        $this->assertSame('taylor@example.test', $user->email);
        $this->assertSame('Taylor', $user->first_name);
        $this->assertNull($user->middle_name);
        $this->assertSame('Reed', $user->surname);
        $this->assertSame('01234567890', $user->nin);
        $this->assertNotSame('01234567890', $user->getRawOriginal('nin'));
        $this->assertArrayNotHasKey('nin', $user->toArray());
        $this->assertSame('+2348012345678', $user->phone);
        $this->assertSame('Reed Studio', $user->business);
        $this->assertTrue(Hash::check('A valid password', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk()->assertSeeText('Taylor Reed');
        $this->get(route('home'))->assertRedirectToRoute('dashboard');
    }

    public function test_registration_rejects_invalid_details_and_duplicate_email(): void
    {
        $user = User::factory()->create();

        $this->from(route('register'))->post(route('register.store'), [
            'first_name' => 'Taylor',
            'surname' => 'Reed',
            'nin' => 'invalid',
            'phone' => 'invalid',
            'business' => 'Reed Studio',
            'email' => $user->email,
            'password' => 'A valid password',
            'password_confirmation' => 'A different password',
        ])->assertRedirectToRoute('register')->assertSessionHasErrors(['email', 'password', 'nin', 'phone'])
            ->assertSessionMissing('_old_input.nin');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_a_guest_must_sign_in_to_open_the_account_page(): void
    {
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk()->assertViewIs('auth.login');
    }

    public function test_a_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest();
    }

    public function test_sign_in_rejects_incorrect_credentials_and_limits_repeated_attempts(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'incorrect password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), $credentials)
                ->assertRedirectToRoute('login')->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), $credentials)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_guest_branding_uses_the_configured_application_name_or_admin_override(): void
    {
        config(['app.name' => 'Default Brand']);
        $this->get(route('home'))->assertOk()->assertSee('Create your account · Default Brand');

        SiteSetting::create(['key' => 'site_name', 'value' => 'Overridden Brand']);
        $this->get(route('home'))->assertOk()->assertSee('Create your account · Overridden Brand');
        $this->get(route('login'))->assertOk()->assertSee('New to Overridden Brand?');
    }

    public function test_admin_can_clear_the_website_name_override(): void
    {
        SiteSetting::create(['key' => 'site_name', 'value' => 'Overridden Brand']);
        $this->actingAs(User::factory()->administrator()->create())
            ->post(route('admin.settings.save'), ['siteName' => ''])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('site_settings', ['key' => 'site_name', 'value' => '']);
    }
}
