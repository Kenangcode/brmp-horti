<?php

namespace App\Http\Controllers;

use App\Models\CocopeatSetting;
use App\Models\HydroponicSetting;
use App\Models\InventoryItem;
use App\Models\PlantLog;
use App\Models\SensorData;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $hydroSetting = HydroponicSetting::current();
        $cocopeatSetting = CocopeatSetting::current();

        $latestHydro = SensorData::where('type', 'hidroponik')->latest()->first();
        $latestCocopeat = SensorData::where('type', 'cocopeat')->latest()->first();

        $recentLogs = PlantLog::with('user')->latest()->limit(4)->get();

        $lowStock = InventoryItem::whereColumn('quantity', '<=', 'minimum_quantity')
            ->orderBy('name')
            ->limit(4)
            ->get();

        $latestHarvest = PlantLog::whereNotNull('harvested_at')
            ->orderByDesc('harvested_at')
            ->first();

        $stats = [
            'harvest_month' => PlantLog::whereNotNull('harvested_at')
                ->whereBetween('harvested_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'low_stock' => InventoryItem::whereColumn('quantity', '<=', 'minimum_quantity')->count(),
            'total_inventory' => InventoryItem::count(),
        ];

        return view('dashboard', compact(
            'hydroSetting',
            'cocopeatSetting',
            'latestHydro',
            'latestCocopeat',
            'recentLogs',
            'lowStock',
            'latestHarvest',
            'stats'
        ));
    }
}
