<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlantVariety extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'latin_name',
        'description',
        'image_path',
        'setpoint_ppm',
        'hysteresis_ppm',
        'dose_duration_seconds',
        'days_to_harvest',
        'threshold_humidity',
        'threshold_temperature',
    ];

    protected function casts(): array
    {
        return [
            'setpoint_ppm' => 'integer',
            'hysteresis_ppm' => 'integer',
            'dose_duration_seconds' => 'integer',
            'days_to_harvest' => 'integer',
            'threshold_humidity' => 'integer',
            'threshold_temperature' => 'integer',
        ];
    }

    /**
     * Pilihan varietas untuk pop up mode otomatis.
     *
     * @return array<string, array<string, int|string|null>>
     */
    public static function options(): array
    {
        return static::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (self $variety) => [
                $variety->slug => [
                    'label' => $variety->name,
                    'latin' => $variety->latin_name,
                    'description' => $variety->description,
                    'image_url' => $variety->imageUrl(),
                    'setpoint_ppm' => $variety->setpoint_ppm,
                    'hysteresis_ppm' => $variety->hysteresis_ppm,
                    'dose_duration_seconds' => $variety->dose_duration_seconds,
                    'days_to_harvest' => $variety->days_to_harvest,
                    'threshold_humidity' => $variety->threshold_humidity,
                    'threshold_temperature' => $variety->threshold_temperature,
                ],
            ])
            ->all();
    }

    public static function findBySlug(?string $slug): ?self
    {
        if (! $slug) {
            return null;
        }

        return static::where('slug', $slug)->first();
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return asset('storage/'.$this->image_path);
    }
}
