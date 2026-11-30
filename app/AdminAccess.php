<?php

namespace App;

use App\Models\User;

class AdminAccess
{
    public const ROLES = ['super_admin', 'users'];

    /** @return array<string, string> */
    public static function permissions(): array
    {
        return [
            'availability.view' => 'View service availability', 'availability.edit' => 'Change service availability', 'transactions.view' => 'View all transactions', 'dashboard.view' => 'Dashboard overview', 'prices.view' => 'View prices', 'prices.edit' => 'Edit prices',
            'settings.view' => 'View site settings', 'settings.edit' => 'Edit site settings',
            'users.view' => 'View user directory', 'users.contact' => 'View contact and profile fields',
            'users.balances' => 'View balances', 'users.transactions' => 'View latest 20 transactions',
            'users.activity' => 'View account activity', 'users.edit' => 'Edit customer profiles',
            'users.password' => 'Reset customer passwords', 'users.status' => 'Suspend or reactivate customers',
            'requests.view' => 'View service requests and submitted details', 'requests.manage' => 'Update service request status and replies', 'requests.refund' => 'Refund service request payments',
        ];
    }

    public static function allows(User $user, string $ability): bool
    {
        return $user->is_active && $user->role === 'super_admin'
            && (in_array($ability, ['access-admin', 'roles.manage', 'wallet.adjust'], true)
                || array_key_exists($ability, self::permissions()));
    }
}
