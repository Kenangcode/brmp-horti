<x-brmp-layout>
    <x-slot:title>Stok Bahan - BRMP Hortikultura</x-slot:title>

    @php
        $categoryLabels = [
            'nutrisi' => 'Nutrisi',
            'media' => 'Media Tanam',
            'alat' => 'Alat',
            'bibit' => 'Bibit',
            'lainnya' => 'Lainnya',
        ];
        $formatQty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
        $formatRupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    @endphp

    <div x-data="{
        itemOpen: false,
        editMode: false,
        imagePreview: null,
        itemForm: { id: null, name: '', category: 'nutrisi', unit: 'ml', quantity: 0, minimum_quantity: 0, unit_price: 0, notes: '', image_url: null },
        openAdd() {
            this.itemForm = { id: null, name: '', category: 'nutrisi', unit: 'ml', quantity: 0, minimum_quantity: 0, unit_price: 0, notes: '', image_url: null };
            this.imagePreview = null;
            this.editMode = false;
            this.itemOpen = true;
        },
        openEdit(item) {
            this.itemForm = { ...item };
            this.imagePreview = item.image_url || null;
            this.editMode = true;
            this.itemOpen = true;
        },
        previewImage(event) {
            const file = event.target.files?.[0];
            if (file) {
                this.imagePreview = URL.createObjectURL(file);
            }
        }
    }" class="space-y-4">
        @if(session('success'))
        <div class="p-3 rounded-xl bg-green-50 border border-green-200 text-green-700 flex items-center gap-2 text-sm">
            <i class="fa-solid fa-check-circle"></i>
            <p class="font-medium text-sm">{{ session('success') }}</p>
        </div>
        @endif

        @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
            <div class="flex items-center gap-3 mb-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <p class="font-medium text-sm">Perubahan gagal disimpan:</p>
            </div>
            <ul class="list-disc list-inside text-sm ml-6">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- HEADER -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-brandMuted">Inventaris / Stok Bahan</p>
                <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight mt-1">Semua Stok Bahan</h1>
                <p class="text-brandMuted mt-1 text-sm">Kelola seluruh bahan, alat, dan perlengkapan kebun dalam satu katalog.</p>
            </div>
            <button type="button" @click="openAdd()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-brandGreen text-white text-xs font-semibold hover:bg-brandGreen/90 transition shadow-sm">
                <i class="fa-solid fa-plus text-[11px]"></i> Tambah Item
            </button>
        </div>

        <!-- RINGKASAN -->
        <div class="rounded-2xl border border-brandBorder bg-white p-4 shadow-sm">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs">
                    <span class="text-brandMuted">Item: <strong class="text-brandText">{{ $stats['total'] }}</strong></span>
                    <span class="text-brandMuted">Kategori: <strong class="text-brandText">{{ $stats['categories'] }}</strong></span>
                    <span class="text-brandMuted">Stok menipis: <strong class="text-brandAlert">{{ $stats['low_stock'] }}</strong></span>
                    <span class="text-brandMuted">Stok habis: <strong class="text-brandText">{{ $stats['out_of_stock'] }}</strong></span>
                    <span class="text-brandMuted">Total nilai: <strong class="text-brandText">{{ $formatRupiah($stats['total_value']) }}</strong></span>
                </div>
                <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-brandMuted"></i>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Cari item..."
                            class="w-full sm:w-52 rounded-lg border-brandBorder bg-brandBg pl-8 pr-3 py-2 text-xs text-brandText placeholder-brandMuted focus:border-brandGreen focus:ring-brandGreen">
                    </div>
                    <select name="category" class="rounded-lg border-brandBorder bg-white px-2.5 py-2 text-xs text-brandText focus:border-brandGreen focus:ring-brandGreen">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $categoryOption)
                        <option value="{{ $categoryOption }}" {{ $category === $categoryOption ? 'selected' : '' }}>{{ $categoryLabels[$categoryOption] ?? ucfirst($categoryOption) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded-lg border-brandBorder bg-white px-2.5 py-2 text-xs text-brandText focus:border-brandGreen focus:ring-brandGreen">
                        <option value="">Semua status</option>
                        <option value="available" {{ $status === 'available' ? 'selected' : '' }}>Tersedia</option>
                        <option value="low" {{ $status === 'low' ? 'selected' : '' }}>Stok Menipis</option>
                        <option value="out" {{ $status === 'out' ? 'selected' : '' }}>Stok Habis</option>
                    </select>
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-brandBorder bg-white px-3 py-2 text-xs font-semibold text-brandText hover:border-brandGreen hover:text-brandGreen transition">
                        <i class="fa-solid fa-sliders text-[10px]"></i> Filter
                    </button>
                    @if($search !== '' || $category !== '' || $status !== '')
                    <a href="{{ route('inventory.index') }}" class="inline-flex items-center justify-center rounded-lg px-2.5 py-2 text-xs font-semibold text-brandMuted hover:text-brandAlert transition">Reset</a>
                    @endif
                </form>
            </div>
        </div>
        <!-- KATALOG -->
        <div>
            <div class="flex items-center justify-between gap-3 mb-3">
                <h2 class="text-sm font-bold text-brandText">Daftar Stok</h2>
                <span class="text-[11px] text-brandMuted">{{ $items->count() }} item ditampilkan</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @forelse($items as $item)
                @php
                    $isOut = $item->isOutOfStock();
                    $isLow = ! $isOut && $item->isLowStock();
                    $statusLabel = $item->stockStatusLabel();
                    $statusClass = $isOut
                        ? 'bg-slate-700 text-white'
                        : ($isLow ? 'bg-red-500 text-white' : 'bg-emerald-500 text-white');
                    $categoryLabel = $categoryLabels[$item->category] ?? ucfirst($item->category);
                @endphp
                <article class="group rounded-2xl border border-brandBorder bg-white overflow-hidden shadow-sm hover:border-brandGreen/40 hover:shadow-md transition flex flex-col">
                    <div class="relative h-40 bg-slate-50 overflow-hidden">
                        @if($item->imageUrl())
                        <img src="{{ $item->imageUrl() }}" alt="Gambar {{ $item->name }}" class="w-full h-full object-contain p-4 transition duration-300 group-hover:scale-105">
                        @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-300">
                            <i class="fa-solid {{ $item->category === 'alat' ? 'fa-toolbox' : ($item->category === 'bibit' ? 'fa-seedling' : 'fa-box-open') }} text-4xl"></i>
                            <span class="text-[10px] font-semibold mt-2">Belum ada gambar</span>
                        </div>
                        @endif
                        <span class="absolute top-3 left-3 px-2 py-1 rounded-md text-[9px] font-bold shadow-sm {{ $statusClass }}">{{ $statusLabel }}</span>
                        <span class="absolute top-3 right-3 px-2 py-1 rounded-md bg-white/90 border border-white/70 text-[9px] font-bold text-brandText shadow-sm">{{ $categoryLabel }}</span>
                    </div>

                    <div class="p-3.5 flex flex-col flex-1">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-brandMuted">{{ $item->code() }}</p>
                        <h3 class="text-sm font-bold text-brandText leading-snug mt-0.5 truncate" title="{{ $item->name }}">{{ $item->name }}</h3>
                        <p class="text-[10px] text-brandMuted mt-1 line-clamp-1">{{ $item->notes ?: 'Tanpa catatan tambahan.' }}</p>

                        <div class="mt-3 rounded-lg border border-brandBorder overflow-hidden text-[11px]">
                            <div class="flex items-center justify-between gap-2 px-2.5 py-2 border-b border-brandBorder bg-brandBg/50">
                                <span class="text-brandMuted">Jumlah</span>
                                <strong class="text-brandText">{{ $formatQty($item->quantity) }} {{ $item->unit }}</strong>
                            </div>
                            <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                                <span class="text-brandMuted">Nilai stok</span>
                                <strong class="text-brandText">{{ $formatRupiah($item->totalValue()) }}</strong>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 mt-3">
                            <button type="button" @click="openEdit({{ Js::from([
                                'id' => $item->id,
                                'name' => $item->name,
                                'category' => $item->category,
                                'unit' => $item->unit,
                                'quantity' => $item->quantity,
                                'minimum_quantity' => $item->minimum_quantity,
                                'unit_price' => $item->unit_price,
                                'notes' => $item->notes ?? '',
                                'image_url' => $item->imageUrl(),
                            ]) }})"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg border border-brandBorder bg-white px-2.5 py-2 text-[10px] font-semibold text-brandText hover:border-brandGreen hover:text-brandGreen transition">
                                <i class="fa-regular fa-eye text-[9px]"></i> Lihat Detail
                            </button>
                            <form method="POST" action="{{ route('inventory.destroy', $item) }}" onsubmit="return confirmSubmit(event, 'Item ini akan dihapus. Tindakan ini tidak dapat dibatalkan.', 'Hapus Item?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-8 h-8 rounded-lg border border-red-200 text-brandAlert hover:bg-red-50 inline-flex items-center justify-center transition" title="Hapus item">
                                    <i class="fa-solid fa-trash text-[9px]"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
                @empty
                <div class="sm:col-span-2 xl:col-span-3 2xl:col-span-4 rounded-2xl border border-dashed border-brandBorder bg-white p-10 text-center">
                    <i class="fa-solid fa-box-open text-3xl text-brandMuted/30 block mb-3"></i>
                    <p class="text-sm font-semibold text-brandText">{{ $search !== '' || $category !== '' || $status !== '' ? 'Item tidak ditemukan.' : 'Belum ada item stok.' }}</p>
                    <p class="text-[11px] text-brandMuted mt-1">Tambahkan item beserta gambar agar katalog inventaris lebih mudah dipantau.</p>
                    <button type="button" @click="openAdd()" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brandGreen px-3.5 py-2 text-xs font-semibold text-white hover:bg-brandGreen/90 transition">
                        <i class="fa-solid fa-plus text-[10px]"></i> Tambah Item
                    </button>
                </div>
                @endforelse
            </div>
        </div>

        <!-- MODAL TAMBAH / UBAH ITEM -->
        <div x-show="itemOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="item-modal-title">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="itemOpen" x-transition.opacity class="fixed inset-0 bg-gray-500/75 transition-opacity" @click="itemOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <form x-show="itemOpen" method="POST" enctype="multipart/form-data"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    :action="editMode ? '{{ url('inventory') }}/' + itemForm.id : '{{ route('inventory.store') }}'"
                    class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                    @csrf
                    <input type="hidden" name="_method" value="PATCH" x-bind:disabled="!editMode">
                    <div class="bg-white p-5">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-full bg-blue-50 border border-blue-100 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-boxes-stacked text-brandBlue text-sm"></i>
                            </div>
                            <div class="w-full">
                                <h3 class="text-base font-semibold text-brandText" id="item-modal-title" x-text="editMode ? 'Ubah Item Stok' : 'Tambah Item Stok'"></h3>
                                <p class="text-xs text-brandMuted mt-1">Lengkapi data item, stok, dan gambar.</p>
                                <div class="mt-4 space-y-3">
                                    <div class="grid grid-cols-[96px_1fr] gap-3 items-start">
                                        <div class="w-24 h-24 rounded-xl bg-slate-50 border border-brandBorder flex items-center justify-center overflow-hidden">
                                            <template x-if="imagePreview">
                                                <img :src="imagePreview" alt="Preview gambar item" class="w-full h-full object-contain p-2">
                                            </template>
                                            <template x-if="!imagePreview">
                                                <div class="text-center text-slate-300">
                                                    <i class="fa-solid fa-image text-2xl"></i>
                                                    <p class="text-[8px] font-semibold mt-1">Preview</p>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="min-w-0">
                                            <label for="item-image" class="block text-xs font-medium text-brandMuted">Gambar Item</label>
                                            <input id="item-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" @change="previewImage($event)"
                                                class="mt-1 block w-full text-[11px] text-brandMuted file:mr-2 file:rounded-md file:border-0 file:bg-brandBg file:px-2.5 file:py-1.5 file:text-[10px] file:font-semibold file:text-brandText hover:file:bg-gray-100">
                                            <p class="text-[9px] text-brandMuted mt-1">JPG, PNG, atau WEBP. Maksimal 2MB.</p>
                                            <label x-show="editMode && itemForm.image_url" class="inline-flex items-center gap-1.5 mt-2 text-[10px] font-medium text-brandMuted cursor-pointer">
                                                <input type="checkbox" name="remove_image" value="1" class="rounded border-gray-300 text-brandAlert focus:ring-brandAlert">
                                                Hapus gambar saat disimpan
                                            </label>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="item-name" class="block text-xs font-medium text-brandMuted">Nama Item</label>
                                        <input id="item-name" type="text" name="name" required x-model="itemForm.name"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Misal: AB Mix Pekatan A">
                                    </div>

                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label for="item-category" class="block text-xs font-medium text-brandMuted">Kategori</label>
                                            <select id="item-category" name="category" required x-model="itemForm.category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                                @foreach($categoryLabels as $categoryKey => $categoryName)
                                                <option value="{{ $categoryKey }}">{{ $categoryName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="item-unit" class="block text-xs font-medium text-brandMuted">Satuan</label>
                                            <select id="item-unit" name="unit" required x-model="itemForm.unit" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                                <option value="ml">ml</option>
                                                <option value="liter">liter</option>
                                                <option value="gram">gram</option>
                                                <option value="kg">kg</option>
                                                <option value="pcs">pcs</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label for="item-quantity" class="block text-xs font-medium text-brandMuted">Jumlah Stok</label>
                                            <input id="item-quantity" type="number" name="quantity" min="0" step="0.01" required x-model="itemForm.quantity"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                        <div>
                                            <label for="item-minimum" class="block text-xs font-medium text-brandMuted">Batas Minimum</label>
                                            <input id="item-minimum" type="number" name="minimum_quantity" min="0" step="0.01" required x-model="itemForm.minimum_quantity"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                        <div>
                                            <label for="item-price" class="block text-xs font-medium text-brandMuted">Harga Satuan</label>
                                            <input id="item-price" type="number" name="unit_price" min="0" step="0.01" x-model="itemForm.unit_price"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="0">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="item-notes" class="block text-xs font-medium text-brandMuted">Catatan (opsional)</label>
                                        <textarea id="item-notes" name="notes" rows="2" x-model="itemForm.notes" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Catatan stok..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 sm:ml-3 sm:w-auto transition" x-text="editMode ? 'Simpan Perubahan' : 'Simpan Item'"></button>
                        <button type="button" @click="itemOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-brmp-layout>

