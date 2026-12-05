<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah spesialisasi menjadi TEXT agar menampung multi-spesialisasi
        DB::statement("ALTER TABLE coaches MODIFY spesialisasi TEXT NULL");

        Schema::table('coaches', function (Blueprint $table) {
            if (!Schema::hasColumn('coaches', 'jenis_kelamin')) {
                $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('nama');
            }
            if (!Schema::hasColumn('coaches', 'alamat')) {
                $table->text('alamat')->nullable()->after('no_hp');
            }
            if (!Schema::hasColumn('coaches', 'pendidikan_terakhir')) {
                $table->string('pendidikan_terakhir', 120)->nullable()->after('spesialisasi');
            }
            if (!Schema::hasColumn('coaches', 'lama_pengalaman')) {
                $table->string('lama_pengalaman', 60)->nullable()->after('pendidikan_terakhir');
            }
            if (!Schema::hasColumn('coaches', 'deskripsi_pengalaman')) {
                $table->text('deskripsi_pengalaman')->nullable()->after('lama_pengalaman');
            }
            if (!Schema::hasColumn('coaches', 'foto_profil')) {
                $table->string('foto_profil')->nullable()->after('bio');
            }
            if (!Schema::hasColumn('coaches', 'foto_ktp')) {
                $table->string('foto_ktp')->nullable()->after('foto_profil');
            }
            if (!Schema::hasColumn('coaches', 'file_ijazah')) {
                $table->string('file_ijazah')->nullable()->after('foto_ktp');
            }
            if (!Schema::hasColumn('coaches', 'file_sertifikat')) {
                $table->string('file_sertifikat')->nullable()->after('file_ijazah');
            }
        });
    }

    public function down(): void
    {
        Schema::table('coaches', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('coaches', 'jenis_kelamin') ? 'jenis_kelamin' : null,
                Schema::hasColumn('coaches', 'alamat') ? 'alamat' : null,
                Schema::hasColumn('coaches', 'pendidikan_terakhir') ? 'pendidikan_terakhir' : null,
                Schema::hasColumn('coaches', 'lama_pengalaman') ? 'lama_pengalaman' : null,
                Schema::hasColumn('coaches', 'deskripsi_pengalaman') ? 'deskripsi_pengalaman' : null,
                Schema::hasColumn('coaches', 'foto_profil') ? 'foto_profil' : null,
                Schema::hasColumn('coaches', 'foto_ktp') ? 'foto_ktp' : null,
                Schema::hasColumn('coaches', 'file_ijazah') ? 'file_ijazah' : null,
                Schema::hasColumn('coaches', 'file_sertifikat') ? 'file_sertifikat' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        DB::statement("ALTER TABLE coaches MODIFY spesialisasi VARCHAR(120) NULL");
    }
};