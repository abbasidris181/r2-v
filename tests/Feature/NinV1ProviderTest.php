<?php

namespace Tests\Feature;

use App\Models\NinVerificationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class NinV1ProviderTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.verify.url' => 'https://verify.example.test/', 'services.verify.token' => 'test-token']);
    }

    public function test_result_page_shows_images_slips_and_all_nested_message_fields_with_escaped_output(): void
    {
        $user = User::factory()->create();
        $record = NinVerificationRecord::factory()->for($user)->create(['result' => $this->providerResponse()['message']]);
        $this->actingAs($user);

        $this->get(route('nin.v1.result', ['verification' => $record->reference]))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeInOrder(['Signature', 'Download slips', 'Personal information'])
            ->assertSee("TEST'PERSON EXAMPLE")->assertSee('Sample State')->assertSee('Sample Street')
            ->assertSee('Religion')->assertSee('NIN')->assertSee('—')->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('alt="Photo of', false)->assertSee('alt="Signature of', false)
            ->assertSee('regular.png')->assertSee('premium.png')->assertSee('standard.png')->assertSee('ninDig.jpg');
    }

    #[TestWith(['regular'])]
    #[TestWith(['premium'])]
    #[TestWith(['standard'])]
    #[TestWith(['digital'])]
    public function test_slip_downloads_are_personalized_pdfs_accessible_only_to_the_owner(string $slip): void
    {
        $user = User::factory()->create();
        $record = NinVerificationRecord::factory()->for($user)->create(['result' => $this->providerResponse()['message']]);
        $this->actingAs($user);
        $url = route('nin.v1.slip', ['verification' => $record->reference, 'slip' => $slip]);

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('nin-'.$slip.'-'.$record->reference.'.pdf');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
        $this->assertStringEndsWith("%%EOF\n", $response->getContent());
        if (getenv('NIN_SLIP_QA_DIR')) {
            file_put_contents(getenv('NIN_SLIP_QA_DIR').'/'.$slip.'.pdf', $response->getContent());
        }

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    }

    public function test_results_reject_guests_other_users_and_unknown_slips(): void
    {
        $record = NinVerificationRecord::factory()->create();
        $url = route('nin.v1.result', ['verification' => $record->reference]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($record->user)->get(route('nin.v1.slip', ['verification' => $record->reference, 'slip' => 'unknown']))->assertNotFound();
        $this->actingAs(User::factory()->suspended()->create())->get($url)->assertRedirect(route('home'));
    }

    public function test_unsafe_photo_sources_are_not_rendered(): void
    {
        $record = NinVerificationRecord::factory()->create(['result' => ['firstName' => 'Test', 'lastName' => 'Person', 'photo' => 'https://evil.example.test/photo', 'signature' => 'data:image/svg+xml;base64,'.base64_encode('<svg onload="alert(1)"/>')]]);
        $this->actingAs($record->user);

        $this->get(route('nin.v1.result', ['verification' => $record->reference]))->assertOk()
            ->assertSee('Photo unavailable')->assertSee('Signature unavailable')->assertDontSee('evil.example.test');
    }

    /** @return array{status: bool, message: array<string, mixed>, transID: string} */
    private function providerResponse(): array
    {
        $canvas = imagecreatetruecolor(120, 160);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 120, 150, 180));
        ob_start();
        imagepng($canvas);
        $image = 'data:image/png;base64,'.base64_encode(ob_get_clean());

        return ['status' => true, 'message' => [
            'firstName' => "TEST'PERSON", 'middleName' => ' ', 'lastName' => 'EXAMPLE',
            'idNumber' => '01234567890', 'mobile' => '08012345678', 'dateOfBirth' => '20-01-1995', 'gender' => 'M',
            'address' => ['state' => 'Sample State', 'town' => 'Sample Town', 'addressLine' => 'Sample Street', 'lga' => 'Sample LGA'],
            'birthCountry' => 'nigeria', 'birthState' => ' ', 'trackingId' => ' ', 'religion' => 'Sample religion',
            'photo' => $image, 'signature' => $image, 'nok_firstname' => '<script>alert(1)</script>',
        ], 'transID' => 'provider-reference'];
    }
}
