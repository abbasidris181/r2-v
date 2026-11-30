<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class VerificationRecord extends Model
{
    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->field('firstName'), $this->field('middleName'), $this->field('lastName'),
        ])));
    }

    public function field(string $key): string
    {
        $value = data_get($this->result, $key);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    public function image(string $field): ?string
    {
        $value = preg_replace('/\s+/', '', $this->field($field));
        if ($value === '') {
            return null;
        }
        $encoded = preg_replace('#^data:image/(?:jpg|jpeg|png|webp);base64,#i', '', $value);
        $decoded = base64_decode($encoded, true);
        if ($decoded === false || strlen($decoded) > 5 * 1024 * 1024) {
            return null;
        }
        $info = @getimagesizefromstring($decoded);
        if ($info === false || $info[0] * $info[1] > 16_000_000 || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$info['mime'].';base64,'.base64_encode($decoded);
    }

    /** @return array<string, string> */
    public function details(): array
    {
        $fields = [
            'First Name' => ['firstName'],
            'Middle Name' => ['middleName'],
            'Last Name' => ['lastName'],
            'Mobile' => ['mobile', 'phoneNumber1', 'phoneNo'],
            'Date Of Birth' => ['dateOfBirth'],
            'Gender' => ['gender'],
            'Address State' => ['address.state'],
            'Address Town' => ['address.town'],
            'Address' => ['address.addressLine', 'address.address', 'address'],
            'Address Lga' => ['address.lga'],
            'Birth Country' => ['birthCountry'],
            'Birth State' => ['birthState'],
            'Birth L G A' => ['birthLGA'],
            'Title' => ['title'],
            'Central I D' => ['centralID'],
            'Educationallevel' => ['educationallevel', 'educationalLevel'],
            'Employmentstatus' => ['employmentstatus', 'employmentStatus'],
            'Height' => ['height'],
            'Maritalstatus' => ['maritalstatus', 'maritalStatus'],
            'Nok Address1' => ['nok_address1', 'nokAddress1'],
            'Nok Firstname' => ['nok_firstname', 'nokFirstname'],
            'Id Number' => ['idNumber'],
            'Tracking Id' => ['trackingId', 'tracking_id'],
            'Phone No' => ['phoneNo', 'phoneNumber1', 'mobile'],
        ];
        $details = [];
        foreach ($fields as $label => $keys) {
            $details[$label] = '—';
            foreach ($keys as $key) {
                $value = $this->field($key);
                if ($value !== '') {
                    $details[$label] = $value;
                    break;
                }
            }
        }

        return $details;
    }
}
