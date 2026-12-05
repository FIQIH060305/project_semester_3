<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Coach extends Model
{
    protected $table = 'coaches';

    public const OPSI_SPESIALISASI = [
        'Pelatih Olahraga Kebugaran',
        'Pelatih Penurunan Berat Badan',
        'Pelatih Konsultasi Diet',
        'Pelatih Gaya Hidup Sehat',
    ];

    protected $fillable = [
        'user_id',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'no_hp',
        'alamat',
        'spesialisasi',
        'pendidikan_terakhir',
        'lama_pengalaman',
        'deskripsi_pengalaman',
        'bio',
        'foto_profil',
        'foto_ktp',
        'file_ijazah',
        'file_sertifikat',
        'status_verifikasi',
        'alasan_penolakan',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'verified_at'   => 'datetime',
    ];

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'user_id', 'id_akun');
    }

    public function clients()
    {
        return $this->hasMany(CoachUser::class, 'coach_id', 'id');
    }

    public function activeClients()
    {
        return $this->hasMany(CoachUser::class, 'coach_id', 'id')
            ->where('status', 'active');
    }

    public function completedClients()
    {
        return $this->hasMany(CoachUser::class, 'coach_id', 'id')
            ->where('status', 'completed');
    }

    public function pendingClients()
    {
        return $this->hasMany(CoachUser::class, 'coach_id', 'id')
            ->where('status', 'pending');
    }

    public function rekomendasiOlahraga()
    {
        return $this->hasMany(RekomendasiOlahraga::class, 'coach_id', 'id');
    }

    public function rekomendasiMakanan()
    {
        return $this->hasMany(RekomendasiMakanan::class, 'coach_id', 'id');
    }

    public function notifikasi()
    {
        return $this->hasMany(CoachNotifikasi::class, 'coach_id', 'id');
    }

    public function reviews()
    {
        return $this->hasMany(CoachReview::class, 'coach_id', 'id');
    }

    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? Carbon::parse($this->tanggal_lahir)->age : null;
    }

    public function getSpesialisasiListAttribute(): array
    {
        $raw = trim((string) ($this->spesialisasi ?? ''));
        if ($raw === '') {
            return [];
        }

        if (str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded)));
            }
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function getFotoProfilUrlAttribute(): ?string
    {
        $path = $this->foto_profil ?: $this->akun?->foto_profil;
        if (empty($path)) {
            return null;
        }
        return str_starts_with($path, 'http')
            ? $path
            : asset('storage/' . ltrim($path, '/'));
    }

    public function isApproved(): bool
    {
        return $this->status_verifikasi === 'approved';
    }
}