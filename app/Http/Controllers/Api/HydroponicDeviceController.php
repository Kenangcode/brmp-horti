<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
     */
    public function storeDosingLog(Request $request)
    {
        $validated = $request->validate([
            'pump' => ['required', Rule::in(['A', 'B', 'AB'])],
            'source' => ['required', Rule::in(['auto', 'manual'])],
            'duration_seconds' => ['required', 'numeric', 'min:0'],
            'volume_ml' => ['nullable', 'numeric', 'min:0'],
            'ppm_before' => ['nullable', 'numeric', 'min:0'],
            'ppm_after' => ['nullable', 'numeric', 'min:0'],
            'command_id' => ['nullable', 'integer', 'exists:dosing_commands,id'],
        ]);

        $command = isset($validated['command_id']) ? DosingCommand::find($validated['command_id']) : null;

        $log = DosingLog::create([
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

        return response()->json(['status' => 'success', 'data' => $log], 201);
    }
}
