<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\CocopeatSetting;
use App\Models\HydroponicSetting;
use App\Models\PlantLog;
use Illuminate\Support\Facades\DB;

class PlantLogController extends Controller
{
    public function index()
    {
        // Ambil catatan tanaman terbaru, termasuk data panen.
        $logs = PlantLog::with('user')->latest()->get();

        $harvestLogs = $logs->filter(fn (PlantLog $log) => $log->isHarvest());
        $harvestCount = $harvestLogs->count();
        $harvestThisMonth = $harvestLogs
            ->filter(fn (PlantLog $log) => $log->harvested_at->isSameMonth(now()))
            ->count();
        $latestHarvest = $harvestLogs->sortByDesc('harvested_at')->first();

        return view('plant-log', compact('logs', 'harvestCount', 'harvestThisMonth', 'latestHarvest'));
    }

    public function store(Request $request)
    {
        $rules = [
            'type' => 'required|in:hidroponik,cocopeat',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            // Tanggal tanam dan panen (opsional, berlaku untuk kedua jenis lahan).
            'planted_at' => 'nullable|date',
            'harvested_at' => 'nullable|date',
            // Morfologi tanaman (opsional)
            'tinggi_cm' => 'nullable|numeric|min:0|max:500',
            'jumlah_daun' => 'nullable|integer|min:0|max:200',
            'diameter_tajuk_cm' => 'nullable|numeric|min:0|max:300',
            'berat_segar_g' => 'nullable|numeric|min:0|max:10000',
            'berat_kering_g' => 'nullable|numeric|min:0|max:10000',
        ];

        if ($request->filled('planted_at')) {
            $rules['harvested_at'] .= '|after_or_equal:planted_at';
        }

        $validated = $request->validate($rules);

        // Data morfologi hanya relevan untuk hidroponik (sawi pagoda)
        if ($validated['type'] !== 'hidroponik') {
            $validated = array_diff_key($validated, array_flip([
                'tinggi_cm', 'jumlah_daun', 'diameter_tajuk_cm', 'berat_segar_g', 'berat_kering_g',
            ]));
        }

        PlantLog::create($validated + ['user_id' => auth()->id()]);

        $message = ! empty($validated['harvested_at'])
            ? 'Catatan panen berhasil disimpan!'
            : 'Catatan berhasil ditambahkan!';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Catat panen dari panel Kontrol Irigasi dan hentikan alat terkait.
     */
    public function harvest(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:hidroponik,cocopeat',
            'harvested_at' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'stop_device' => 'sometimes|boolean',
        ]);

        $type = $validated['type'];
        $harvestedAt = $validated['harvested_at'] ?? now()->toDateString();
        $notes = trim((string) ($validated['notes'] ?? ''));

        $setting = $type === 'hidroponik'
            ? HydroponicSetting::current()
            : CocopeatSetting::current();

        $log = DB::transaction(function () use ($type, $harvestedAt, $notes, $setting, $request) {
            // Panen selalu mengakhiri sesi tanam. Alat harus dinyalakan ulang dan tanaman dipilih kembali.
            if ($type === 'hidroponik') {
                $setting->update([
                    'mode' => 'manual',
                    'is_running' => false,
                    'started_at' => null,
                ]);
            } else {
                $setting->update([
                    'mode' => 'manual',
                    'is_running' => false,
                    'started_at' => null,
                    'pump_manual_state' => 'off',
                ]);
            }

            return PlantLog::create([
                'user_id' => $request->user()->id,
                'type' => $type,
                'title' => 'Panen '.$setting->plantLabel(),
                'description' => $notes !== ''
                    ? $notes
                    : 'Panen dicatat dari panel Pusat Kontrol. Sesi tanam direset; nyalakan alat dan pilih tanaman kembali untuk memulai sesi baru.',
                'harvested_at' => $harvestedAt,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Panen berhasil dicatat. Sesi tanam direset; nyalakan alat dan pilih tanaman untuk sesi berikutnya.',
            'log' => $log,
            'setting' => $setting->fresh(),
            'schedule_summary' => $setting->scheduleSummary(),
        ]);
    }
}
