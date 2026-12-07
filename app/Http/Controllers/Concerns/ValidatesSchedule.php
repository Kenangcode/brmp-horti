<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Aturan validasi jadwal dosing/penyiraman yang dipakai bersama
 * oleh pengaturan hidroponik dan cocopeat.
 */
trait ValidatesSchedule
{
    /**
     * @return array<string, mixed>
     */
    protected function scheduleRules(): array
    {
        return [
            'schedule_enabled' => ['sometimes', 'boolean'],
            'schedule_type' => ['sometimes', Rule::in(['interval', 'times'])],
            'schedule_interval_minutes' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1440'],
            'schedule_start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'schedule_end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'schedule_times' => ['sometimes', 'nullable', 'array', 'max:12'],
            'schedule_times.*' => ['string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ];
    }

    /**
     * Pastikan jadwal yang aktif benar-benar memiliki interval/jam.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $current
     *
     * @throws ValidationException
     */
    protected function assertScheduleIsValid(array $validated, array $current): void
    {
        $schedule = array_merge($current, $validated);

        if (! ($schedule['schedule_enabled'] ?? false)) {
            return;
        }

        $type = $schedule['schedule_type'] ?? 'interval';

        if ($type === 'interval' && empty($schedule['schedule_interval_minutes'])) {
            throw ValidationException::withMessages([
                'schedule_interval_minutes' => 'Isi interval jadwal (menit/jam) terlebih dahulu.',
            ]);
        }

        $start = $schedule['schedule_start_time'] ?? null;
        $end = $schedule['schedule_end_time'] ?? null;

        if ($start && ! $end || ! $start && $end) {
            throw ValidationException::withMessages([
                'schedule_start_time' => 'Lengkapi jam mulai dan jam selesai rentang jadwal.',
            ]);
        }

        if ($start && $end && $start >= $end) {
            throw ValidationException::withMessages([
                'schedule_end_time' => 'Jam selesai harus lebih besar dari jam mulai.',
            ]);
        }

        if ($type === 'times' && empty(array_filter($schedule['schedule_times'] ?? []))) {
            throw ValidationException::withMessages([
                'schedule_times' => 'Tambahkan minimal satu jam dosing.',
            ]);
        }
    }
}
