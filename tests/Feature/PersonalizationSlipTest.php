<?php

namespace Tests\Feature;

use App\Models\PersonalizationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PersonalizationSlipTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['pending'])]
    #[TestWith(['successful'])]
    #[TestWith(['in_progress'])]
    #[TestWith(['failed'])]
    public function test_personalization_without_successful_result_data_cannot_download_slips(string $status): void
    {
        $record = PersonalizationRequest::factory()->create(['status' => $status]);
        $this->actingAs($record->user)->get(route('personalization.slip', ['personalization' => $record->reference, 'slip' => 'regular']))
            ->assertNotFound();
        $this->assertDatabaseCount('slip_purchases', 0);
    }

    public function test_downloads_reject_guests_other_users_and_unknown_slips(): void
    {
        $record = PersonalizationRequest::factory()->create(['status' => 'successful', 'result' => $this->details()]);
        $url = route('personalization.slip', ['personalization' => $record->reference, 'slip' => 'regular']);
        $this->get($url)->assertRedirect();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->post($url, ['expected_price' => 0])->assertNotFound();
        $this->actingAs($record->user)->get(route('personalization.slip', ['personalization' => $record->reference, 'slip' => 'unknown']))
            ->assertNotFound();
    }

    private function details(): array
    {
        $photo = imagecreatetruecolor(60, 80);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 120, 140, 160));
        ob_start();
        imagepng($photo);

        return [
            'firstName' => 'JOHN', 'middleName' => 'A', 'lastName' => 'SAMPLE',
            'idNumber' => '01234567890', 'dateOfBirth' => '1990-01-01', 'gender' => 'M',
            'photo' => 'data:image/png;base64,'.base64_encode((string) ob_get_clean()),
        ];
    }
}
