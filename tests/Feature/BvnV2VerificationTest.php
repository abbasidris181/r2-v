<?php

namespace Tests\Feature;

use App\Models\BvnVerificationRecord;
use App\Models\NinVerificationRecord;
use App\Models\ServicePrice;
use App\Models\User;
use App\VerificationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BvnV2VerificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.verify.url' => 'https://verify.example.test', 'services.verify.token' => 'test-token']);
        Http::preventStrayRequests();
    }

    public function test_photo_and_mobile_aliases_are_normalized_without_printing_base64_as_a_detail(): void
    {
        ServicePrice::factory()->create(['service' => 'bvn-verification-v2', 'method' => 'phone', 'amount' => 0]);
        $body = $this->response();
        $body['message']['photo'] = ' ';
        $body['message']['mobile'] = ' ';
        Http::fake(['https://verify.example.test/api/v1/bvn-by-phone' => Http::response($body)]);
        $user = User::factory()->create();

        $record = app(VerificationService::class)->verify($user, '08012345678', fake()->uuid(), 'bvn_phone', 'v2');

        $this->assertSame($body['message']['base64Image'], $record->result['photo']);
        $this->assertNotNull($record->image('photo'));
        $this->assertSame('08012345678', $record->result['mobile']);
        $this->assertStringNotContainsString($body['message']['base64Image'], implode(' ', $record->details()));
    }

    #[TestWith([NinVerificationRecord::class, 'v1'])]
    #[TestWith([NinVerificationRecord::class, 'v2'])]
    #[TestWith([NinVerificationRecord::class, 'v3'])]
    public function test_personal_information_contains_only_the_requested_fields_in_order(string $recordClass, string $version): void
    {
        $record = $recordClass::factory()->make(['user_id' => 1, 'wallet_transaction_id' => 1, 'version' => $version, 'result' => [
            'firstName' => ' Grace ', 'middleName' => ' ', 'lastName' => 'EXAMPLE', 'idNumber' => '12345678901',
            'mobile' => ' ', 'phoneNumber1' => '08012345678', 'height' => 0,
            'address' => ['state' => 'Lagos', 'town' => 'Ikeja', 'addressLine' => '1 Example Street', 'lga' => 'Ikeja', 'city' => 'Ikeja', 'extra' => 'NOT-PUBLIC'],
            'email' => 'NOT-PUBLIC', 'enrollmentBank' => 'NOT-PUBLIC', 'watchListed' => 'NOT-PUBLIC',
            'religion' => 'Example faith', 'nokState' => 'Lagos', 'status' => 'found', 'country' => 'NG',
            'photo' => 'NOT-PUBLIC', 'signature' => 'NOT-PUBLIC', 'base64Image' => 'NOT-PUBLIC', 'extraField' => 'NOT-PUBLIC',
        ]]);

        $details = $record->details();

        $this->assertSame([
            'First Name', 'Middle Name', 'Last Name', 'Mobile', 'Date Of Birth', 'Gender',
            'Address State', 'Address Town', 'Address', 'Address Lga', 'Address City', 'Birth Country', 'Birth State', 'Birth L G A',
            'Title', 'Central I D', 'Educationallevel', 'Employmentstatus', 'Height', 'Maritalstatus',
            'Nok Address1', 'Nok Firstname', 'NIN', 'Tracking Id', 'Nok State', 'Religion', 'Status', 'Country',
        ], array_keys($details));
        $this->assertSame('Grace', $details['First Name']);
        $this->assertSame('—', $details['Middle Name']);
        $this->assertSame('—', $details['Birth Country']);
        $this->assertSame('1 Example Street', $details['Address']);
        $this->assertSame('Lagos', $details['Address State']);
        $this->assertSame('08012345678', $details['Mobile']);
        $this->assertSame('12345678901', $details['NIN']);
        $this->assertSame('Ikeja', $details['Address City']);
        $this->assertSame('Lagos', $details['Nok State']);
        $this->assertSame('found', $details['Status']);
        $this->assertSame('NG', $details['Country']);
        $this->assertSame('0', $details['Height']);
        $this->assertStringNotContainsString('NOT-PUBLIC', implode(' ', $details));
    }

    #[TestWith(['v1'])]
    #[TestWith(['v2'])]
    public function test_bvn_personal_information_includes_the_extended_fields_and_only_the_listed_data(string $version): void
    {
        $record = BvnVerificationRecord::factory()->make(['user_id' => 1, 'wallet_transaction_id' => 1, 'version' => $version, 'result' => [
            'firstName' => 'EXAMPLE', 'idNumber' => '12345678901', 'bvn' => '12345678901',
            'mobile' => ' ', 'phoneNumber1' => '08012345678', 'signature' => ' ',
            'email' => 'user@example.test', 'enrollmentBank' => 'EXAMPLE BANK', 'stateOfResidence' => ' ', 'watchListed' => 'NO',
            'enrollmentBranch' => 'Example branch', 'registrationDate' => '03-Aug-2018', 'maritalStatus' => 'Single',
            'extraField' => 'NOT-PUBLIC', 'base64Image' => 'NOT-PUBLIC', 'religion' => 'NOT-PUBLIC',
        ]]);

        $details = $record->details();

        $this->assertSame([
            'First Name', 'Middle Name', 'Last Name', 'Mobile', 'Date Of Birth', 'Gender',
            'Address State', 'Address Town', 'Address', 'Address Lga', 'Birth Country', 'Birth State', 'Birth L G A',
            'Title', 'Central I D', 'Educationallevel', 'Employmentstatus', 'Height', 'Maritalstatus',
            'Nok Address1', 'Nok Firstname', 'Signature', 'Id Number', 'Tracking Id',
            'BVN', 'Phone Number 1', 'Email', 'Enrollment Bank', 'Enrollment Branch', 'Registration Date', 'State Of Residence', 'Watch Listed',
        ], array_keys($details));
        $this->assertSame('12345678901', $details['BVN']);
        $this->assertSame('08012345678', $details['Phone Number 1']);
        $this->assertSame('user@example.test', $details['Email']);
        $this->assertSame('EXAMPLE BANK', $details['Enrollment Bank']);
        $this->assertSame('Example branch', $details['Enrollment Branch']);
        $this->assertSame('03-Aug-2018', $details['Registration Date']);
        $this->assertSame('Single', $details['Maritalstatus']);
        $this->assertSame('NO', $details['Watch Listed']);
        $this->assertSame('—', $details['Signature']);
        $this->assertSame('—', $details['State Of Residence']);
        $this->assertStringNotContainsString('NOT-PUBLIC', implode(' ', $details));
    }

    public function test_bvn_signature_is_displayed_as_an_image_in_personal_information(): void
    {
        $body = $this->response();
        $body['message']['signature'] = $body['message']['base64Image'];
        $record = BvnVerificationRecord::factory()->create(['result' => $body['message']]);
        $this->actingAs($record->user);

        $response = $this->get(route('bvn.result', ['verification' => $record->reference]))->assertOk();

        $section = substr($response->getContent(), strpos($response->getContent(), '<section aria-labelledby="details-heading"'));
        $this->assertStringContainsString('alt="Signature of EXAMPLE USER"', $section);
        $this->assertStringContainsString('data:image/png;base64,', $section);
        $this->assertStringNotContainsString('Base64 Image', $section);
        $this->assertStringNotContainsString('Photo</dt>', $section);
    }

    /** @return array{status: bool, cached: bool, transID: string, message: array<string, string>} */
    private function response(): array
    {
        $canvas = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($canvas);
        $image = base64_encode(ob_get_clean());

        return ['status' => true, 'cached' => false, 'transID' => 'provider-reference', 'message' => [
            'firstName' => 'EXAMPLE', 'middleName' => ' ', 'lastName' => 'USER', 'idNumber' => '12345678901', 'bvn' => '12345678901',
            'mobile' => '08012345678', 'phoneNumber1' => '08012345678', 'dateOfBirth' => '23-11-1995', 'gender' => 'M',
            'enrollmentBank' => 'EXAMPLE BANK', 'watchListed' => 'NO',
            'base64Image' => $image,
        ]];
    }
}
