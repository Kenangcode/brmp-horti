<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesSchedule;
use App\Models\CocopeatSetting;
use App\Models\DosingCommand;
use App\Models\SensorData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pengaturan panel kontrol irigasi Media Cocopeat.
 */
class CocopeatController extends Controller
{
    use ValidatesSchedule;

    public function overview(Request $request): JsonResponse
    {
        $request->validate(['range' => ['sometimes', Rule::in(['1jam', '24jam'])]]);

        $range = $request->input('range', '1jam');
        $since = $range === '24jam' ? now()->subDay() : now()->subHour();

        $readings = SensorData::where('type', 'cocopeat')
            ->where('created_at', '>=', $since)
            ->oldest()
            ->get(['kelembapan_tanah', 'suhu_tanah', 'tds_ppm', 'pompa_aktif', 'created_at']);

        // Batasi jumlah titik grafik agar tetap ringan.
        $step = max(1, (int) ceil($readings->count() / 60));
        $series = $readings->values()->filter(fn ($_, $i) => $i % $step === 0)->values();

        $status = $this->statusPayload();

        return response()->json([
            'status' => 'success',
            'setting' => $status['setting'],
            'latest' => $status['latest'],
            'series' => [
                'labels' => $series->map(fn ($reading) => $reading->created_at->format($range === '24jam' ? 'H:i' : 'H:i:s')),
                'moisture' => $series->pluck('kelembapan_tanah'),
                'temp' => $series->pluck('suhu_tanah'),
                'tds' => $series->pluck('tds_ppm'),
            ],
        ]);
    }

