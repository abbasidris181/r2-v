<?php

namespace App\Models;

use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    public const WALLET_FUNDING_FEE_PERCENT = 'wallet_funding_fee_percent';

    public static function walletFundingFeePercent(): string
    {
        return static::query()->where('key', self::WALLET_FUNDING_FEE_PERCENT)->value('value') ?? '0';
    }

    public static function enabled(string $key): bool
    {
        return static::query()->where('key', $key)->value('value') === '1';
    }
}
