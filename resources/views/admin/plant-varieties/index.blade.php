<x-brmp-layout>
    <x-slot:title>Varietas Tanaman - BRMP Hortikultura</x-slot:title>

    <div x-data="{
        createOpen: {{ old('form') === 'create' ? 'true' : 'false' }},
        editOpen: false,
        toastOpen: false,
        toastMessage: '',
        editVariety: { id: null, name: '', latin_name: '', description: '', image_url: null, setpoint_ppm: 1200, hysteresis_ppm: 50, dose_duration_seconds: 3, threshold_humidity: 40, threshold_temperature: 32 },
        init() {
            const el = document.getElementById('initial-edit-variety');
            if (el) {
                try {
                    const data = JSON.parse(el.textContent || '{}');
                    if (data && data.id) {
                        this.editVariety = data;
                        this.editOpen = true;
                    }
                } catch (e) {
                    /* abaikan data tidak valid */
                }
            }

            const flash = document.getElementById('flash-success');
            if (flash) {
                try {
                    const message = JSON.parse(flash.textContent || 'null');
                    if (message) {
                        this.toastMessage = message;
                        this.toastOpen = true;
                        setTimeout(() => this.toastOpen = false, 3800);
                    }
                } catch (e) {
                    /* abaikan data tidak valid */
                }
            }
        },
        openEdit(variety) {
            this.editVariety = variety;
            this.editOpen = true;
        }
    }">
        <div class="mb-5 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-3">
            <div>
                <a href="{{ route('admin.index') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brandMuted hover:text-brandGreen transition mb-2">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i> Kelola Web
                </a>
                <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Varietas Tanaman</h1>
                <p class="text-brandMuted mt-1 text-sm">Satu varietas dan satu gambar dipakai untuk preset Hidroponik sekaligus Media Cocopeat.</p>
            </div>
            <button type="button" @click="createOpen = true"
                class="bg-brandGreen text-white px-3.5 py-2 rounded-lg text-sm font-semibold hover:bg-brandGreen/90 transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-plus mr-1.5"></i> Tambah Varietas
            </button>
        </div>

        <!-- Toast animasi ringan -->
        <div x-show="toastOpen" x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            class="fixed top-4 right-4 z-[60] w-[calc(100vw-2rem)] max-w-sm">
            <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-white p-3.5 shadow-xl shadow-green-900/10">
                <div class="w-9 h-9 rounded-xl bg-green-50 text-brandGreen border border-green-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-check text-sm"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] uppercase font-bold tracking-wider text-brandGreen">Berhasil</p>
                    <p class="text-xs font-medium text-brandText mt-0.5 leading-relaxed" x-text="toastMessage"></p>
                </div>
                <button type="button" @click="toastOpen = false" class="text-brandMuted hover:text-brandText p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        </div>

        @if($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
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

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
            <div class="modern-card p-4">
                <div class="p-1.5 bg-green-50 rounded-lg text-brandGreen border border-green-100 w-fit">
                    <i class="fa-solid fa-seedling text-base"></i>
                </div>
                <div class="mt-3">
                    <p class="text-xs font-medium text-brandMuted">Total Varietas</p>
                    <h3 class="text-2xl font-bold text-brandText mt-0.5">{{ $varieties->count() }}</h3>
                </div>
            </div>
            <div class="modern-card p-4">
                <div class="p-1.5 bg-blue-50 rounded-lg text-brandBlue border border-blue-100 w-fit">
                    <i class="fa-solid fa-droplet text-base"></i>
                </div>
                <div class="mt-3">
                    <p class="text-xs font-medium text-brandMuted">Aktif Hidroponik</p>
                    <h3 class="text-base font-bold text-brandText mt-1">{{ $currentHydroVariety?->name ?? '-' }}</h3>
                </div>
            </div>
            <div class="modern-card p-4">
                <div class="p-1.5 bg-amber-50 rounded-lg text-amber-600 border border-amber-100 w-fit">
                    <i class="fa-solid fa-wheat-awn text-base"></i>
                </div>
                <div class="mt-3">
                    <p class="text-xs font-medium text-brandMuted">Aktif Media Cocopeat</p>
                    <h3 class="text-base font-bold text-brandText mt-1">{{ $currentCocopeatVariety?->name ?? '-' }}</h3>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @forelse($varieties as $variety)
            <div class="modern-card p-5 flex flex-col">
                <div class="flex items-start gap-3 min-w-0">
                    <div class="w-12 h-12 rounded-xl bg-green-50 text-brandGreen border border-green-100 flex items-center justify-center shrink-0 overflow-hidden">
                        @if($variety->imageUrl())
                        <img src="{{ $variety->imageUrl() }}" alt="Gambar {{ $variety->name }}" class="w-full h-full object-cover">
                        @else
                        <i class="fa-solid fa-leaf"></i>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2 class="font-semibold text-sm text-brandText">{{ $variety->name }}</h2>
                            @if($activeSlugs->contains($variety->slug))
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-blue-50 text-brandBlue border border-blue-100 text-[10px] font-semibold" title="Varietas ini sedang dipilih pada pengaturan alat.">
                                <i class="fa-solid fa-circle-check text-[9px]"></i> Aktif
                            </span>
                            @endif
                        </div>
                        @if($variety->latin_name)
                        <p class="text-[11px] italic text-brandMuted mt-0.5">{{ $variety->latin_name }}</p>
                        @endif
                    </div>
                </div>

                @if($variety->description)
                <p class="text-xs leading-relaxed text-brandMuted mt-3">{{ $variety->description }}</p>
                @endif

                <div class="mt-4 space-y-3">
                    <div>
                        <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-droplet mr-1 text-brandBlue"></i> Preset Hidroponik</p>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-lg bg-brandBg border border-brandBorder px-2.5 py-2">
                                <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Setpoint</p>
                                <p class="text-xs font-semibold text-brandText mt-0.5">{{ $variety->setpoint_ppm }} PPM</p>
                            </div>
                            <div class="rounded-lg bg-brandBg border border-brandBorder px-2.5 py-2">
                                <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Histeresis</p>
                                <p class="text-xs font-semibold text-brandText mt-0.5">&plusmn;{{ $variety->hysteresis_ppm }} PPM</p>
                            </div>
                            <div class="rounded-lg bg-brandBg border border-brandBorder px-2.5 py-2">
                                <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Dosis</p>
                                <p class="text-xs font-semibold text-brandText mt-0.5">{{ $variety->dose_duration_seconds }} dtk</p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-wheat-awn mr-1 text-amber-600"></i> Preset Media Cocopeat</p>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="rounded-lg bg-brandBg border border-brandBorder px-2.5 py-2">
                                <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Kelembapan Min.</p>
                                <p class="text-xs font-semibold text-brandText mt-0.5">{{ $variety->threshold_humidity ?? '-' }}%</p>
                            </div>
                            <div class="rounded-lg bg-brandBg border border-brandBorder px-2.5 py-2">
                                <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Suhu Maks.</p>
                                <p class="text-xs font-semibold text-brandText mt-0.5">{{ $variety->threshold_temperature ?? '-' }} &deg;C</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-auto pt-4 flex items-center justify-end gap-2">
                    <button type="button"
                        @click="openEdit({{ Js::from([
                            'id' => $variety->id,
                            'name' => $variety->name,
                            'latin_name' => $variety->latin_name ?? '',
                            'description' => $variety->description ?? '',
                            'image_url' => $variety->imageUrl(),
                            'setpoint_ppm' => $variety->setpoint_ppm,
                            'hysteresis_ppm' => $variety->hysteresis_ppm,
                            'dose_duration_seconds' => $variety->dose_duration_seconds,
                            'threshold_humidity' => $variety->threshold_humidity,
                            'threshold_temperature' => $variety->threshold_temperature,
                        ]) }})"
                        class="px-2.5 py-1.5 text-[11px] font-semibold rounded-lg border border-brandBorder text-brandText hover:border-brandGreen hover:text-brandGreen transition">
                        <i class="fa-solid fa-pen mr-1"></i> Ubah
                    </button>

                    <form method="POST" action="{{ route('admin.plant-varieties.destroy', $variety) }}" class="inline"
                        onsubmit="return confirmSubmit(event, 'Varietas ini akan dihapus. Jika sedang aktif, pengaturan alat dialihkan ke varietas lain.', 'Hapus Varietas?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold rounded-lg border border-red-200 text-brandAlert hover:bg-red-50 transition">
                            <i class="fa-solid fa-trash mr-1"></i> Hapus
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="lg:col-span-2 modern-card p-8 text-center text-sm text-brandMuted">
                <i class="fa-solid fa-seedling text-2xl block mb-2"></i>
                Belum ada varietas. Tambahkan varietas pertama untuk digunakan di Kontrol Irigasi.
            </div>
            @endforelse
        </div>

        <!-- Modal Tambah Varietas -->
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="create-variety-title">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="createOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="createOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <form x-show="createOpen" method="POST" action="{{ route('admin.plant-varieties.store') }}" enctype="multipart/form-data"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                    @csrf
                    <input type="hidden" name="form" value="create">
                    <div class="bg-white p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-green-50 border border-green-100">
                                <i class="fa-solid fa-seedling text-brandGreen text-sm"></i>
                            </div>
                            <div class="w-full">
                                <h3 class="text-base font-semibold text-brandText" id="create-variety-title">Tambah Varietas Tanaman</h3>
                                <p class="text-xs text-brandMuted mt-1">Varietas dan gambar dipakai di pop up Hidroponik dan Cocopeat.</p>
                                <div class="mt-4 space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label for="create-variety-name" class="block text-xs font-medium text-brandMuted">Nama Varietas</label>
                                            <input id="create-variety-name" type="text" name="name" required value="{{ old('form') === 'create' ? old('name') : '' }}"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Misal: Selada Keriting">
                                        </div>
                                        <div>
                                            <label for="create-variety-latin" class="block text-xs font-medium text-brandMuted">Nama Latin (opsional)</label>
                                            <input id="create-variety-latin" type="text" name="latin_name" value="{{ old('form') === 'create' ? old('latin_name') : '' }}"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Lactuca sativa">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="create-variety-description" class="block text-xs font-medium text-brandMuted">Deskripsi (opsional)</label>
                                        <textarea id="create-variety-description" name="description" rows="2"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Keterangan singkat varietas...">{{ old('form') === 'create' ? old('description') : '' }}</textarea>
                                    </div>
                                    <div>
                                        <label for="create-variety-image" class="block text-xs font-medium text-brandMuted">Gambar Varietas (opsional)</label>
                                        <input id="create-variety-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                                            class="mt-1 block w-full text-xs text-brandMuted file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brandGreen hover:file:bg-green-100">
                                        <p class="text-[11px] text-brandMuted mt-1">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-droplet mr-1 text-brandBlue"></i> Preset Hidroponik</p>
                                        <div class="grid grid-cols-3 gap-2.5">
                                            <div>
                                                <label for="create-variety-setpoint" class="block text-xs font-medium text-brandMuted">Setpoint (PPM)</label>
                                                <input id="create-variety-setpoint" type="number" name="setpoint_ppm" min="100" max="3000" required value="{{ old('form') === 'create' ? old('setpoint_ppm', 1200) : 1200 }}"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="create-variety-hysteresis" class="block text-xs font-medium text-brandMuted">Histeresis (&plusmn;)</label>
                                                <input id="create-variety-hysteresis" type="number" name="hysteresis_ppm" min="10" max="500" required value="{{ old('form') === 'create' ? old('hysteresis_ppm', 50) : 50 }}"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="create-variety-dose" class="block text-xs font-medium text-brandMuted">Dosis (detik)</label>
                                                <input id="create-variety-dose" type="number" name="dose_duration_seconds" min="1" max="10" required value="{{ old('form') === 'create' ? old('dose_duration_seconds', 3) : 3 }}"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-wheat-awn mr-1 text-amber-600"></i> Preset Media Cocopeat</p>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label for="create-variety-humidity" class="block text-xs font-medium text-brandMuted">Kelembapan minimum (%)</label>
                                                <input id="create-variety-humidity" type="number" name="threshold_humidity" min="0" max="100" required value="{{ old('form') === 'create' ? old('threshold_humidity', 40) : 40 }}"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="create-variety-temperature" class="block text-xs font-medium text-brandMuted">Suhu maksimum (&deg;C)</label>
                                                <input id="create-variety-temperature" type="number" name="threshold_temperature" min="0" max="100" required value="{{ old('form') === 'create' ? old('threshold_temperature', 32) : 32 }}"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 sm:ml-3 sm:w-auto transition">
                            Simpan Varietas
                        </button>
                        <button type="button" @click="createOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Ubah Varietas -->
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edit-variety-title">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="editOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <form x-show="editOpen" method="POST" :action="'{{ url('admin/plant-varieties') }}/' + editVariety.id" enctype="multipart/form-data"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form" value="edit">
                    <input type="hidden" name="variety_id" x-bind:value="editVariety.id">
                    <div class="bg-white p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-blue-50 border border-blue-100">
                                <i class="fa-solid fa-pen-to-square text-brandBlue text-sm"></i>
                            </div>
                            <div class="w-full">
                                <h3 class="text-base font-semibold text-brandText" id="edit-variety-title">Ubah Varietas Tanaman</h3>
                                <p class="text-xs text-brandMuted mt-1">Perubahan langsung dipakai di pop up Hidroponik dan Cocopeat.</p>
                                <div class="mt-4 space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label for="edit-variety-name" class="block text-xs font-medium text-brandMuted">Nama Varietas</label>
                                            <input id="edit-variety-name" type="text" name="name" required x-model="editVariety.name"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                        <div>
                                            <label for="edit-variety-latin" class="block text-xs font-medium text-brandMuted">Nama Latin (opsional)</label>
                                            <input id="edit-variety-latin" type="text" name="latin_name" x-model="editVariety.latin_name"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="edit-variety-description" class="block text-xs font-medium text-brandMuted">Deskripsi (opsional)</label>
                                        <textarea id="edit-variety-description" name="description" rows="2" x-model="editVariety.description"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm"></textarea>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <div x-show="editVariety.image_url" class="w-14 h-14 rounded-lg overflow-hidden border border-brandBorder shrink-0">
                                            <img :src="editVariety.image_url" alt="Gambar varietas" class="w-full h-full object-cover">
                                        </div>
                                        <div class="flex-1">
                                            <label for="edit-variety-image" class="block text-xs font-medium text-brandMuted">Ganti Gambar (opsional)</label>
                                            <input id="edit-variety-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                                                class="mt-1 block w-full text-xs text-brandMuted file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brandGreen hover:file:bg-green-100">
                                            <p class="text-[11px] text-brandMuted mt-1">Biarkan kosong jika tidak mengganti gambar. Maksimal 2 MB.</p>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-droplet mr-1 text-brandBlue"></i> Preset Hidroponik</p>
                                        <div class="grid grid-cols-3 gap-2.5">
                                            <div>
                                                <label for="edit-variety-setpoint" class="block text-xs font-medium text-brandMuted">Setpoint (PPM)</label>
                                                <input id="edit-variety-setpoint" type="number" name="setpoint_ppm" min="100" max="3000" required x-model="editVariety.setpoint_ppm"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="edit-variety-hysteresis" class="block text-xs font-medium text-brandMuted">Histeresis (&plusmn;)</label>
                                                <input id="edit-variety-hysteresis" type="number" name="hysteresis_ppm" min="10" max="500" required x-model="editVariety.hysteresis_ppm"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="edit-variety-dose" class="block text-xs font-medium text-brandMuted">Dosis (detik)</label>
                                                <input id="edit-variety-dose" type="number" name="dose_duration_seconds" min="1" max="10" required x-model="editVariety.dose_duration_seconds"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-wheat-awn mr-1 text-amber-600"></i> Preset Media Cocopeat</p>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label for="edit-variety-humidity" class="block text-xs font-medium text-brandMuted">Kelembapan minimum (%)</label>
                                                <input id="edit-variety-humidity" type="number" name="threshold_humidity" min="0" max="100" required x-model="editVariety.threshold_humidity"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="edit-variety-temperature" class="block text-xs font-medium text-brandMuted">Suhu maksimum (&deg;C)</label>
                                                <input id="edit-variety-temperature" type="number" name="threshold_temperature" min="0" max="100" required x-model="editVariety.threshold_temperature"
                                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 sm:ml-3 sm:w-auto transition">
                            Simpan Perubahan
                        </button>
                        <button type="button" @click="editOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script type="application/json" id="flash-success">@json(session('success'))</script>
        <script type="application/json" id="initial-edit-variety">@json($initialEditVariety)</script>
    </div>
</x-brmp-layout>
