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
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function coach()
    {
        return $this->belongsTo(Coach::class, 'coach_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(Akun::class, 'user_id', 'id_akun');
    }

    public function review()
    {
        return $this->hasOne(CoachReview::class, 'coach_user_id', 'id');
    }
}