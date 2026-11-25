<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachNotifikasi extends Model
{
    protected $table = 'coach_notifikasi';

    protected $fillable = [
        'coach_id',
        'judul',
        'pesan',
        'tipe',
        'status_dibaca',
    ];

    protected $casts = [
        'status_dibaca' => 'boolean',
    ];

    public function coach()
    {
        return $this->belongsTo(Coach::class, 'coach_id', 'id');
    }
}