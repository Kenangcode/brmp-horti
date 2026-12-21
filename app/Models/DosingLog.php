<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DosingLog extends Model
{
    protected $fillable = [
        'media',
        'dosing_command_id',
        'user_id',
        'pump',
        'source',
        'duration_seconds',
        'volume_ml',
        'ppm_before',
        'ppm_after',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
