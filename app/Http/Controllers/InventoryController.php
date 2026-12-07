<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Stok bahan/nutrisi dan alat pendukung.
 */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');

        $items = InventoryItem::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($status === 'out', fn ($query) => $query->where('quantity', '<=', 0))
            ->when($status === 'low', function ($query) {
                $query->where('quantity', '>', 0)
                    ->whereColumn('quantity', '<=', 'minimum_quantity');
            })
            ->when($status === 'available', fn ($query) => $query->whereColumn('quantity', '>', 'minimum_quantity'))
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => InventoryItem::count(),
            'low_stock' => InventoryItem::where('quantity', '>', 0)
                ->whereColumn('quantity', '<=', 'minimum_quantity')
                ->count(),
            'out_of_stock' => InventoryItem::where('quantity', '<=', 0)->count(),
            'categories' => InventoryItem::distinct()->count('category'),
            'total_value' => (float) InventoryItem::query()
                ->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as total')
                ->value('total'),
        ];

        $categories = InventoryItem::query()
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('inventory', compact('items', 'stats', 'search', 'category', 'status', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('inventory-images', 'public');
        }

        unset($validated['image'], $validated['remove_image']);
        $validated['unit_price'] = $validated['unit_price'] ?? 0;

        InventoryItem::create($validated);

        return back()->with('success', "Bahan \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $oldImage = $item->image_path;

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('inventory-images', 'public');

            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        } elseif ($request->boolean('remove_image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
            $validated['image_path'] = null;
        }

        unset($validated['image'], $validated['remove_image']);
        $validated['unit_price'] = $validated['unit_price'] ?? 0;

        $item->update($validated);

        return back()->with('success', "Stok \"{$item->name}\" berhasil diperbarui.");
    }

    public function destroy(InventoryItem $item): RedirectResponse
    {
        $name = $item->name;

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        $item->delete();

        return back()->with('success', "Bahan \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItem(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:nutrisi,media,alat,bibit,lainnya'],
            'unit' => ['required', 'in:ml,liter,gram,kg,pcs'],
            'quantity' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'minimum_quantity' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ], [], [
            'name' => 'nama bahan',
            'category' => 'kategori',
            'unit' => 'satuan',
            'quantity' => 'jumlah stok',
            'minimum_quantity' => 'batas minimum',
            'unit_price' => 'harga satuan',
            'image' => 'gambar bahan',
        ]);
    }
}
