<?php

use App\Http\Controllers\Api\SensorDataController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CocopeatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HydroponicController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PlantLogController;
use App\Http\Controllers\PlantVarietyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Models\CocopeatSetting;
use App\Models\DosingLog;
use App\Models\HydroponicSetting;
use App\Models\SensorData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Sementara: menerapkan migrasi kolom ph_air di production, dihapus setelah selesai.
Route::get('/__maintenance/apply-ph-air/{token}', function (string $token) {
    abort_unless($token === 'hs-20261209-c4f7b1e8', 404);

    Artisan::call('migrate', ['--force' => true]);

    return response()->json([
        'output' => Artisan::output(),
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Halaman Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rute Halaman Kontrol Irigasi (Dikembalikan)
    Route::get('/control', function () {
        return view('control', [
            'setting' => HydroponicSetting::current(),
            'cocopeat' => CocopeatSetting::current(),
        ]);
    })->name('control');

    // Rute Riwayat Sensor
    Route::get('/history', function (Request $request) {
        $query = SensorData::orderBy('created_at', 'desc');

        if (in_array($request->type, ['hidroponik', 'cocopeat'], true)) {
            $query->where('type', $request->type);
        }

        $sensors = $query->paginate(10)->withQueryString();

        // Riwayat injeksi nutrisi hanya relevan untuk hidroponik
        $dosingLogs = $request->type === 'cocopeat'
            ? collect()
            : DosingLog::with('user')->latest()->limit(10)->get();

        return view('history', compact('sensors', 'dosingLogs'));
    })->name('history');

    // Rute Kontrol Hidroponik (setting, dosing manual, data dashboard)
    Route::get('/hydroponic/overview', [HydroponicController::class, 'overview'])->name('hydroponic.overview');
    Route::get('/hydroponic/status', [HydroponicController::class, 'status'])->name('hydroponic.status');
    Route::post('/hydroponic/settings', [HydroponicController::class, 'updateSettings'])->name('hydroponic.settings');
    Route::post('/hydroponic/dose', [HydroponicController::class, 'dose'])->name('hydroponic.dose');

    // Rute Kontrol Media Cocopeat (mode, jadwal, pompa manual, threshold)
    Route::get('/cocopeat/overview', [CocopeatController::class, 'overview'])->name('cocopeat.overview');
    Route::get('/cocopeat/status', [CocopeatController::class, 'status'])->name('cocopeat.status');
    Route::post('/cocopeat/settings', [CocopeatController::class, 'updateSettings'])->name('cocopeat.settings');

    // Rute Catatan & Panen Tanaman
    Route::get('/plant-log', [PlantLogController::class, 'index'])->name('plant-log');
    Route::post('/plant-log', [PlantLogController::class, 'store'])->name('plant-log.store');
    Route::post('/plant-log/harvest', [PlantLogController::class, 'harvest'])->name('plant-log.harvest');

    // Stok Bahan
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::patch('/inventory/{item}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::delete('/inventory/{item}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    // Rute Export CSV (tersedia untuk Admin & Petugas Lapangan)
    Route::get('/sensor/export', [SensorDataController::class, 'export'])->name('sensor.export');

    // Rute Administrasi Web (khusus Admin)
    Route::middleware('admin')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');

        Route::get('/admin/plant-varieties', [PlantVarietyController::class, 'index'])->name('admin.plant-varieties.index');
        Route::post('/admin/plant-varieties', [PlantVarietyController::class, 'store'])->name('admin.plant-varieties.store');
        Route::patch('/admin/plant-varieties/{variety}', [PlantVarietyController::class, 'update'])->name('admin.plant-varieties.update');
        Route::delete('/admin/plant-varieties/{variety}', [PlantVarietyController::class, 'destroy'])->name('admin.plant-varieties.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // Rute Profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
