<x-brmp-layout>
    <x-slot:title>Catatan & Panen - BRMP Hortikultura</x-slot:title>

    <div x-data="{
        openModal: false,
        tab: 'all',
        activityFilter: 'all',
        dateFilter: '',
        logType: 'hidroponik',
        logMatches(el) {
            const type = el.dataset.type;
            const harvest = el.dataset.harvest === '1';
            const date = el.dataset.date;
            const matchesTab = this.tab === 'all' || this.tab === type || (this.tab === 'harvest' && harvest);
            const matchesActivity = this.activityFilter === 'all'
                || (this.activityFilter === 'harvest' && harvest)
                || (this.activityFilter === 'note' && !harvest);
            const matchesDate = this.dateFilter === '' || date === this.dateFilter;
            return matchesTab && matchesActivity && matchesDate;
        }
    }">
        <div class="mb-5 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-3">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Catatan &amp; Panen</h1>
                <p class="text-brandMuted mt-1 text-sm">Log aktivitas perawatan, pengukuran, dan panen tanaman.</p>
            </div>
        </div>

        @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 flex items-center gap-2 text-sm">
            <i class="fa-solid fa-check-circle"></i>
            <p class="font-medium text-sm">{{ session('success') }}</p>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
            <div class="flex items-center gap-3 mb-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <p class="font-medium text-sm">Gagal menyimpan catatan:</p>
            </div>
            <ul class="list-disc list-inside text-sm ml-6">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Tab kategori aktivitas -->
        <div class="flex flex-wrap items-center gap-x-1 gap-y-2 border-b border-brandBorder mb-4">
            <button type="button" @click="tab = 'all'"
                :class="tab === 'all' ? 'text-brandGreen border-brandGreen font-semibold' : 'text-brandMuted border-transparent hover:text-brandText'"
                class="inline-flex items-center gap-1.5 px-3 py-2.5 text-xs border-b-2 -mb-px transition">
                <i class="fa-solid fa-layer-group text-[11px]"></i> Semua
                <span class="px-1.5 py-0.5 rounded-full bg-brandBg text-[10px] font-bold">{{ $logs->count() }}</span>
            </button>
            <button type="button" @click="tab = 'hidroponik'"
                :class="tab === 'hidroponik' ? 'text-brandGreen border-brandGreen font-semibold' : 'text-brandMuted border-transparent hover:text-brandText'"
                class="inline-flex items-center gap-1.5 px-3 py-2.5 text-xs border-b-2 -mb-px transition">
                <i class="fa-solid fa-droplet text-[11px]"></i> Hidroponik
                <span class="px-1.5 py-0.5 rounded-full bg-brandBg text-[10px] font-bold">{{ $logs->where('type', 'hidroponik')->count() }}</span>
            </button>
            <button type="button" @click="tab = 'cocopeat'"
                :class="tab === 'cocopeat' ? 'text-brandGreen border-brandGreen font-semibold' : 'text-brandMuted border-transparent hover:text-brandText'"
                class="inline-flex items-center gap-1.5 px-3 py-2.5 text-xs border-b-2 -mb-px transition">
                <i class="fa-solid fa-seedling text-[11px]"></i> Media Cocopeat
                <span class="px-1.5 py-0.5 rounded-full bg-brandBg text-[10px] font-bold">{{ $logs->where('type', 'cocopeat')->count() }}</span>
            </button>
            <button type="button" @click="tab = 'harvest'"
                :class="tab === 'harvest' ? 'text-brandGreen border-brandGreen font-semibold' : 'text-brandMuted border-transparent hover:text-brandText'"
                class="inline-flex items-center gap-1.5 px-3 py-2.5 text-xs border-b-2 -mb-px transition">
                <i class="fa-solid fa-wheat-awn text-[11px]"></i> Panen
                <span class="px-1.5 py-0.5 rounded-full bg-brandBg text-[10px] font-bold">{{ $harvestCount }}</span>
            </button>
        </div>

        <!-- Toolbar filter -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 mb-4">
            <div class="flex items-center gap-2 flex-1">
                <div class="relative">
                    <i class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-xs text-brandMuted pointer-events-none"></i>
                    <input type="date" x-model="dateFilter" aria-label="Filter tanggal"
                        class="h-10 pl-9 pr-3 bg-white border border-brandBorder rounded-xl text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                </div>
                <select x-model="activityFilter" aria-label="Filter jenis aktivitas"
                    class="h-10 px-3 bg-white border border-brandBorder rounded-xl text-xs font-semibold text-brandText focus:outline-none focus:border-brandGreen">
                    <option value="all">Semua Aktivitas</option>
                    <option value="note">Catatan</option>
                    <option value="harvest">Panen</option>
                </select>
                <button type="button" x-show="dateFilter !== '' || activityFilter !== 'all'" x-cloak
                    @click="dateFilter = ''; activityFilter = 'all'"
                    class="h-10 px-3 rounded-xl border border-brandBorder bg-white text-[11px] font-semibold text-brandMuted hover:text-brandAlert transition">
                    <i class="fa-solid fa-xmark mr-1"></i> Reset
                </button>
            </div>
            <button type="button" @click="openModal = true"
                class="h-10 inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-brandYellow text-brandText text-xs font-bold hover:brightness-95 transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-plus"></i> Buat Aktivitas
            </button>
        </div>

        <!-- Ringkasan ringkas -->
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mr-1">Ringkasan Catatan</p>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-brandBorder text-[11px] text-brandMuted">
                <span class="w-1.5 h-1.5 rounded-full bg-brandBlue"></span> {{ $logs->count() }} total
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-[11px] text-amber-700">
                <i class="fa-solid fa-wheat-awn text-[9px]"></i> Panen tercatat {{ $harvestCount }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-brandBorder text-[11px] text-brandMuted">
                Bulan ini {{ $harvestThisMonth }} panen
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-brandBorder text-[11px] text-brandMuted">
                Panen terakhir {{ $latestHarvest?->harvested_at?->format('d M Y') ?? '-' }}
            </span>
        </div>


        <div class="space-y-3">
            @forelse($logs as $log)
            <div x-data="{ expanded: false }" x-cloak x-show="logMatches($el)"
                data-log-card data-type="{{ $log->type }}" data-harvest="{{ $log->isHarvest() ? '1' : '0' }}" data-date="{{ $log->created_at->format('Y-m-d') }}"
                class="modern-card p-4 sm:p-5">
                <div class="flex flex-col xl:flex-row xl:items-start gap-4">
                    <div class="xl:w-64 shrink-0 min-w-0">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $log->type === 'hidroponik' ? 'bg-green-50 text-brandGreen border-green-100' : 'bg-amber-50 text-amber-600 border-amber-100' }}">
                                <i class="fa-solid {{ $log->type === 'hidroponik' ? 'fa-droplet' : 'fa-seedling' }}"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-brandText leading-snug">{{ $log->title }}</h3>
                                <p class="text-[11px] text-brandMuted mt-0.5">{{ $log->created_at->format('d M Y') }} &bull; {{ $log->created_at->format('H:i') }} WIB</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 mt-3">
                            @if($log->user)
                                @if($log->user->profilePhotoUrl())
                                <img src="{{ $log->user->profilePhotoUrl() }}" alt="Foto profil {{ $log->user->name }}" class="w-6 h-6 rounded-full object-cover border border-white shadow-sm shrink-0">
                                @else
                                <span class="w-6 h-6 rounded-full bg-brandGreen/10 text-brandGreen text-[9px] font-bold flex items-center justify-center border border-green-100 shrink-0">{{ $log->user->profileInitial() }}</span>
                                @endif
                                <span class="text-[11px] font-medium text-brandText truncate">{{ $log->user->name }}</span>
                            @else
                                <i class="fa-solid fa-user text-[9px] text-brandMuted"></i><span class="text-[11px] text-brandMuted">Sistem</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex-1 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-x-4 gap-y-3">
                        <div>
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Jenis Media</p>
                            <p class="text-[11px] font-semibold text-brandText mt-1">{{ $log->type === 'hidroponik' ? 'Hidroponik' : 'Media Cocopeat' }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Status</p>
                            <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $log->isHarvest() ? 'bg-green-50 text-brandGreen border border-green-100' : 'bg-blue-50 text-brandBlue border border-blue-100' }}">
                                <i class="fa-solid {{ $log->isHarvest() ? 'fa-circle-check' : 'fa-pen' }} text-[8px]"></i>
                                {{ $log->isHarvest() ? 'Panen' : 'Catatan' }}
                            </span>
                        </div>
                        <div>
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Tanggal Tanam</p>
                            <p class="text-[11px] font-semibold text-brandText mt-1">{{ $log->planted_at?->format('d M Y') ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Tanggal Panen</p>
                            <p class="text-[11px] font-semibold text-brandText mt-1">{{ $log->harvested_at ? 'Panen '.$log->harvested_at->format('d M Y') : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Durasi</p>
                            <p class="text-[11px] font-semibold text-brandText mt-1">{{ !is_null($log->daysToHarvest()) ? $log->daysToHarvest().' hari' : '-' }}</p>
                        </div>
                    </div>
                </div>


                <div class="mt-4 rounded-xl bg-brandBg border border-brandBorder px-3.5 py-3">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Catatan Aktivitas</p>
                        <button type="button" @click="expanded = !expanded"
                            class="text-[10px] font-semibold text-brandGreen hover:underline">
                            <span x-show="!expanded">Lihat Catatan</span>
                            <span x-show="expanded" x-cloak>Sembunyikan</span>
                        </button>
                    </div>
                    <p class="text-xs leading-relaxed text-brandMuted" :class="expanded ? '' : 'line-clamp-2'">{{ $log->description }}</p>
                </div>

                @if(!is_null($log->tinggi_cm) || !is_null($log->jumlah_daun) || !is_null($log->diameter_tajuk_cm) || !is_null($log->berat_segar_g) || !is_null($log->berat_kering_g))
                <div class="mt-3 flex flex-wrap gap-1.5 text-[11px]">
                    @if(!is_null($log->tinggi_cm))<span class="px-2 py-0.5 rounded-full bg-green-50 text-brandGreen border border-green-100">Tinggi {{ $log->tinggi_cm }} cm</span>@endif
                    @if(!is_null($log->jumlah_daun))<span class="px-2 py-0.5 rounded-full bg-green-50 text-brandGreen border border-green-100">{{ $log->jumlah_daun }} helai daun</span>@endif
                    @if(!is_null($log->diameter_tajuk_cm))<span class="px-2 py-0.5 rounded-full bg-green-50 text-brandGreen border border-green-100">Tajuk {{ $log->diameter_tajuk_cm }} cm</span>@endif
                    @if(!is_null($log->berat_segar_g))<span class="px-2 py-0.5 rounded-full bg-blue-50 text-brandBlue border border-blue-100">Segar {{ $log->berat_segar_g }} g</span>@endif
                    @if(!is_null($log->berat_kering_g))<span class="px-2 py-0.5 rounded-full bg-blue-50 text-brandBlue border border-blue-100">Kering {{ $log->berat_kering_g }} g</span>@endif
                </div>
                @endif

                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="inline-flex items-center gap-1 text-[10px] text-brandMuted">
                        <i class="fa-solid fa-clock-rotate-left text-[9px]"></i>
                        Dicatat {{ $log->created_at->diffForHumans() }}
                    </span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold {{ $log->type === 'hidroponik' ? 'text-brandBlue' : 'text-amber-600' }}">
                        <i class="fa-solid {{ $log->type === 'hidroponik' ? 'fa-droplet' : 'fa-seedling' }} text-[9px]"></i>
                        {{ $log->type === 'hidroponik' ? 'Hidroponik' : 'Media Cocopeat' }}
                    </span>
                </div>
            </div>
            @empty
            <div class="modern-card p-10 text-center">
                <i class="fa-regular fa-note-sticky text-2xl text-brandMuted/40 block mb-2"></i>
                <p class="text-sm text-brandMuted">Belum ada catatan atau panen.</p>
            </div>
            @endforelse
        </div>


        <!-- Modal Tambah Catatan -->
        <div x-show="openModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <!-- Overlay -->
                <div x-show="openModal" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="openModal = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Panel -->
                <form x-show="openModal" 
                    x-transition:enter="ease-out duration-300" 
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                    x-transition:leave="ease-in duration-200" 
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                    method="POST" action="{{ route('plant-log.store') }}" 
                    class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    @csrf
                    <div class="bg-white p-5">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-brandBg border border-gray-200 sm:mx-0">
                                <i class="fa-solid fa-pen text-brandGreen text-sm"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-base leading-6 font-semibold text-brandText" id="modal-title">Tambah Catatan &amp; Panen</h3>
                                <div class="mt-3 space-y-3">
                                    <div>
                                        <label class="block text-xs font-medium text-brandMuted">Jenis Lahan</label>
                                        <select name="type" x-model="logType" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            <option value="hidroponik">Hidroponik</option>
                                            <option value="cocopeat">Media Cocopeat</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-brandMuted">Judul Catatan / Kegiatan</label>
                                        <input type="text" name="title" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Misal: Panen sawi pagoda">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-brandMuted">Detail Catatan</label>
                                        <textarea name="description" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Jelaskan detail aktivitas, kondisi tanaman, atau hasil panen..."></textarea>
                                    </div>
                                    <div class="rounded-xl border border-brandBorder bg-brandBg p-3 space-y-2.5">
                                        <p class="text-xs font-semibold text-brandText">
                                            <i class="fa-solid fa-calendar-days mr-1 text-brandGreen"></i> Pendataan Panen
                                        </p>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-xs font-medium text-brandMuted">Tanggal tanam (opsional)</label>
                                                <input type="date" name="planted_at" value="{{ old('planted_at') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-brandMuted">Tanggal panen (opsional)</label>
                                                <input type="date" name="harvested_at" value="{{ old('harvested_at') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                        </div>
                                        <p class="text-[11px] text-brandMuted">Isi tanggal panen saat kegiatan ini merupakan panen. Data akan tercatat di ringkasan dan riwayat panen.</p>
                                    </div>
                                    <div x-show="logType === 'hidroponik'" x-cloak class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-3">
                                        <p class="text-xs font-semibold text-brandMuted">Morfologi Sawi Pagoda (opsional, isi mingguan / saat panen)</p>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700">Tinggi (cm)</label>
                                                <input type="number" step="0.1" min="0" max="500" name="tinggi_cm" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700">Daun terbuka penuh (helai)</label>
                                                <input type="number" step="1" min="0" max="200" name="jumlah_daun" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700">Diameter tajuk (cm)</label>
                                                <input type="number" step="0.1" min="0" max="300" name="diameter_tajuk_cm" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div></div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700">Berat segar (g) - panen</label>
                                                <input type="number" step="0.01" min="0" max="10000" name="berat_segar_g" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700">Berat kering (g) - panen</label>
                                                <input type="number" step="0.01" min="0" max="10000" name="berat_kering_g" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brandGreen sm:ml-3 sm:w-auto transition">
                            Simpan Catatan
                        </button>
                        <button type="button" @click="openModal = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brandGreen sm:mt-0 sm:ml-3 sm:w-auto transition">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-brmp-layout>