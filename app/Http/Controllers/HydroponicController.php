<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesSchedule;
use App\Models\DosingCommand;
use App\Models\DosingLog;
use App\Models\HydroponicSetting;
use App\Models\SensorData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Aksi web untuk kontrol hidroponik (setting + dosing manual) dan data dashboard.
 */
class HydroponicController extends Controller
{
    use ValidatesSchedule;

    /**
     * Data untuk dashboard hidroponik: sensor terbaru, grafik, log dosing, dan setting.
     */
    public function overview(Request $request)
    {
        $request->validate(['range' => ['sometimes', Rule::in(['1jam', '24jam'])]]);

        $since = $request->input('range', '1jam') === '24jam' ? now()->subDay() : now()->subHour();

        $readings = SensorData::where('type', 'hidroponik')
            ->where('created_at', '>=', $since)
            ->oldest()
            ->get(['tds_ppm', 'suhu_air', 'ph_air', 'created_at']);

        // Batasi jumlah titik grafik agar tetap ringan
        $step = max(1, (int) ceil($readings->count() / 60));
        $series = $readings->values()->filter(fn ($_, $i) => $i % $step === 0)->values();

        $status = $this->statusPayload();

        return response()->json([
            'status' => 'success',
            'setting' => $status['setting'],
            'latest' => $status['latest'],
            'series' => [
                'labels' => $series->map(fn ($r) => $r->created_at->format($request->range === '24jam' ? 'H:i' : 'H:i:s')),
                'tds' => $series->pluck('tds_ppm'),
                'ph' => $series->pluck('ph_air'),
                'temp' => $series->pluck('suhu_air'),
            ],
            'logs' => $status['logs'],
            'pending_command' => $status['pending_command'],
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
        $latest = SensorData::where('type', 'hidroponik')->latest()->first();

        return [
            'setting' => HydroponicSetting::current(),
            'latest' => $latest,
            'device_online' => $latest !== null && $latest->created_at->greaterThan(now()->subMinutes(2)),
            'logs' => DosingLog::latest()->limit(8)->get()->map(fn ($l) => [
                'pump' => $l->pump,
                'source' => $l->source,
                'duration_seconds' => $l->duration_seconds,
                'volume_ml' => $l->volume_ml,
                'ppm_before' => $l->ppm_before,
                'ppm_after' => $l->ppm_after,
                'time' => $l->created_at->format('d M, H:i'),
            ]),
            'pending_command' => DosingCommand::whereIn('status', ['pending', 'sent'])->exists(),
        ];
    }

    /**
     * Simpan mode operasi & parameter closed-loop (setpoint, histeresis, durasi dosis).
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'mode' => ['sometimes', Rule::in(['auto', 'manual'])],
            'plant_type' => ['sometimes', Rule::exists('plant_varieties', 'slug')],
            'is_running' => ['sometimes', 'boolean'],
            'setpoint_ppm' => ['sometimes', 'integer', 'min:100', 'max:3000'],
            'hysteresis_ppm' => ['sometimes', 'integer', 'min:10', 'max:500'],
            'dose_duration_seconds' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'schedule_duration_seconds' => ['sometimes', 'integer', 'min:1', 'max:10'],
            ...$this->scheduleRules(),
        ]);

        // Menghentikan alat tidak mengubah mode; mode terakhir disimpan untuk melanjutkan saat alat dinyalakan kembali.
        // Mode otomatis selalu berarti alat sedang berjalan.
        if (($validated['mode'] ?? null) === 'auto') {
            $validated['is_running'] = true;
        }

        $setting = HydroponicSetting::current();

        if (($validated['is_running'] ?? null) === true && ! $setting->started_at) {
            if (empty($validated['plant_type'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pilih tanaman terlebih dahulu sebelum menyalakan alat.',
                ], 422);
            }

            $validated['started_at'] = now();
            $validated['mode'] = $validated['mode'] ?? 'manual';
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
            'plant_label' => $setting->plantLabel(),
            'schedule_summary' => $setting->scheduleSummary(),
        ]);
    }

    /**
     * Antrikan perintah dosing manual. Hanya diizinkan pada mode manual,
     * dan hanya satu perintah aktif pada satu waktu agar pompa tidak bertumpuk.
     */
    public function dose(Request $request)
    {
        $validated = $request->validate([
            'pump' => ['required', Rule::in(['A', 'B', 'AB'])],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $setting = HydroponicSetting::current();

        if ($setting->mode !== 'manual' || ! $setting->is_running) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dosing manual hanya dapat dijalankan saat alat menyala dan berada pada Mode Manual.',
            ], 422);
        }

        // Perintah lama yang tidak pernah dilaporkan perangkat jangan mengunci tombol.
        DosingCommand::where('media', 'hidroponik')
            ->whereIn('status', ['pending', 'sent'])
            ->where('created_at', '<', now()->subMinutes(2))
            ->update(['status' => 'expired']);

        // Cegah klik ganda pada pompa yang sama.
        if (DosingCommand::where('media', 'hidroponik')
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
        if (DosingCommand::where('media', 'hidroponik')
            ->whereIn('status', ['pending', 'sent'])
            ->count() >= 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Antrian dosing sudah penuh (2 perintah). Tunggu perintah sebelumnya selesai.',
            ], 409);
        }

        $command = DosingCommand::create($validated + [
            'media' => 'hidroponik',
            'user_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        return response()->json(['status' => 'success', 'command' => $command], 201);
    }

    /**
     * Petugas mengonfirmasi nutrisi di tandon sudah diaduk manual.
     * Setelah ini ESP32 boleh menjalankan dosing otomatis lagi.
     */
    public function mixingDone(): JsonResponse
    {
        $setting = HydroponicSetting::current();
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
