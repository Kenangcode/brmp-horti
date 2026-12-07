<?php

use App\Http\Controllers\Api\CocopeatDeviceController;
use App\Http\Controllers\Api\HydroponicDeviceController;
use App\Http\Controllers\Api\SensorDataController;
use App\Http\Middleware\VerifyIotApiKey;
use Illuminate\Support\Facades\Route;

// Endpoint tujuan ESP32 (Metode: POST) - SUDAH DIGEMBOK DENGAN API KEY
Route::post('/sensor/store', [SensorDataController::class, 'store'])->middleware(VerifyIotApiKey::class);

// Endpoint ESP32 hidroponik - ambil setpoint/mode/perintah dosing manual & lapor hasil dosing
Route::middleware(VerifyIotApiKey::class)->group(function () {
    Route::get('/hydroponic/config', [HydroponicDeviceController::class, 'config']);
    Route::post('/dosing/log', [HydroponicDeviceController::class, 'storeDosingLog']);
    Route::get('/cocopeat/config', [CocopeatDeviceController::class, 'config']);
});

// Endpoint tujuan Frontend Dashboard (Metode: GET) - BISA DIAKSES DASHBOARD
Route::get('/sensor/latest', [SensorDataController::class, 'latest']);
