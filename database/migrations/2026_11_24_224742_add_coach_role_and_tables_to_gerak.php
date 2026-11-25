<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom role pada tabel akun & jadikan field antropometri nullable (khusus Coach)
        Schema::table('akun', function (Blueprint $table) {
            if (!Schema::hasColumn('akun', 'role')) {
                $table->enum('role', ['user', 'coach'])->default('user')->after('password');
            }
        });

        DB::statement("ALTER TABLE akun MODIFY jenis_kelamin ENUM('L', 'P') NULL");
        DB::statement("ALTER TABLE akun MODIFY usia TINYINT UNSIGNED NULL");
        DB::statement("ALTER TABLE akun MODIFY tinggi_badan DOUBLE NULL");
        DB::statement("ALTER TABLE akun MODIFY berat_badan_awal DOUBLE NULL");

        // 2. Tabel coaches (profil & status verifikasi Coach)
        Schema::create('coaches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('akun', 'id_akun')
                ->cascadeOnDelete();
            $table->string('nama', 100);
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            $table->string('no_hp', 20);
            $table->string('spesialisasi', 120)->nullable();
            $table->text('bio')->nullable();
            $table->enum('status_verifikasi', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('alasan_penolakan')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // 3. Tabel coach_user (relasi pendampingan & permintaan pendampingan)
        Schema::create('coach_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')
                ->constrained('coaches', 'id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('akun', 'id_akun')
                ->cascadeOnDelete();
            $table->enum('status', ['pending', 'active', 'rejected'])->default('pending');
            $table->text('catatan_pengajuan')->nullable();
            $table->timestamps();

            $table->unique(['coach_id', 'user_id']);
        });

        // 4. Tabel rekomendasi_olahraga
        Schema::create('rekomendasi_olahraga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')
                ->constrained('coaches', 'id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('akun', 'id_akun')
                ->cascadeOnDelete();
            $table->string('nama_olahraga', 150);
            $table->text('deskripsi')->nullable();
            $table->date('tanggal');
            $table->string('waktu', 10)->default('07:00');
            $table->unsignedInteger('durasi')->default(20); // dalam menit
            $table->enum('intensitas', ['Ringan', 'Sedang', 'Berat'])->default('Sedang');
            $table->string('target', 200)->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['belum', 'selesai'])->default('belum');
            $table->timestamps();
        });

        // 5. Tabel rekomendasi_makanan
        Schema::create('rekomendasi_makanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')
                ->constrained('coaches', 'id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('akun', 'id_akun')
                ->cascadeOnDelete();
            $table->string('nama_makanan', 150);
            $table->enum('kategori', ['Sarapan', 'Makan Siang', 'Makan Malam', 'Camilan']);
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('kalori')->default(0);
            $table->float('protein')->default(0);
            $table->float('karbohidrat')->default(0);
            $table->float('lemak')->default(0);
            $table->string('waktu_konsumsi', 20)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // 6. Tabel coach_notifikasi (notifikasi verifikasi & permintaan klien)
        Schema::create('coach_notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')
                ->constrained('coaches', 'id')
                ->cascadeOnDelete();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('tipe', 40)->default('info'); // verifikasi, klien, sistem
            $table->boolean('status_dibaca')->default(false);
            $table->timestamps();
        });

        // 7. Sinkronisasi jadwal_olahraga agar mendukung sumber 'coach'
        DB::statement("ALTER TABLE jadwal_olahraga MODIFY sumber ENUM('user', 'admin', 'coach') NOT NULL DEFAULT 'user'");

        Schema::table('jadwal_olahraga', function (Blueprint $table) {
            if (!Schema::hasColumn('jadwal_olahraga', 'id_coach')) {
                $table->foreignId('id_coach')
                    ->nullable()
                    ->after('id_admin')
                    ->constrained('coaches', 'id')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('jadwal_olahraga', 'id_rekomendasi_olahraga')) {
                $table->foreignId('id_rekomendasi_olahraga')
                    ->nullable()
                    ->after('id_coach')
                    ->constrained('rekomendasi_olahraga', 'id')
                    ->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_olahraga', function (Blueprint $table) {
            if (Schema::hasColumn('jadwal_olahraga', 'id_rekomendasi_olahraga')) {
                $table->dropForeign(['id_rekomendasi_olahraga']);
                $table->dropColumn('id_rekomendasi_olahraga');
            }
            if (Schema::hasColumn('jadwal_olahraga', 'id_coach')) {
                $table->dropForeign(['id_coach']);
                $table->dropColumn('id_coach');
            }
        });

        DB::statement("ALTER TABLE jadwal_olahraga MODIFY sumber ENUM('user', 'admin') NOT NULL DEFAULT 'user'");

        Schema::dropIfExists('coach_notifikasi');
        Schema::dropIfExists('rekomendasi_makanan');
        Schema::dropIfExists('rekomendasi_olahraga');
        Schema::dropIfExists('coach_user');
        Schema::dropIfExists('coaches');

        Schema::table('akun', function (Blueprint $table) {
            if (Schema::hasColumn('akun', 'role')) {
                $table->dropColumn('role');
            }
        });
    }
};