    /**
     * Status ringan untuk polling dashboard: tanpa data grafik.
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
        ] + $this->statusPayload());
    }

    /**
     * Payload status yang dipakai overview dan endpoint polling.
     */
    private function statusPayload(): array
    {
        $setting = CocopeatSetting::current();
        $latest = SensorData::where('type', 'cocopeat')->latest()->first();

        return [
            'setting' => [
                'mode' => $setting->mode,
                'is_running' => $setting->is_running,
                'started_at' => $setting->started_at,
                'plant_variety' => $setting->plant_variety,
                'pump_manual_state' => $setting->pump_manual_state,
                'plant_label' => $setting->plantLabel(),
                'threshold_humidity' => $setting->threshold_humidity,
                'threshold_temperature' => $setting->threshold_temperature,
                'setpoint_ppm' => $setting->setpoint_ppm,
                'hysteresis_ppm' => $setting->hysteresis_ppm,
                'dose_duration_seconds' => $setting->dose_duration_seconds,
                'schedule_summary' => $setting->scheduleSummary(),
                'mixing_required' => $setting->mixingRequired(),
                'mixing_pending_since' => $setting->mixing_pending_since,
                'mixing_acknowledged_at' => $setting->mixing_acknowledged_at,
            ],
            'latest' => $latest,
            'device_online' => $latest !== null && $latest->created_at->greaterThan(now()->subMinutes(2)),
        ];
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['sometimes', Rule::in(['auto', 'manual'])],
            'is_running' => ['sometimes', 'boolean'],
            'pump_manual_state' => ['sometimes', Rule::in(['on', 'off'])],
            'threshold_humidity' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'threshold_temperature' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'setpoint_ppm' => ['sometimes', 'integer', 'min:100', 'max:3000'],
            'hysteresis_ppm' => ['sometimes', 'integer', 'min:10', 'max:500'],
            'dose_duration_seconds' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'plant_variety' => [
                'sometimes',
                'string',
                Rule::exists('plant_varieties', 'slug'),
            ],
            'schedule_duration_seconds' => ['sometimes', 'integer', 'min:1', 'max:300'],
            ...$this->scheduleRules(),
        ]);

        $setting = CocopeatSetting::current();

        // Pompa manual hanya dapat diubah saat alat menyala pada mode manual.
        if (array_key_exists('pump_manual_state', $validated)) {
            $effectiveMode = $validated['mode'] ?? $setting->mode;
            $effectiveRunning = $validated['is_running'] ?? $setting->is_running;

            if ($effectiveMode !== 'manual' || ! $effectiveRunning) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pompa manual hanya dapat dijalankan saat alat menyala dan berada pada Mode Manual.',
                ], 422);
            }
        }

        // Menghentikan alat tidak mengubah mode; pompa dimatikan untuk keamanan.
        if (($validated['is_running'] ?? null) === false) {
            $validated['pump_manual_state'] = 'off';
        }

        // Mode otomatis selalu berarti alat sedang berjalan.
        if (($validated['mode'] ?? null) === 'auto') {
            $validated['is_running'] = true;
        }

        if (($validated['is_running'] ?? null) === true && ! $setting->started_at) {
            if (empty($validated['plant_variety'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pilih varietas terlebih dahulu sebelum menyalakan alat.',
                ], 422);
            }

            $validated['started_at'] = now();
            $validated['mode'] = $validated['mode'] ?? 'manual';
            $validated['pump_manual_state'] = 'off';
        }

        $this->assertScheduleIsValid($validated, $setting->only([
            'schedule_enabled',
            'schedule_type',
            'schedule_interval_minutes',
            'schedule_start_time',
            'schedule_end_time',
            'schedule_times',
        ]));

        $setting->update($validated);

        return response()->json([
            'status' => 'success',
            'setting' => $setting->fresh(),
            'schedule_summary' => $setting->scheduleSummary(),
        ]);
    }

    /**
     * Antrikan perintah dosing nutrisi manual ke toren untuk media cocopeat.
     * Hanya diizinkan saat alat menyala pada mode manual, dan hanya satu
     * perintah aktif pada satu waktu agar pompa tidak bertumpuk.
     */
    public function dose(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pump' => ['required', Rule::in(['A', 'B', 'AB'])],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $setting = CocopeatSetting::current();

        if ($setting->mode !== 'manual' || ! $setting->is_running) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dosing nutrisi hanya dapat dijalankan saat alat menyala dan berada pada Mode Manual.',
            ], 422);
        }

        // Perintah lama yang tidak pernah dilaporkan perangkat jangan mengunci tombol.
        DosingCommand::where('media', 'cocopeat')
            ->whereIn('status', ['pending', 'sent'])
            ->where('created_at', '<', now()->subMinutes(2))
            ->update(['status' => 'expired']);

        // Cegah klik ganda pada pompa yang sama.
        if (DosingCommand::where('media', 'cocopeat')
            ->whereIn('status', ['pending', 'sent'])
            ->where('pump', $validated['pump'])
            ->where('created_at', '>=', now()->subSeconds(5))
            ->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Perintah pompa '.$validated['pump'].' baru saja dikirim. Tunggu beberapa detik.',
            ], 429);
        }

        // Perangkat mengambil satu perintah per polling (5 detik), jadi antrian
        // dua perintah masih aman (mis. pompa A lalu pompa B).
        if (DosingCommand::where('media', 'cocopeat')
            ->whereIn('status', ['pending', 'sent'])
            ->count() >= 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Antrian dosing sudah penuh (2 perintah). Tunggu perintah sebelumnya selesai.',
            ], 409);
        }

        $command = DosingCommand::create($validated + [
            'media' => 'cocopeat',
            'user_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        return response()->json(['status' => 'success', 'command' => $command], 201);
    }

    /**
     * Petugas mengonfirmasi nutrisi di toren sudah diaduk manual.
     * Setelah ini ESP32 boleh menjalankan irigasi & dosing otomatis lagi.
     */
    public function mixingDone(): JsonResponse
    {
        $setting = CocopeatSetting::current();
        $setting->acknowledgeMixing();

        return response()->json([
            'status' => 'success',
            'mixing' => [
                'required' => false,
                'pending_since' => null,
                'acknowledged_at' => $setting->mixing_acknowledged_at?->toIso8601String(),
            ],
        ]);
    }
}
