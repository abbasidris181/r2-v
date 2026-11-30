<?php

namespace Tests\Feature;

use App\Models\BvnVerificationRecord;
use App\Models\NinVerificationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BvnProviderTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.verify.url' => 'https://verify.example.test/', 'services.verify.token' => 'test-token']);
    }

    #[TestWith(['slip', 1])]
    #[TestWith(['plastic', 2])]
    public function test_bvn_pdf_downloads_are_private_and_have_the_required_card_sides(string $slip, int $images): void
    {
        $user = User::factory()->create();
        $record = BvnVerificationRecord::factory()->for($user)->create(['result' => $this->providerResponse()['message']]);
        $url = route('bvn.slip', ['verification' => $record->reference, 'slip' => $slip]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($user);

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private')->assertDownload('bvn-'.$slip.'-'.$record->reference.'.pdf');

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        $this->assertSame($images, substr_count($pdf, '/Subtype /Image'));
        $this->assertStringContainsString('/MediaBox [0 0 595.28 841.89]', $pdf);
        if (getenv('BVN_SLIP_QA_DIR')) {
            file_put_contents(getenv('BVN_SLIP_QA_DIR').'/'.$slip.'.pdf', $pdf);
        }

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    }

    public function test_results_do_not_leak_between_users_or_nin_and_bvn_services(): void
    {
        $owner = User::factory()->create();
        $bvn = BvnVerificationRecord::factory()->for($owner)->create();
        $nin = NinVerificationRecord::factory()->for($owner)->create();
        $url = route('bvn.result', ['verification' => $bvn->reference]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($owner)->get(route('bvn.result', ['verification' => $nin->reference]))->assertNotFound();
        $this->get(route('nin.v1.result', ['verification' => $bvn->reference]))->assertNotFound();
        $this->get(route('bvn.slip', ['verification' => $bvn->reference, 'slip' => 'premium']))->assertNotFound();
    }

    /** @return array{status: bool, message: array<string, mixed>, transID: string} */
    private function providerResponse(): array
    {
        $canvas = imagecreatetruecolor(180, 240);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 120, 150, 180));
        ob_start();
        imagepng($canvas);
        $image = 'data:image/png;base64,'.base64_encode(ob_get_clean());

        return ['status' => true, 'message' => [
            'firstName' => 'TEST', 'middleName' => 'MIDDLE', 'lastName' => 'PERSON', 'idNumber' => '22484232222',
            'mobile' => '08012345678', 'dateOfBirth' => '20-01-1995', 'gender' => 'M',
            'address' => ['state' => 'Sample State', 'addressLine' => 'Sample Street'],
            'photo' => $image, 'signature' => $image, 'email' => 'person@example.test',
            'enrollmentBank' => 'Sample Bank', 'enrollmentBranch' => 'Sample Branch', 'registrationDate' => '01-01-2015',
            'extraField' => '<script>alert(1)</script>',
        ], 'transID' => 'bvn-provider-reference'];
    }
}
