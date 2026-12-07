<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlantCycle extends Model
{
    protected $fillable = [
        'user_id',
        'plant_variety_id',
        'name',
        'media',
        'planted_at',
        'estimated_harvest_at',
        'harvest_age_days',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'planted_at' => 'date',
            'estimated_harvest_at' => 'date',
            'harvest_age_days' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plantVariety()
    {
        return $this->belongsTo(PlantVariety::class);
    }

    public function tasks()
    {
        return $this->hasMany(PlantTask::class);
    }

    /**
     * Hari setelah tanam (HST), hari tanam dihitung sebagai HST 1.
     */
    public function hst(): int
    {
        if (! $this->planted_at || $this->planted_at->isFuture()) {
            return 0;
        }

        return (int) $this->planted_at->startOfDay()->diffInDays(now()->startOfDay()) + 1;
    }

    /**
     * Sisa hari menuju estimasi panen. Negatif berarti sudah melewati estimasi.
     */
    public function daysUntilHarvest(): ?int
    {
        if (! $this->estimated_harvest_at) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->estimated_harvest_at->startOfDay(), false);
    }

    public function harvestProgress(): int
    {
        if ($this->harvest_age_days <= 0) {
            return 0;
        }

        return (int) min(100, max(0, round(($this->hst() / $this->harvest_age_days) * 100)));
    }

    public function isHarvested(): bool
    {
        return $this->status === 'harvested';
    }

    public function statusLabel(): string
    {
        return $this->isHarvested() ? 'Selesai Panen' : 'Sedang Tumbuh';
    }
}
