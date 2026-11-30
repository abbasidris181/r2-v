<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['staff', 'agent'])->update([
            'role' => 'users',
            'is_admin' => false,
            'staff_permissions' => null,
        ]);
    }

    public function down(): void
    {
        // Retired privileges require an explicit new role assignment.
    }
};
