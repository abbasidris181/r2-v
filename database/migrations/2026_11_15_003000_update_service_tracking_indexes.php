<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('personalization_requests', 'tracking_hash')) {
            Schema::table('personalization_requests', function (Blueprint $table): void {
                $column = $table->string('tracking_id', 15);
                if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                    $column->collation('utf8mb4_bin');
                }
                $column->change();
            });
            if (! Schema::hasIndex('personalization_requests', 'personalization_requests_user_id_tracking_id_unique')) {
                Schema::table('personalization_requests', function (Blueprint $table): void {
                    $table->unique(['user_id', 'tracking_id']);
                });
            }
            Schema::table('personalization_requests', function (Blueprint $table): void {
                $table->dropUnique(['user_id', 'tracking_hash']);
                $table->dropColumn('tracking_hash');
            });
        }
        if (Schema::hasColumn('instant_ipe_submissions', 'input_hash')) {
            Schema::table('instant_ipe_submissions', function (Blueprint $table): void {
                $table->dropColumn('input_hash');
            });
        }
    }

    public function down(): void
    {
        Schema::table('personalization_requests', function (Blueprint $table): void {
            $table->char('tracking_hash', 64)->nullable();
        });
        Schema::table('instant_ipe_submissions', function (Blueprint $table): void {
            $table->char('input_hash', 64)->nullable();
        });
        DB::transaction(function (): void {
            DB::table('personalization_requests')->orderBy('id')->lockForUpdate()->chunkById(100, function (Collection $rows): void {
                foreach ($rows as $row) {
                    DB::table('personalization_requests')->where('id', $row->id)->update([
                        'tracking_hash' => hash_hmac('sha256', $row->tracking_id, config('app.key')),
                    ]);
                }
            });
            DB::table('instant_ipe_submissions')->orderBy('id')->lockForUpdate()->chunkById(100, function (Collection $rows): void {
                foreach ($rows as $row) {
                    $trackingIds = DB::table('instant_ipe_requests')->where('instant_ipe_submission_id', $row->id)->orderBy('id')->pluck('tracking_id')->all();
                    DB::table('instant_ipe_submissions')->where('id', $row->id)->update([
                        'input_hash' => hash('sha256', json_encode([$row->mode, $trackingIds], JSON_THROW_ON_ERROR)),
                    ]);
                }
            });
        });
        Schema::table('personalization_requests', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'tracking_id']);
            $table->text('tracking_id')->change();
            $table->char('tracking_hash', 64)->nullable(false)->change();
            $table->unique(['user_id', 'tracking_hash']);
        });
        Schema::table('instant_ipe_submissions', function (Blueprint $table): void {
            $table->char('input_hash', 64)->nullable(false)->change();
        });
    }
};
