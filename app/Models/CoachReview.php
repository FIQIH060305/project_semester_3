<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachReview extends Model
{
    protected $table = 'coach_reviews';

    protected $fillable = [
        'coach_user_id',
        'coach_id',
        'user_id',
        'rating',
        'ulasan',
        'balasan_admin',
        'dibalas_pada',
    ];

    protected $casts = [
        'rating'       => 'integer',
        'dibalas_pada' => 'datetime',
    ];

    public function program()
    {
        return $this->belongsTo(CoachUser::class, 'coach_user_id', 'id');
    }

    public function coach()
    {
        return $this->belongsTo(Coach::class, 'coach_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(Akun::class, 'user_id', 'id_akun');
    }
}