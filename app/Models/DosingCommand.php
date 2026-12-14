<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DosingCommand extends Model
{
    protected $fillable = [
        'media',
        'user_id',
        'pump',
        'duration_seconds',
        'status',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
