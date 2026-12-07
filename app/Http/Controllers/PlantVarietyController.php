<?php

namespace App\Http\Controllers;

use App\Models\CocopeatSetting;
use App\Models\HydroponicSetting;
use App\Models\PlantVariety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * CRUD varietas tanaman untuk pop up mode otomatis Kontrol Irigasi.
 */
class PlantVarietyController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateVariety($request);
        $validated['slug'] = $this->uniqueSlug($validated['name']);
        $validated['days_to_harvest'] = $validated['days_to_harvest'] ?? 30;

        $image = $request->file('image');
        unset($validated['image']);
        if ($image) {
            $validated['image_path'] = $image->store('plant-varieties', 'public');
        }

        PlantVariety::create($validated);

        return redirect()
            ->route('admin.index')
            ->with('success', "Varietas \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, PlantVariety $variety): RedirectResponse
    {
        $validated = $this->validateVariety($request, $variety);
        $validated['days_to_harvest'] = $validated['days_to_harvest'] ?? $variety->days_to_harvest ?? 30;

        // Slug tidak diubah agar referensi pengaturan tetap valid.
        $image = $request->file('image');
        unset($validated['image']);
        if ($image) {
            $oldImage = $variety->image_path;
            $validated['image_path'] = $image->store('plant-varieties', 'public');

            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        $variety->update($validated);

        return redirect()
            ->route('admin.index')
            ->with('success', "Varietas \"{$variety->name}\" berhasil diperbarui.");
    }

    public function destroy(PlantVariety $variety): RedirectResponse
    {
        $hydroSetting = HydroponicSetting::current();
        $cocoSetting = CocopeatSetting::current();

        $isReferenced =
            $hydroSetting->plant_type === $variety->slug
            || $cocoSetting->plant_variety === $variety->slug;

        $fallback = PlantVariety::whereKeyNot($variety->id)->orderBy('name')->first();

        if ($isReferenced && ! $fallback) {
            return back()->withErrors([
                'variety' => "Tambahkan varietas lain terlebih dahulu sebelum menghapus varietas \"{$variety->name}\" yang sedang dipakai.",
            ]);
        }

        $name = $variety->name;
        $image = $variety->image_path;

        DB::transaction(function () use ($variety, $hydroSetting, $cocoSetting, $fallback) {
            if ($fallback) {
                if ($hydroSetting->plant_type === $variety->slug) {
                    $hydroSetting->update(['plant_type' => $fallback->slug]);
                }

                if ($cocoSetting->plant_variety === $variety->slug) {
                    $cocoSetting->update(['plant_variety' => $fallback->slug]);
                }
            }

            $variety->delete();
        });

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('admin.index')
            ->with('success', "Varietas \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVariety(Request $request, ?PlantVariety $variety = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('plant_varieties', 'name')->ignore($variety?->id),
            ],
            'latin_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'setpoint_ppm' => ['required', 'integer', 'min:100', 'max:3000'],
            'hysteresis_ppm' => ['required', 'integer', 'min:10', 'max:500'],
            'dose_duration_seconds' => ['required', 'integer', 'min:1', 'max:10'],
            'days_to_harvest' => ['nullable', 'integer', 'min:1', 'max:365'],
            'threshold_humidity' => ['required', 'integer', 'min:0', 'max:100'],
            'threshold_temperature' => ['required', 'integer', 'min:0', 'max:100'],
        ], [], [
            'name' => 'nama varietas',
            'latin_name' => 'nama latin',
            'description' => 'deskripsi',
            'setpoint_ppm' => 'setpoint PPM',
            'hysteresis_ppm' => 'histeresis PPM',
            'dose_duration_seconds' => 'durasi dosis',
            'days_to_harvest' => 'umur panen',
            'threshold_humidity' => 'kelembapan minimum',
            'threshold_temperature' => 'suhu maksimum',
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'varietas';
        $slug = $base;
        $suffix = 2;

        while (PlantVariety::where('slug', $slug)->exists()) {
            $slug = $base.'_'.$suffix++;
        }

        return $slug;
    }
}
