<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekomendasiMakanan extends Model
{
    protected $table = 'rekomendasi_makanan';

    protected $fillable = [
        'coach_id',
        'user_id',
        'nama_makanan',
        'kategori',
        'deskripsi',
        'kalori',
        'protein',
        'karbohidrat',
        'lemak',
        'waktu_konsumsi',
        'catatan',
    ];

    protected $casts = [
        'kalori'      => 'integer',
        'protein'     => 'float',
        'karbohidrat' => 'float',
        'lemak'       => 'float',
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