<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Akun extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'akun';
    protected $primaryKey = 'id_akun';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'password',
        'role',
        'jenis_kelamin',
        'usia',
        'tinggi_badan',
        'berat_badan_awal',
        'foto_profil',
        'status_akun',
    ];

    protected $hidden = ['password'];

    public function isCoach(): bool
    {
        return ($this->role ?? 'user') === 'coach';
    }

    public function isUser(): bool
    {
        return ($this->role ?? 'user') === 'user';
    }

    public function coachProfile()
    {
        return $this->hasOne(Coach::class, 'user_id', 'id_akun');
    }

    public function coachConnections()
    {
        return $this->hasMany(CoachUser::class, 'user_id', 'id_akun');
    }

    public function activeCoachConnection()
    {
        return $this->hasOne(CoachUser::class, 'user_id', 'id_akun')
            ->where('status', 'active')
            ->latestOfMany('id');
    }

    public function rekomendasiOlahragaDiterima()
    {
        return $this->hasMany(RekomendasiOlahraga::class, 'user_id', 'id_akun');
    }

    public function rekomendasiMakananDiterima()
    {
        return $this->hasMany(RekomendasiMakanan::class, 'user_id', 'id_akun');
    }

    public function target()
    {
        return $this->hasMany(Target::class, 'id_akun', 'id_akun');
    }

    public function targetAktif()
    {
        return $this->hasOne(Target::class, 'id_akun', 'id_akun')
            ->where('status', 'aktif')
            ->latestOfMany('tanggal_mulai');
    }

    public function riwayatBeratBadan()
    {
        return $this->hasMany(RiwayatBeratBadan::class, 'id_akun', 'id_akun');
    }

    public function riwayatOlahraga()
    {
        return $this->hasMany(RiwayatOlahraga::class, 'id_akun', 'id_akun');
    }

    public function jadwalOlahraga()
    {
        return $this->hasMany(JadwalOlahraga::class, 'id_akun', 'id_akun');
    }
}