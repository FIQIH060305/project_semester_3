<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachUser extends Model
{
    protected $table = 'coach_user';

    protected $fillable = [
        'coach_id',
        'user_id',
        'status',
        'catatan_pengajuan',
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