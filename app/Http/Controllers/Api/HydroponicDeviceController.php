<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CocopeatSetting;
use App\Models\DosingCommand;
use App\Models\DosingLog;
use App\Models\HydroponicSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Endpoint khusus ESP32 (dilindungi API key) untuk sistem dosing hidroponik.
 */
class HydroponicDeviceController extends Controller
{
    /**
     * ESP32 melakukan polling: ambil setpoint/mode terbaru + perintah dosing manual (bila ada).
     */
    public function config()
    {
        $setting = HydroponicSetting::current();

        // Ambil perintah tertua yang masih pending secara atomik agar tidak terkirim dua kali
        $command = DB::transaction(function () {
            $command = DosingCommand::where('media', 'hidroponik')
                ->where('status', 'pending')
                ->oldest()
                ->lockForUpdate()
                ->first();

            $command?->update(['status' => 'sent', 'sent_at' => now()]);

            return $command;
        });

        return response()->json([
            'status' => 'success',
            'data' => [
                'mode' => $setting->mode,
                'plant_type' => $setting->plant_type,
                'is_running' => $setting->is_running,
                'setpoint_ppm' => $setting->setpoint_ppm,
                'hysteresis_ppm' => $setting->hysteresis_ppm,
                'dose_duration_seconds' => $setting->dose_duration_seconds,
                // Nutrisi diaduk manual: selama `required` true, perangkat
                // menahan dosing otomatis sampai dikonfirmasi dari web.
                'mixing' => [
                    'required' => $setting->mixingRequired(),
                    'pending_since' => $setting->mixing_pending_since?->toIso8601String(),
                    'acknowledged_at' => $setting->mixing_acknowledged_at?->toIso8601String(),
                ],
                'schedule' => [
                    'enabled' => $setting->schedule_enabled,
                    'type' => $setting->schedule_type,
                    'interval_minutes' => $setting->schedule_interval_minutes,
                    'start_time' => $setting->schedule_start_time,
                    'end_time' => $setting->schedule_end_time,
                    'times' => $setting->schedule_times ?? [],
                    'duration_seconds' => $setting->schedule_duration_seconds,
                ],
                'command' => $command ? [
                    'id' => $command->id,
                    'pump' => $command->pump,
                    'duration_seconds' => $command->duration_seconds,
                ] : null,
            ],
        ]);
    }

    /**
     * ESP32 melaporkan satu kali injeksi nutrisi (otomatis maupun manual).
     * Laporan ini juga menandai bahwa larutan perlu diaduk manual.
     */
    public function storeDosingLog(Request $request)
    {
        $validated = $request->validate([
            'media' => ['nullable', Rule::in(['hidroponik', 'cocopeat'])],
            'pump' => ['required', Rule::in(['A', 'B', 'AB'])],
            'source' => ['required', Rule::in(['auto', 'manual'])],
            'duration_seconds' => ['required', 'numeric', 'min:0'],
            'volume_ml' => ['nullable', 'numeric', 'min:0'],
            'ppm_before' => ['nullable', 'numeric', 'min:0'],
            'ppm_after' => ['nullable', 'numeric', 'min:0'],
            'command_id' => ['nullable', 'integer', 'exists:dosing_commands,id'],
        ]);

        $command = isset($validated['command_id']) ? DosingCommand::find($validated['command_id']) : null;

        // Perangkat versi lama belum mengirim `media`; perintah dosing manual
        // tetap membawa media asalnya, sisanya dianggap hidroponik.
        $media = $validated['media'] ?? $command?->media ?? 'hidroponik';

        $log = DosingLog::create([
            'media' => $media,
            'dosing_command_id' => $command?->id,
            'user_id' => $command?->user_id,
            'pump' => $validated['pump'],
            'source' => $validated['source'],
            'duration_seconds' => $validated['duration_seconds'],
            'volume_ml' => $validated['volume_ml'] ?? null,
            'ppm_before' => $validated['ppm_before'] ?? null,
            'ppm_after' => $validated['ppm_after'] ?? null,
        ]);

        $command?->update(['status' => 'done']);

        // Nutrisi pekat baru masuk tandon/toren -> tahan aktuasi otomatis
        // sampai petugas menekan "Pengadukan Selesai" di web.
        $this->markMixingPending($media);

        return response()->json(['status' => 'success', 'data' => $log], 201);
    }

    /**
     * Tandai media yang baru menerima nutrisi agar menunggu pengadukan manual.
     */
    private function markMixingPending(string $media): void
    {
        $setting = $media === 'cocopeat'
            ? CocopeatSetting::current()
            : HydroponicSetting::current();

        $setting->markMixingPending();
    }
}
