<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billstack_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('bank', 10);
            $table->string('reference', 64)->unique();
            $table->string('provider_reference', 128)->nullable()->index();
            $table->char('account_number', 10)->nullable();
            $table->string('account_name')->nullable();
            $table->string('bank_name')->nullable();
            $table->boolean('generation_attempted')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'bank']);
            $table->unique(['bank', 'account_number']);
        });

        Schema::create('billstack_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billstack_account_id')->constrained()->restrictOnDelete();
            $table->string('session_id', 128)->unique();
            $table->foreignId('wallet_transaction_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billstack_payments');
        Schema::dropIfExists('billstack_accounts');
    }
};
