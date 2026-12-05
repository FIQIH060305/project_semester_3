<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update tabel coach_user agar mendukung status 'completed' dan repeat coaching
        Schema::table('coach_user', function (Blueprint $table) {
            $table->index('coach_id', 'coach_user_coach_id_idx');
            $table->index('user_id', 'coach_user_user_id_idx');
        });

        try {
            Schema::table('coach_user', function (Blueprint $table) {
                $table->dropUnique('coach_user_coach_id_user_id_unique');
            });
        } catch (\Throwable $e) {
            // Abaikan jika nama index berbeda atau sudah dihapus
        }

        DB::statement("ALTER TABLE coach_user MODIFY status ENUM('pending', 'active', 'rejected', 'completed') NOT NULL DEFAULT 'pending'");

        Schema::table('coach_user', function (Blueprint $table) {
            if (!Schema::hasColumn('coach_user', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('catatan_pengajuan');
            }
        });

        // 2. Update tabel coach_reviews agar terhubung ke coach_user_id (1 program = maksimal 1 ulasan)
        try {
            Schema::table('coach_reviews', function (Blueprint $table) {
                $table->dropUnique('coach_reviews_coach_id_user_id_unique');
            });
        } catch (\Throwable $e) {
            // Abaikan jika index sudah dihapus
        }

        Schema::table('coach_reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('coach_reviews', 'coach_user_id')) {
                $table->foreignId('coach_user_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('coach_user', 'id')
                    ->nullOnDelete();
                $table->unique('coach_user_id', 'coach_reviews_coach_user_id_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('coach_reviews', function (Blueprint $table) {
            if (Schema::hasColumn('coach_reviews', 'coach_user_id')) {
                $table->dropForeign(['coach_user_id']);
                $table->dropUnique('coach_reviews_coach_user_id_unique');
                $table->dropColumn('coach_user_id');
            }
        });

        Schema::table('coach_user', function (Blueprint $table) {
            if (Schema::hasColumn('coach_user', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
        });

        DB::statement("ALTER TABLE coach_user MODIFY status ENUM('pending', 'active', 'rejected') NOT NULL DEFAULT 'pending'");
    }
};