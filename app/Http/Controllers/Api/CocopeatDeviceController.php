<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CocopeatSetting;

/**
 * Endpoint khusus ESP32 untuk konfigurasi irigasi Media Cocopeat.
 */
class CocopeatDeviceController extends Controller
{
    /**
     * ESP32 cocopeat melakukan polling konfigurasi mode, jadwal, threshold, dan pompa manual.
     */
    public function config()
    {
        $setting = CocopeatSetting::current();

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
                'schedule' => [
                    'enabled' => $setting->schedule_enabled,
                    'type' => $setting->schedule_type,
                    'interval_minutes' => $setting->schedule_interval_minutes,
                    'start_time' => $setting->schedule_start_time,
                    'end_time' => $setting->schedule_end_time,
                    'times' => $setting->schedule_times ?? [],
                    'duration_seconds' => $setting->schedule_duration_seconds,
                ],
            ],
        ]);
    }
}
