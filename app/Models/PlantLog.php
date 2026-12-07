<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlantLog extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'description',
        'planted_at',
        'harvested_at',
        'tinggi_cm',
        'jumlah_daun',
        'diameter_tajuk_cm',
        'berat_segar_g',
        'berat_kering_g',
    ];

    protected function casts(): array
    {
        return [
            'planted_at' => 'date',
            'harvested_at' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Apakah catatan ini merupakan data panen.
     */
    public function isHarvest(): bool
    {
        return $this->harvested_at !== null;
    }

    /**
     * Jumlah hari dari tanam sampai panen, bila kedua tanggal tersedia.
     */
    public function daysToHarvest(): ?int
    {
        if (! $this->planted_at || ! $this->harvested_at) {
            return null;
        }

        return (int) $this->planted_at->diffInDays($this->harvested_at);
    }

}
