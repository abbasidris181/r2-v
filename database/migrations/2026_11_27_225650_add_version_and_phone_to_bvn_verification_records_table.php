<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bvn_verification_records', function (Blueprint $table): void {
            $table->string('version', 2)->default('v1');
            $table->string('phone', 30)->nullable();
            $table->index(['user_id', 'version', 'id'], 'bvn_user_version_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bvn_verification_records', function (Blueprint $table): void {
            $table->dropIndex('bvn_user_version_id_index');
            $table->dropColumn(['version', 'phone']);
        });
    }
};
