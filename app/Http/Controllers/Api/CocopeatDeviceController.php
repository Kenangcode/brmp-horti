<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CocopeatSetting;
use App\Models\DosingCommand;
use Illuminate\Support\Facades\DB;

/**
 * Endpoint khusus ESP32 untuk konfigurasi irigasi Media Cocopeat.
 */
class CocopeatDeviceController extends Controller
{
    /**
     * ESP32 cocopeat melakukan polling konfigurasi mode, jadwal, threshold,
     * pompa manual, parameter nutrisi closed-loop, dan perintah dosing manual.
     */
    public function config()
    {
        $setting = CocopeatSetting::current();

        // Ambil perintah dosing tertua yang masih pending untuk media cocopeat saja,
        // secara atomik agar tidak terkirim dua kali ke perangkat.
        $command = DB::transaction(function () {
            $command = DosingCommand::where('media', 'cocopeat')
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
                'plant_variety' => $setting->plant_variety,
                'plant_label' => $setting->plantLabel(),
                'is_running' => $setting->is_running,
                'pump_manual_state' => $setting->pump_manual_state,
                'threshold_humidity' => $setting->threshold_humidity,
                'threshold_temperature' => $setting->threshold_temperature,
                'setpoint_ppm' => $setting->setpoint_ppm,
                'hysteresis_ppm' => $setting->hysteresis_ppm,
                'dose_duration_seconds' => $setting->dose_duration_seconds,
                // Nutrisi diaduk manual: selama `required` true, perangkat
                // menahan irigasi & dosing otomatis sampai dikonfirmasi web.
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
}

