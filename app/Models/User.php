<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'first_name', 'middle_name', 'surname', 'nin', 'phone', 'business', 'address', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'nin'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['is_admin' => false, 'is_active' => true, 'wallet_balance' => 0, 'role' => 'users'];

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('phone')) {
                $user->normalized_phone = PhoneNumber::normalize($user->phone);
            }
            if ($user->isDirty('role')) {
                $user->is_admin = $user->role === 'super_admin';
            }
        });
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'nin' => 'encrypted',
            'is_admin' => 'boolean',
            'staff_permissions' => 'array',
            'is_active' => 'boolean',
            'wallet_balance' => DecimalMoney::class,
            'last_login_at' => 'datetime',
        ];
    }
}
