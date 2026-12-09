<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SensorData extends Model
{
    use HasFactory;

    // Izinkan kolom ini diisi melalui API
    protected $fillable = [
        'type',
        'suhu_tanah', 
        'kelembapan_tanah', 
        'ph_tanah', 
        'pompa_aktif',
        'tds_ppm',
        'suhu_air',
        'ph_air',
        'dosing_a_aktif',
        'dosing_b_aktif',
    ];

    protected function casts(): array
    {
        return [
            'pompa_aktif' => 'boolean',
            'dosing_a_aktif' => 'boolean',
            'dosing_b_aktif' => 'boolean',
        ];
    }
}