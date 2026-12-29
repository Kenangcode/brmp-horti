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
use App\Models\DosingCommand;
use App\Models\DosingLog;
use App\Models\HydroponicSetting;
use App\Models\SensorData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Halaman Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rute Halaman Kontrol Irigasi (Dikembalikan)
    $controlData = function () {
        // "Online" = perangkat masih mengirim data sensor dalam 2 menit terakhir.
        // Berbeda dari `is_running` yang menandakan sesi kontrol di web.
        $onlineSince = now()->subMinutes(2);
        $cocopeat = CocopeatSetting::current();
        $cocoLatest = SensorData::where('type', 'cocopeat')->latest()->first();
        $hydroLatest = SensorData::where('type', 'hidroponik')->latest()->first();

        return [
            'setting' => HydroponicSetting::current(),
            'cocopeat' => $cocopeat,
            'hydroOnline' => $hydroLatest !== null && $hydroLatest->created_at->greaterThan($onlineSince),
            'cocoOnline' => $cocoLatest !== null && $cocoLatest->created_at->greaterThan($onlineSince),
            // Status valve sebenarnya dari perangkat; bila belum ada data,
            // pakai perintah terakhir di web sebagai perkiraan.
            'cocoValve' => $cocoLatest !== null
                ? (bool) $cocoLatest->pompa_aktif
                : $cocopeat->pump_manual_state === 'on',
        ];
    };

    // Wizard stepper 4 langkah — satu-satunya halaman Pusat Kontrol.
    Route::get('/control', function () use ($controlData) {
        return view('control-wizard', $controlData());
    })->name('control');

    // Status online tiap perangkat untuk indikator di top bar.
    Route::get('/status/devices', function () {
        $since = now()->subMinutes(2);
        $result = [];

        foreach (['hidroponik', 'cocopeat'] as $type) {
            $latest = SensorData::where('type', $type)->latest()->first();
            $result[$type] = [
                'online' => $latest !== null && $latest->created_at->greaterThan($since),
                'last_at' => $latest?->created_at?->toIso8601String(),
            ];
        }

        return response()->json($result);
    })->name('status.devices');

    // Notifikasi operasional untuk lonceng di top bar (prioritas 1-3).
    Route::get('/alerts', function () {
        $since = now()->subMinutes(2);
        $alerts = [];
        $controlUrl = route('control');

        // 1) Perangkat offline: tidak ada data sensor dalam 2 menit terakhir.
        $devices = [
            'hidroponik' => 'Hidroponik DFT',
            'cocopeat' => 'Irigasi Tetes Cocopeat',
        ];

        foreach ($devices as $type => $label) {
            $latest = SensorData::where('type', $type)->latest()->first();
            if ($latest !== null && $latest->created_at->greaterThan($since)) {
                continue;
            }

            $alerts[] = [
                'id' => 'offline-'.$type,
                'level' => 'critical',
                'title' => $label.' offline',
                'message' => $latest === null
                    ? 'Belum ada data sensor yang masuk.'
                    : 'Data terakhir '.$latest->created_at->diffForHumans().'.',
                'url' => $controlUrl.'?step=1',
            ];
        }

        // 2) Menunggu pengadukan manual.
        if (HydroponicSetting::current()->mixingRequired()) {
            $alerts[] = [
                'id' => 'mixing-hidroponik',
                'level' => 'warning',
                'title' => 'Tandon belum diaduk',
                'message' => 'Nutrisi baru masuk. Aduk lalu tekan "Pengadukan Selesai".',
                'url' => $controlUrl.'?step=4',
            ];
        }

        if (CocopeatSetting::current()->mixingRequired()) {
            $alerts[] = [
                'id' => 'mixing-cocopeat',
                'level' => 'warning',
                'title' => 'Toren belum diaduk',
                'message' => 'Nutrisi baru masuk. Aduk lalu tekan "Pengadukan Selesai".',
                'url' => $controlUrl.'?step=4',
            ];
        }

        // 3) Perintah dosing tertunda: belum diambil perangkat setelah 15 detik.
        $stale = DosingCommand::where('status', 'pending')
            ->where('created_at', '<', now()->subSeconds(15))
            ->get();

        foreach ($stale->groupBy('media') as $media => $rows) {
            $alerts[] = [
                'id' => 'pending-'.$media,
                'level' => 'warning',
                'title' => $rows->count().' perintah dosing tertunda',
                'message' => 'Perangkat '.($media === 'cocopeat' ? 'cocopeat' : 'hidroponik')
                    .' belum mengambil perintah. Cek koneksi alat.',
                'url' => $controlUrl.'?step=4',
            ];
        }

        return response()->json([
            'count' => count($alerts),
            'alerts' => $alerts,
        ]);
    })->name('alerts');

    // URL lama dialihkan ke wizard agar bookmark lama tetap berfungsi.
    Route::get('/control/advanced', function () {
        return redirect()->route('control');
    })->name('control.advanced');

    // Rute Riwayat Sensor
    Route::get('/history', function (Request $request) {
        $query = SensorData::orderBy('created_at', 'desc');

        if (in_array($request->type, ['hidroponik', 'cocopeat'], true)) {
            $query->where('type', $request->type);
        }

        $sensors = $query->paginate(10)->withQueryString();

        // Riwayat injeksi nutrisi mengikuti media yang sedang dilihat.
        $dosingLogs = $request->type === 'cocopeat'
            ? collect()
            : DosingLog::with('user')->where('media', 'hidroponik')->latest()->limit(10)->get();

        return view('history', compact('sensors', 'dosingLogs'));
    })->name('history');

    // Rute Kontrol Hidroponik (setting, dosing manual, data dashboard)
    Route::get('/hydroponic/overview', [HydroponicController::class, 'overview'])->name('hydroponic.overview');
    Route::get('/hydroponic/status', [HydroponicController::class, 'status'])->name('hydroponic.status');
    Route::post('/hydroponic/settings', [HydroponicController::class, 'updateSettings'])->name('hydroponic.settings');
    Route::post('/hydroponic/dose', [HydroponicController::class, 'dose'])->name('hydroponic.dose');
    Route::post('/hydroponic/mixing-done', [HydroponicController::class, 'mixingDone'])->name('hydroponic.mixing-done');

    // Rute Kontrol Media Cocopeat (mode, jadwal, pompa manual, threshold)
    Route::get('/cocopeat/overview', [CocopeatController::class, 'overview'])->name('cocopeat.overview');
    Route::get('/cocopeat/status', [CocopeatController::class, 'status'])->name('cocopeat.status');
    Route::post('/cocopeat/settings', [CocopeatController::class, 'updateSettings'])->name('cocopeat.settings');
    Route::post('/cocopeat/dose', [CocopeatController::class, 'dose'])->name('cocopeat.dose');
    Route::post('/cocopeat/mixing-done', [CocopeatController::class, 'mixingDone'])->name('cocopeat.mixing-done');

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
