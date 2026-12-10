<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SensorData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SensorDataController extends Controller
{
    /**
     * Fungsi untuk menerima POST data dari ESP32
     *
     * Tanpa field `type` data dianggap sensor tanah (cocopeat) agar perangkat lama tetap kompatibel.
     * type=hidroponik mewajibkan tds_ppm; ph_air dan suhu_air bersifat opsional
     * (rangkaian hidroponik memakai sensor pH dan TDS).
     * type=cocopeat mewajibkan kelembapan dan status pompa; ph_tanah opsional karena
     * rangkaian cocopeat tidak memakai probe pH, tds_ppm menggantikan suhu_tanah sehingga
     * suhu_tanah tidak lagi wajib.
     */
    public function store(Request $request)
    {
        $type = $request->input('type', 'cocopeat');

        // Validasi format data yang dikirim ESP32
        $validated = $request->validate([
            'type' => ['sometimes', Rule::in(['hidroponik', 'cocopeat'])],
            'suhu_tanah' => ['sometimes', 'nullable', 'numeric'],
            'kelembapan_tanah' => [Rule::requiredIf($type === 'cocopeat'), 'nullable', 'numeric', 'min:0', 'max:100'],
            'ph_tanah' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:14'],
            'pompa_aktif' => [Rule::requiredIf($type === 'cocopeat'), 'nullable', 'boolean'],
            'tds_ppm' => [Rule::requiredIf($type === 'hidroponik'), 'nullable', 'numeric', 'min:0'],
            'ph_air' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:14'],
            'suhu_air' => ['sometimes', 'nullable', 'numeric'],
            'dosing_a_aktif' => ['sometimes', 'boolean'],
            'dosing_b_aktif' => ['sometimes', 'boolean'],
        ]);

        $validated['type'] = $type;

        // Simpan data ke database
        $sensorData = SensorData::create($validated);

        // Kirim respon balik ke ESP32
        return response()->json([
            'status' => 'success',
            'message' => 'Data sensor berhasil disimpan',
            'data' => $sensorData
        ], 201);
    }

    /**
     * Fungsi untuk Dashboard mengambil data terbaru secara real-time
     * Opsional: ?type=hidroponik|cocopeat
     */
    public function latest(Request $request)
    {
        $request->validate(['type' => ['sometimes', Rule::in(['hidroponik', 'cocopeat'])]]);

        // Ambil 1 baris data yang paling baru
        $latestData = SensorData::query()
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->latest()
            ->first();

        return response()->json([
            'status' => 'success',
            'data' => $latestData
        ]);
    }

    /**
     * Fungsi untuk Export Data Sensor ke format CSV (semua pengguna yang login).
     */
    public function export(): StreamedResponse
    {
        $fileName = 'data_sensor_brmp_' . date('Y-m-d_H-i-s') . '.csv';
        
        // Ambil semua data sensor dari database (diurutkan dari yang terbaru)
        $sensors = SensorData::latest()->get();

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($sensors) {
            $file = fopen('php://output', 'w');
            
            // Header Kolom di file CSV
            fputcsv($file, [
                'ID', 'Jenis Lahan', 'Suhu Tanah (°C)', 'Kelembapan (%)', 'pH Tanah', 'Status Pompa',
                'TDS (PPM)', 'pH Air', 'Suhu Air (°C)', 'Dosing A', 'Dosing B', 'Waktu Tercatat',
            ]);

            // Masukkan data baris per baris dari database
            foreach ($sensors as $sensor) {
                $isHydro = $sensor->type === 'hidroponik';

                fputcsv($file, [
                    $sensor->id,
                    $sensor->type,
                    $sensor->suhu_tanah,
                    $sensor->kelembapan_tanah,
                    $sensor->ph_tanah,
                    $isHydro ? '-' : ($sensor->pompa_aktif ? 'Menyiram' : 'Mati / Standby'),
                    $sensor->tds_ppm,
                    $sensor->ph_air,
                    $sensor->suhu_air,
                    $isHydro ? ($sensor->dosing_a_aktif ? 'Aktif' : 'Mati') : '-',
                    $isHydro ? ($sensor->dosing_b_aktif ? 'Aktif' : 'Mati') : '-',
                    $sensor->created_at
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}