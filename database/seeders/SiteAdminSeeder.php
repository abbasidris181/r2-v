<?php

namespace Database\Seeders;

use App\ChangeUserAccess;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SiteAdminSeeder extends Seeder
{
    public function run(ChangeUserAccess $access): void
    {
        $attributes = Validator::make(config('admin.seed'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254'],
        ], ['email.required' => 'Set SITE_ADMIN_EMAIL before running the admin seeder.'])->validate();

        $email = Str::lower(trim($attributes['email']));

        DB::transaction(function () use ($access, $attributes, $email): void {
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $user = User::query()->firstOrCreate(['email' => $email], [
                    'name' => $attributes['name'],
                    'password' => (string) config('admin.seed.password'),
                ]);
            }

            if (! $user->is_active || $user->role !== 'super_admin') {
                $access->apply(null, $user->id, 'super_admin');
            }
        }, 3);
    }
}
