<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlantTask extends Model
{
    public const STATUSES = [
        'todo' => 'To-do',
        'in_progress' => 'On Progress',
        'review' => 'In Review',
        'completed' => 'Completed',
    ];

    public const PRIORITIES = [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
    ];

    protected $fillable = [
        'user_id',
        'plant_cycle_id',
        'title',
        'description',
        'frequency',
        'status',
        'priority',
        'due_date',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plantCycle()
    {
        return $this->belongsTo(PlantCycle::class);
    }

    public function isDone(): bool
    {
        return $this->status === 'completed' || $this->completed_at !== null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? self::STATUSES['todo'];
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? self::PRIORITIES['medium'];
    }

    public function frequencyLabel(): string
    {
        return match ($this->frequency) {
            'weekly' => 'Mingguan',
            'once' => 'Sekali',
            default => 'Harian',
        };
    }
}
