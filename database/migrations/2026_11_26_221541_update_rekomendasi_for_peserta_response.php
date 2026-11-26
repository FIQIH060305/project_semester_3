<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rekomendasi_olahraga')) {
            Schema::table('rekomendasi_olahraga', function (Blueprint $table) {
                if (!Schema::hasColumn('rekomendasi_olahraga', 'status_respons')) {
                    $table->string('status_respons', 30)->default('menunggu')->after('status');
                }
                if (!Schema::hasColumn('rekomendasi_olahraga', 'catatan_peserta')) {
                    $table->text('catatan_peserta')->nullable()->after('status_respons');
                }
                if (!Schema::hasColumn('rekomendasi_olahraga', 'direspons_pada')) {
                    $table->timestamp('direspons_pada')->nullable()->after('catatan_peserta');
                }
            });

            // Sinkronkan data lama agar aman
            DB::table('rekomendasi_olahraga')
                ->where('status', 'selesai')
                ->update(['status_respons' => 'diterima']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rekomendasi_olahraga')) {
            Schema::table('rekomendasi_olahraga', function (Blueprint $table) {
                $cols = array_filter([
                    Schema::hasColumn('rekomendasi_olahraga', 'status_respons') ? 'status_respons' : null,
                    Schema::hasColumn('rekomendasi_olahraga', 'catatan_peserta') ? 'catatan_peserta' : null,
                    Schema::hasColumn('rekomendasi_olahraga', 'direspons_pada') ? 'direspons_pada' : null,
                ]);
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};