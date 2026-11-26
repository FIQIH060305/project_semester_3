<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekomendasiOlahraga extends Model
{
    protected $table = 'rekomendasi_olahraga';

    protected $fillable = [
        'coach_id',
        'user_id',
        'nama_olahraga',
        'deskripsi',
        'tanggal',
        'waktu',
        'durasi',
        'intensitas',
        'target',
        'catatan',
        'status',
        'status_respons',
        'catatan_peserta',
        'direspons_pada',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'direspons_pada' => 'datetime',
    ];

    public function coach()
    {
        return $this->belongsTo(Coach::class, 'coach_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(Akun::class, 'user_id', 'id_akun');
    }
}