<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'bank', 'reference', 'provider_reference', 'account_number', 'account_name', 'bank_name', 'generation_attempted'])]
class BillstackAccount extends Model
{
    public const BANKS = ['PALMPAY' => 'PalmPay', '9PSB' => '9PSB'];

    protected function casts(): array
    {
        return ['generation_attempted' => 'boolean'];
    }
}
