<?php

namespace App\Http\Controllers;

use App\Models\CocopeatSetting;
use App\Models\HydroponicSetting;
use App\Models\PlantVariety;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman utama administrasi web untuk role admin.
 */
class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $userSearch = trim((string) $request->query('user_q', ''));
        $varietySearch = trim((string) $request->query('variety_q', ''));

        $users = User::query()
            ->when($userSearch !== '', function ($query) use ($userSearch) {
                $query->where(function ($query) use ($userSearch) {
                    $query->where('name', 'like', "%{$userSearch}%")
                        ->orWhere('email', 'like', "%{$userSearch}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->simplePaginate(6, ['*'], 'users_page')
            ->withQueryString();

        $varieties = PlantVariety::query()
            ->when($varietySearch !== '', function ($query) use ($varietySearch) {
                $query->where(function ($query) use ($varietySearch) {
                    $query->where('name', 'like', "%{$varietySearch}%")
                        ->orWhere('latin_name', 'like', "%{$varietySearch}%")
                        ->orWhere('description', 'like', "%{$varietySearch}%");
                });
            })
            ->orderBy('name')
            ->simplePaginate(6, ['*'], 'varieties_page')
            ->withQueryString();

        $stats = [
            'users' => User::count(),
            'admins' => User::where('role', User::ROLE_ADMIN)->count(),
            'petugas' => User::where('role', User::ROLE_PETUGAS_LAPANGAN)->count(),
            'varieties' => PlantVariety::count(),
            'current_variety' => HydroponicSetting::current()->plantLabel(),
            'current_cocopeat_variety' => CocopeatSetting::current()->plantLabel(),
        ];

        $hydroSetting = HydroponicSetting::current();
        $cocoSetting = CocopeatSetting::current();

        $activeSlugs = collect([$hydroSetting->plant_type, $cocoSetting->plant_variety])
            ->filter()
            ->unique()
            ->values();

        $currentHydroVariety = PlantVariety::where('slug', $hydroSetting->plant_type)->first();
        $currentCocopeatVariety = PlantVariety::where('slug', $cocoSetting->plant_variety)->first();

        $initialEditUser = null;
        if (old('form') === 'edit-user' && old('user_id')) {
            $initialEditUser = [
                'id' => (int) old('user_id'),
                'name' => old('name', ''),
                'email' => old('email', ''),
                'role' => old('role', User::ROLE_PETUGAS_LAPANGAN),
            ];
        }

        $initialEditVariety = null;
        if (old('form') === 'edit-variety' && old('variety_id')) {
            $editingVariety = PlantVariety::find(old('variety_id'));
            $initialEditVariety = [
                'id' => (int) old('variety_id'),
                'name' => old('name', ''),
                'latin_name' => old('latin_name', ''),
                'description' => old('description', ''),
                'image_url' => $editingVariety?->imageUrl(),
                'setpoint_ppm' => old('setpoint_ppm', $editingVariety?->setpoint_ppm ?? 1200),
                'hysteresis_ppm' => old('hysteresis_ppm', $editingVariety?->hysteresis_ppm ?? 50),
                'dose_duration_seconds' => old('dose_duration_seconds', $editingVariety?->dose_duration_seconds ?? 3),
                'days_to_harvest' => old('days_to_harvest', $editingVariety?->days_to_harvest ?? 30),
                'threshold_humidity' => old('threshold_humidity', $editingVariety?->threshold_humidity ?? 40),
                'threshold_temperature' => old('threshold_temperature', $editingVariety?->threshold_temperature ?? 32),
            ];
        }

        return view('admin.index', compact(
            'users',
            'varieties',
            'stats',
            'userSearch',
            'varietySearch',
            'activeSlugs',
            'currentHydroVariety',
            'currentCocopeatVariety',
            'initialEditUser',
            'initialEditVariety'
        ));
    }
}
