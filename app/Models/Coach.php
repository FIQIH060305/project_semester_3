<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Coach extends Model
{
    protected $table = 'coaches';

    protected $fillable = [
        'user_id',
        'nama',
        'tempat_lahir',
        'tanggal_lahir',
        'no_hp',
        'spesialisasi',
        'bio',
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

    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? Carbon::parse($this->tanggal_lahir)->age : null;
    }

    public function isApproved(): bool
    {
        return $this->status_verifikasi === 'approved';
    }

    public function reviews()
    {
        return $this->hasMany(CoachReview::class, 'coach_id', 'id');
    }
}