<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SensorData;
use Carbon\Carbon;

class SensorDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();
        $data = [];

        for ($i = 0; $i < 50; $i++) {
            // Generate data yang terlihat natural mundur ke belakang (setiap 30 menit)
            $time = $now->copy()->subMinutes($i * 30);
            
            // Suhu tanah antara 22.0 hingga 28.0 derajat
            $suhu = rand(220, 280) / 10;
            
            // Kelembapan antara 40% hingga 80%
            $kelembapan = rand(40, 80);
            
            // pH antara 6.0 hingga 7.5
            $ph = rand(60, 75) / 10;
            
            // Simulasi: Jika kelembapan di bawah 50, pompa menyala
            $pompa = $kelembapan < 50 ? true : false;

            $data[] = [
                'suhu_tanah' => $suhu,
                'kelembapan_tanah' => $kelembapan,
                'ph_tanah' => $ph,
                'pompa_aktif' => $pompa,
                'created_at' => $time,
                'updated_at' => $time,
            ];
        }

        // Insert batch ke database
        SensorData::insert($data);
    }
}
