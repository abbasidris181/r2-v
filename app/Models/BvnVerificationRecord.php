<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Database\Factories\BvnVerificationRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'wallet_transaction_id', 'reference', 'request_key', 'version', 'method', 'bvn', 'phone', 'price', 'status', 'result', 'provider_reference', 'charge_errors'])]
#[Hidden(['bvn', 'phone', 'result'])]
class BvnVerificationRecord extends VerificationRecord
{
    /** @use HasFactory<BvnVerificationRecordFactory> */
    use HasFactory;

    protected $attributes = ['version' => 'v1'];

    public const SLIPS = [
        'slip' => ['label' => 'BVN slip', 'preview' => 'bvnslip.png', 'sample' => 'sample-bvnslip.png'],
        'plastic' => ['label' => 'Plastic BVN', 'preview' => 'bvn.jpg', 'sample' => 'sample-bvn.jpg'],
    ];

    protected function casts(): array
    {
        return ['bvn' => 'encrypted', 'result' => 'encrypted:array', 'price' => DecimalMoney::class, 'charge_errors' => 'boolean'];
    }

    /** @return array<string, string> */
    public function details(): array
    {
        $common = parent::details();
        $details = [];
        foreach ($common as $label => $value) {
            if ($label === 'Phone No') {
                continue;
            }
            if ($label === 'Id Number') {
                $details['Signature'] = $this->image('signature') !== null ? 'Provided' : '—';
            }
            $details[$label] = $value;
        }
        $fields = [
            'BVN' => ['bvn', 'idNumber'],
            'Phone Number 1' => ['phoneNumber1', 'phoneNo', 'mobile'],
            'Email' => ['email'],
            'Enrollment Bank' => ['enrollmentBank'],
            'Enrollment Branch' => ['enrollmentBranch'],
            'Registration Date' => ['registrationDate'],
            'State Of Residence' => ['stateOfResidence'],
            'Watch Listed' => ['watchListed'],
        ];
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
