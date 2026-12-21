<?php

namespace App\Models;

use App\Models\Concerns\HasMixingState;
use Illuminate\Database\Eloquent\Model;

class CocopeatSetting extends Model
{
    use HasMixingState;

    /**
     * `mixing_required` dihitung dari status pengadukan manual, jadi perlu
     * ikut terkirim ke panel web bersama atribut lain.
     */
    protected $appends = ['mixing_required'];

    protected $fillable = [
        'mode',
        'plant_variety',
        'is_running',
        'started_at',
        'schedule_enabled',
        'schedule_type',
        'schedule_interval_minutes',
        'schedule_start_time',
        'schedule_end_time',
        'schedule_times',
        'schedule_duration_seconds',
        'threshold_humidity',
        'threshold_temperature',
        'pump_manual_state',
        'setpoint_ppm',
        'hysteresis_ppm',
        'dose_duration_seconds',
        'mixing_pending_since',
        'mixing_acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'is_running' => 'boolean',
            'started_at' => 'datetime',
            'schedule_enabled' => 'boolean',
            'schedule_times' => 'array',
            'schedule_interval_minutes' => 'integer',
            'schedule_duration_seconds' => 'integer',
            'threshold_humidity' => 'integer',
            'threshold_temperature' => 'integer',
            'setpoint_ppm' => 'integer',
            'hysteresis_ppm' => 'integer',
            'dose_duration_seconds' => 'integer',
            'mixing_pending_since' => 'datetime',
            'mixing_acknowledged_at' => 'datetime',
        ];
    }

    /**
     * Ambil satu-satunya baris pengaturan cocopeat.
     */
    public static function current(): self
    {
        return static::firstOrCreate([], [
            'mode' => 'auto',
            'plant_variety' => 'cabai_rawit',
            'is_running' => false,
            'schedule_enabled' => false,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 360,
            'schedule_times' => [],
            'schedule_duration_seconds' => 10,
            'threshold_humidity' => 40,
            'threshold_temperature' => 32,
            'pump_manual_state' => 'off',
            'setpoint_ppm' => 1000,
            'hysteresis_ppm' => 50,
            'dose_duration_seconds' => 3,
        ]);
    }

    /**
     * Nama varietas tanaman yang sedang dipilih untuk media cocopeat.
     */
    public function plantLabel(): string
    {
        return PlantVariety::findBySlug($this->plant_variety)?->name ?? 'Cabai Rawit';
    }

    /**
     * Ringkasan jadwal untuk ditampilkan di panel.
     */
    public function scheduleSummary(): string
    {
        if (! $this->schedule_enabled) {
            return 'Nonaktif';
        }

        $duration = $this->schedule_duration_seconds.' dtk';

        if ($this->schedule_type === 'times') {
            $times = array_values(array_filter($this->schedule_times ?? []));

            return $times === [] ? 'Belum diatur' : implode(', ', $times).' • '.$duration;
        }

        $minutes = (int) $this->schedule_interval_minutes;

        if ($minutes <= 0) {
            return 'Belum diatur';
        }

        $label = ($minutes >= 60 && $minutes % 60 === 0)
            ? ($minutes / 60).' jam sekali'
            : $minutes.' menit sekali';

        if ($this->schedule_start_time && $this->schedule_end_time) {
            $label = $this->schedule_start_time.'-'.$this->schedule_end_time.' • '.$label;
        }

        return $label.' • '.$duration;
    }

    /**
     * Nilai interval untuk form (jam bila kelipatan 60 menit).
     *
     * @return array{value: int, unit: string}
     */
    public function scheduleIntervalForForm(): array
    {
        $minutes = (int) $this->schedule_interval_minutes;

        if ($minutes >= 60 && $minutes % 60 === 0) {
            return ['value' => (int) ($minutes / 60), 'unit' => 'hours'];
        }

        return ['value' => $minutes > 0 ? $minutes : 60, 'unit' => 'minutes'];
    }
}
