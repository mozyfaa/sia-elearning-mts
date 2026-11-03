<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nip',
        'subject',
        'phone',
        'photo',
        'position',
        'show_on_profile',
    ];

    protected function casts(): array
    {
        return [
            'show_on_profile' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): HasOne
    {
        return $this->hasOne(Classroom::class, 'homeroom_teacher_id', 'user_id');
    }
}
