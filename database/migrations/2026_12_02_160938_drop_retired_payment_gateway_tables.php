<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('monielinks_payments');
        Schema::dropIfExists('monnify_payments');
        Schema::dropIfExists('monielinks_accounts');
        Schema::dropIfExists('monnify_accounts');
    }

    public function down(): void
    {
        // Dropped payment and account records cannot be restored by a rollback.
    }
};
