<x-brmp-layout>
    <x-slot:title>Pusat Kontrol - HortiSync</x-slot:title>

    @php
        $autoPlants = \App\Models\PlantVariety::options();
        $selectedPlantKey = array_key_exists($setting->plant_type, $autoPlants)
            ? $setting->plant_type
            : array_key_first($autoPlants);
        $selectedPlant = $selectedPlantKey ? $autoPlants[$selectedPlantKey] : null;

        $cocoPlants = $autoPlants;
        $selectedCocoPlantKey = array_key_exists($cocopeat->plant_variety, $cocoPlants)
            ? $cocopeat->plant_variety
            : array_key_first($cocoPlants);
        $selectedCocoPlant = $selectedCocoPlantKey ? $cocoPlants[$selectedCocoPlantKey] : null;
    @endphp

    <div class="mb-5">
        <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Pusat Kontrol</h1>
        <p class="text-brandMuted mt-1 text-sm">Kelola dosing nutrisi hidroponik dan penyiraman Media Cocopeat.</p>
    </div>

    {{-- Penanda: ini halaman kontrol rinci (lama), bukan wizard utama. --}}
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5">
        <p class="text-[11px] leading-relaxed text-amber-800">
            Ini halaman <strong>kontrol rinci (versi lama)</strong> — dipakai untuk catat panen dan kontrol teknis penuh.
            Untuk alur bertahap, buka
            <a href="{{ route('control') }}" class="font-semibold underline">Pusat Kontrol (wizard 4 langkah)</a>.
        </p>
    </div>

    <!-- Notifikasi feedback ditampilkan via pop up ringan (SweetAlert2) -->

    <div x-data="{ tab: 'hidroponik', step: 1, hydroTab: 'auto', cocoTab: 'auto', autoOpen: false, savingAuto: false, started: {{ $setting->started_at ? 'true' : 'false' }}, running: {{ $setting->is_running ? 'true' : 'false' }}, cocoOpen: false, savingCoco: false, cocoStarted: {{ $cocopeat->started_at ? 'true' : 'false' }}, cocoRunning: {{ $cocopeat->is_running ? 'true' : 'false' }} }"
        @hydro-state.window="running = $event.detail.running"
        @hydro-started.window="started = $event.detail.started"
        @coco-state.window="cocoRunning = $event.detail.running"
        @coco-started.window="cocoStarted = $event.detail.started"
        @flow-step.window="step = $event.detail.step">
        <!-- Pemilih Tab -->
        <div class="flex p-1 bg-gray-200/50 rounded-xl border border-gray-200 max-w-fit mb-4">
            <button @click="tab = 'hidroponik'; step = 1"
                :class="tab === 'hidroponik' ? 'bg-white shadow-sm text-brandGreen font-semibold' : 'text-brandMuted hover:text-brandText'"
                class="px-4 py-1.5 rounded-lg text-xs transition-all duration-200">
                Hidroponik
            </button>
            <button @click="tab = 'cocopeat'; step = 1"
                :class="tab === 'cocopeat' ? 'bg-white shadow-sm text-brandGreen font-semibold' : 'text-brandMuted hover:text-brandText'"
                class="px-4 py-1.5 rounded-lg text-xs transition-all duration-200">
                Irigasi Tetes Cocopeat
            </button>
        </div>

        <!-- Alur kerja bertahap: stepper + banner "Sekarang" -->
        <input type="hidden" id="active-tab" :value="tab">
        <input type="hidden" id="active-step" :value="step">
        <div class="modern-card p-3 sm:p-4 mb-4">
            <div class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto pb-1" id="flow-steps"></div>
            <div class="mt-3 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <div class="flex items-start gap-2 flex-1 min-w-0">
                    <span class="mt-1 w-1.5 h-1.5 rounded-full bg-brandGreen shrink-0"></span>
                    <p id="flow-banner-text" class="text-[11px] sm:text-xs text-brandText font-medium leading-snug">
                        Memuat alur kerja...
                    </p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="flowPrev()"
                        class="interactive-btn px-2.5 py-1.5 border border-brandBorder text-brandMuted text-[11px] font-semibold rounded-lg">
                        Kembali
                    </button>
                    <button type="button" id="flow-banner-btn" onclick="flowGoActive()"
                        class="interactive-btn px-3 py-1.5 bg-brandGreen text-white text-[11px] font-semibold rounded-lg">
                        Lanjut
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB: HIDROPONIK (Dosing Pump) -->
        <div x-show="tab === 'hidroponik'" class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-5 items-start">

            <!-- Mode Operasi -->
            <div id="step-hydro-alat" x-show="step === 1" class="modern-card p-5 sm:p-6 xl:col-span-12 flex flex-col">
                <div class="mb-4">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-sm text-brandText">Mode Operasi</h3>
                        <p class="text-[11px] text-brandMuted mt-0.5">Status utama dan kendali dosing nutrisi hidroponik.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder sm:col-span-2">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Status Aktif</p>
                        <p id="hydro-mode-text" class="text-xs font-bold text-brandGreen mt-0.5">-</p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Status Alat</p>
                        <p class="flex items-center gap-1.5 text-xs font-bold mt-0.5">
                            <span id="hydro-run-dot" class="w-2 h-2 rounded-full {{ $setting->is_running ? 'bg-green-500 animate-pulse' : 'bg-gray-400' }}"></span>
                            <span id="hydro-run-text" class="{{ $setting->is_running ? 'text-brandGreen' : 'text-brandMuted' }}">{{ $setting->is_running ? 'Alat Sedang Jalan' : ($setting->started_at ? 'Alat Berhenti (sesi tersimpan)' : 'Alat Belum Dinyalakan') }}</span>
                        </p>
                        <p id="hydro-online-text" class="text-[10px] font-semibold mt-1 {{ $hydroOnline ? 'text-brandGreen' : 'text-brandMuted' }}">
                            Perangkat: {{ $hydroOnline ? 'online (data masuk)' : 'offline' }}
                        </p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Tanaman Aktif</p>
                        <p id="hydro-plant-text" class="text-xs font-bold text-brandGreen mt-0.5">{{ $setting->plantLabel() }}</p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder sm:col-span-2">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Jadwal Dosing AB Mix</p>
                        <p id="hydro-schedule-summary" class="text-xs font-semibold text-brandText mt-0.5">{{ $setting->scheduleSummary() }}</p>
                    </div>
                </div>
                <div class="mt-4 flex items-start gap-2 rounded-xl border border-brandBorder bg-gray-50 px-3.5 py-3 text-[11px] leading-relaxed text-brandMuted">
                    <div>
                        <p>Mode otomatis mengunci dosing manual, parameter tetap dapat diubah.</p>
                        <p class="mt-1.5"><strong class="text-brandText">Hentikan Alat</strong> hanya berhenti sementara tanpa panen. <strong class="text-brandText">Catat Panen</strong> mereset sesi tanam. Setelah panen, aktifkan sesi kontrol dan pilih tanaman kembali.</p>
                    </div>
                </div>
                <div class="mt-auto pt-4 space-y-2.5">
                    <button id="hydro-btn-start" type="button" x-show="!running" x-cloak
                        @click="started ? startHydroDevice() : autoOpen = true"
                        class="w-full flex items-center justify-center gap-1.5 min-h-10 px-3 py-2 text-xs font-semibold rounded-lg bg-brandGreen text-white hover:bg-brandGreen/90 transition">
                        <span x-text="started ? 'Lanjutkan Sesi Kontrol' : 'Aktifkan Sesi Kontrol'"></span>
                    </button>
                    <p x-show="!running" x-cloak class="text-[10px] text-brandMuted text-center">Aktifkan sesi kontrol untuk membuka mode Otomatis/Manual.</p>
                    <div x-show="running" x-cloak class="flex gap-2">
                        <button id="hydro-btn-auto" type="button" @click="resumeAutoMode()">Otomatis</button>
                        <button id="hydro-btn-manual" type="button" onclick="setHydroMode('manual')">Manual</button>
                    </div>
                    <button id="hydro-btn-harvest" type="button" x-show="started" x-cloak onclick="harvestHydro()"
                        class="w-full flex items-center justify-center gap-1.5 min-h-9 px-3 py-1.5 text-xs font-semibold rounded-lg border border-amber-200 text-amber-700 bg-amber-50 hover:bg-amber-100 transition">
                        <span x-text="running ? 'Panen & Hentikan' : 'Catat Panen'"></span>
                    </button>
                    <button id="hydro-btn-stop" type="button" x-show="running" x-cloak onclick="stopHydroDevice()"
                        class="w-full flex items-center justify-center gap-1.5 min-h-9 px-3 py-1.5 text-xs font-semibold rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition">
                        Hentikan Alat
                    </button>
                </div>
            </div>

            <!-- LANGKAH 2: Tanaman -->
            <div id="step-hydro-tanaman" x-show="step === 2" x-cloak class="modern-card p-5 sm:p-6 xl:col-span-12">
                <div class="mb-4">
                    <h3 class="font-semibold text-sm text-brandText">Pilih Tanaman</h3>
                    <p class="text-[11px] text-brandMuted mt-0.5">Varietas menentukan preset ppm, pH, dan durasi dosing.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label for="hydro-plant-select" class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Varietas</label>
                        <select id="hydro-plant-select"
                            class="mt-1 w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs text-brandText focus:outline-none focus:border-brandGreen">
                            @foreach ($autoPlants as $slug => $plant)
                                <option value="{{ $slug }}" @selected($slug === $setting->plant_type)>{{ $plant['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="button" onclick="saveHydroPlant()"
                            class="w-full px-3 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl">Simpan Tanaman</button>
                    </div>
                </div>
                <p class="text-[11px] text-brandMuted mt-3">Tanaman aktif:
                    <span id="hydro-plant-active" class="font-semibold text-brandText">{{ $setting->plantLabel() }}</span>
                </p>
            </div>

            <!-- Kolom kanan: aksi manual dan parameter -->
            <div x-show="step === 3 || step === 4" x-cloak class="flex flex-col gap-4 xl:col-span-12">

                <!-- Konfirmasi Pengadukan Manual (nutrisi diaduk oleh petugas) -->
                <div id="card-hydro-mixing" x-show="step === 4" x-cloak class="modern-card p-5 sm:p-6 transition-all duration-300">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-sm text-brandText">Pengadukan Tandon</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Nutrisi AB mix diaduk manual setelah dosing.</p>
                        </div>
                        <span id="hydro-mixing-badge" class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-brandMuted">Siap</span>
                    </div>
                    <p id="hydro-mixing-text" class="text-[11px] text-brandMuted mt-3 leading-relaxed">Belum ada nutrisi baru di tandon.</p>
                    <button id="hydro-mixing-btn" type="button" onclick="markHydroMixed()"
                        class="interactive-btn w-full mt-3 px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl">
                        Pengadukan Selesai
                    </button>
                </div>

                <!-- Dosing Manual -->
                <div id="card-hydro-dose" x-show="step === 4" x-cloak
                    class="modern-card p-5 sm:p-7 flex flex-col opacity-50 transition-all duration-300">
                    <div class="mb-4">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-base text-brandText">Dosing Manual</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Jalankan pompa A, B, atau A+B saat mode manual.</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="hydro-pump" value="A" checked disabled class="sr-only peer">
                                <div class="py-3 text-center text-sm font-semibold rounded-xl border border-brandBorder bg-white text-brandMuted peer-checked:bg-brandGreen peer-checked:text-white peer-checked:border-brandGreen">Pump A</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="hydro-pump" value="B" disabled class="sr-only peer">
                                <div class="py-3 text-center text-sm font-semibold rounded-xl border border-brandBorder bg-white text-brandMuted peer-checked:bg-brandGreen peer-checked:text-white peer-checked:border-brandGreen">Pump B</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="hydro-pump" value="AB" disabled class="sr-only peer">
                                <div class="py-3 text-center text-sm font-semibold rounded-xl border border-brandBorder bg-white text-brandMuted peer-checked:bg-brandGreen peer-checked:text-white peer-checked:border-brandGreen">A + B</div>
                            </label>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brandMuted mb-1.5">Durasi pompa aktif (1-10 detik):</label>
                            <div class="flex gap-2">
                                <input type="number" id="hydro-dose-duration" value="3" min="1" max="10" disabled
                                    class="w-full px-3 py-2.5 bg-brandBg border border-brandBorder rounded-xl text-sm text-brandText focus:outline-none focus:border-brandGreen font-medium disabled:cursor-not-allowed">
                                <button onclick="triggerDose()" disabled
                                    class="interactive-btn px-5 py-2.5 bg-brandGreen text-white text-sm font-semibold rounded-xl whitespace-nowrap disabled:cursor-not-allowed">
                                    Jalankan
                                </button>
                            </div>
                        </div>
                    </div>
                    <p class="text-[11px] text-brandMuted mt-4">Aktif saat alat menyala pada mode Manual.</p>
                </div>

                <!-- Parameter Closed-Loop -->
                <div id="card-hydro-params" x-show="step === 3" x-cloak class="modern-card p-5 sm:p-6 transition-all duration-300">
                    <div class="mb-4">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-sm text-brandText">Setting Parameter</h3>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-brandMuted mb-1">Setpoint nutrisi (PPM):</label>
                            <input type="number" id="hydro-setpoint-input" value="{{ $setting->setpoint_ppm }}" min="100" max="3000" class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs text-brandText focus:outline-none focus:border-brandGreen font-medium disabled:cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brandMuted mb-1">Histeresis +/- (PPM):</label>
                            <input type="number" id="hydro-hysteresis-input" value="{{ $setting->hysteresis_ppm }}" min="10" max="500" class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs text-brandText focus:outline-none focus:border-brandGreen font-medium disabled:cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brandMuted mb-1">Durasi dosis otomatis (detik):</label>
                            <div class="flex gap-2">
                                <input type="number" id="hydro-dose-auto-input" value="{{ $setting->dose_duration_seconds }}" min="1" max="10" class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs text-brandText focus:outline-none focus:border-brandGreen font-medium disabled:cursor-not-allowed">
                                <button type="button" onclick="saveHydroParams()" class="interactive-btn px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">Simpan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal Dosing AB Mix (dapat diubah kapan saja) -->
            @php($hydroSchInterval = $setting->scheduleIntervalForForm())
            <div id="card-hydro-schedule" x-show="step === 4" x-cloak class="modern-card p-5 sm:p-6 xl:col-span-12">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-brandGreen border border-emerald-100 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-sm text-brandText mb-1">Jadwal Dosing AB Mix</h3>
                            <p class="text-xs text-brandMuted">Ringkasan: <span id="hydro-schedule-text" class="font-semibold text-brandText">{{ $setting->scheduleSummary() }}</span></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" id="hydrosch-schedule-enabled" class="sr-only peer"
                            {{ $setting->schedule_enabled ? 'checked' : '' }} onchange="toggleSchedule('hydrosch')">
                        <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brandGreen"></div>
                    </label>
                </div>
                <div id="hydrosch-schedule-fields" class="space-y-3 {{ $setting->schedule_enabled ? '' : 'opacity-50 pointer-events-none' }}">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label for="hydrosch-schedule-type" class="block text-[10px] font-semibold text-brandMuted mb-1">Jenis jadwal</label>
                            <select id="hydrosch-schedule-type" onchange="toggleScheduleType('hydrosch')"
                                class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                <option value="interval" {{ $setting->schedule_type === 'interval' ? 'selected' : '' }}>Interval</option>
                                <option value="times" {{ $setting->schedule_type === 'times' ? 'selected' : '' }}>Jam tertentu</option>
                            </select>
                        </div>
                        <div id="hydrosch-interval-wrap" class="sm:col-span-2 flex flex-wrap gap-2 items-end {{ $setting->schedule_type === 'interval' ? '' : 'hidden' }}">
                            <div class="flex-1">
                                <label for="hydrosch-schedule-interval" class="block text-[10px] font-semibold text-brandMuted mb-1">Setiap</label>
                                <input id="hydrosch-schedule-interval" type="number" min="1" max="1440" value="{{ $hydroSchInterval['value'] }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                            <select id="hydrosch-schedule-unit"
                                class="px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                <option value="minutes" {{ $hydroSchInterval['unit'] === 'minutes' ? 'selected' : '' }}>menit sekali</option>
                                <option value="hours" {{ $hydroSchInterval['unit'] === 'hours' ? 'selected' : '' }}>jam sekali</option>
                            </select>
                        <div class="w-full grid grid-cols-2 gap-2">
    <div>
        <label for="hydrosch-schedule-start" class="block text-[10px] font-semibold text-brandMuted mb-1">Dari jam</label>
        <input id="hydrosch-schedule-start" type="time" value="{{ $setting->schedule_start_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
    <div>
        <label for="hydrosch-schedule-end" class="block text-[10px] font-semibold text-brandMuted mb-1">Sampai jam</label>
        <input id="hydrosch-schedule-end" type="time" value="{{ $setting->schedule_end_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
</div></div>
                    </div>

                    <div id="hydrosch-times-wrap" class="{{ $setting->schedule_type === 'times' ? '' : 'hidden' }}">
                        <p class="text-[10px] font-semibold text-brandMuted mb-1">Jam dosing</p>
                        <div id="hydrosch-times-list" class="space-y-2">
                            @foreach(($setting->schedule_times ?? []) as $time)
                            <div class="flex gap-2">
                                <input type="time" value="{{ $time }}"
                                    class="flex-1 px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                <button type="button" onclick="removeScheduleTime(this)"
                                    class="px-2.5 rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition" aria-label="Hapus jam">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            @endforeach
                        </div>
                        <button type="button" onclick="addScheduleTime('hydrosch-times-list')"
                            class="mt-2 text-[11px] font-semibold text-brandGreen hover:underline">
                            Tambah jam
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-end">
                        <div>
                            <label for="hydrosch-schedule-dose" class="block text-[10px] font-semibold text-brandMuted mb-1">Durasi pompa per jadwal (detik)</label>
                            <input id="hydrosch-schedule-dose" type="number" min="1" max="10" value="{{ $setting->schedule_duration_seconds }}"
                                class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                        </div>
                        <div class="sm:col-span-2 sm:text-right">
                            <button type="button" onclick="saveHydroSchedule()"
                                class="interactive-btn px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-lg whitespace-nowrap">
                                Simpan Jadwal
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Modal Pengaturan Mode Otomatis -->
        <div x-show="autoOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="auto-modal-title">
            <div class="flex items-center justify-center min-h-screen px-4 py-6">
                <div x-show="autoOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="autoOpen = false"></div>

                <div x-show="autoOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden">

                    <!-- Header -->
                    <div class="flex items-start gap-3 px-5 pt-5 pb-4 border-b border-gray-100">
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-brandText" id="auto-modal-title">Mode Otomatis</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Pilih tanaman yang ditanam dan tentukan parameter nutrisinya. Alat akan menyala setelah disimpan.</p>
                        </div>
                        <button type="button" @click="autoOpen = false" class="ml-auto text-brandMuted hover:text-brandText p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Tutup">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="px-5 py-4 space-y-4">
                        <!-- Pilihan tanaman -->
                        <div class="space-y-3">
                            <div>
                                <label for="auto-plant-select" class="block text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5">Varietas Tanaman</label>
                                <select id="auto-plant-select" onchange="applyPlantPreset(this.value)"
                                    class="w-full px-3 py-2.5 bg-white border border-brandBorder rounded-xl text-xs font-semibold text-brandText focus:outline-none focus:border-brandGreen">
                                    @foreach($autoPlants as $key => $plant)
                                    <option value="{{ $key }}" {{ $selectedPlantKey === $key ? 'selected' : '' }}>{{ $plant['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-start gap-3 rounded-xl border border-brandBorder bg-brandBg p-3">
                                <div class="w-16 h-16 rounded-xl overflow-hidden bg-green-50 border border-green-100 flex items-center justify-center shrink-0">
                                    <img id="auto-plant-image" src="{{ $selectedPlant['image_url'] ?? '' }}" alt="Gambar {{ $selectedPlant['label'] ?? 'varietas' }}"
                                        class="w-full h-full object-cover {{ empty($selectedPlant['image_url'] ?? null) ? 'hidden' : '' }}">
                                    <i id="auto-plant-placeholder" class="fa-solid fa-leaf text-brandGreen {{ empty($selectedPlant['image_url'] ?? null) ? '' : 'hidden' }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <p id="auto-plant-name" class="text-sm font-semibold text-brandText">{{ $selectedPlant['label'] ?? '-' }}</p>
                                    <p id="auto-plant-latin" class="text-[11px] italic text-brandMuted">{{ $selectedPlant['latin'] ?? '' }}</p>
                                    <p id="auto-plant-description" class="text-[11px] text-brandMuted mt-1 leading-relaxed">{{ $selectedPlant['description'] ?? '' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Parameter otomatis -->
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label for="auto-setpoint" class="block text-[11px] font-semibold text-brandMuted mb-1">Setpoint (PPM)</label>
                                <input id="auto-setpoint" type="number" min="100" max="3000" value="{{ $setting->setpoint_ppm }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                            <div>
                                <label for="auto-hysteresis" class="block text-[11px] font-semibold text-brandMuted mb-1">Histeresis (&plusmn;)</label>
                                <input id="auto-hysteresis" type="number" min="10" max="500" value="{{ $setting->hysteresis_ppm }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                            <div>
                                <label for="auto-duration" class="block text-[11px] font-semibold text-brandMuted mb-1">Dosis (detik)</label>
                                <input id="auto-duration" type="number" min="1" max="10" value="{{ $setting->dose_duration_seconds }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                        </div>

                        <!-- Jadwal dosing AB Mix -->
                        @php($autoInterval = $setting->scheduleIntervalForForm())
                        <div class="rounded-xl border border-brandBorder bg-brandBg p-3 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold text-brandText">Jadwal Dosing AB Mix</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" id="auto-schedule-enabled" class="sr-only peer"
                                        {{ $setting->schedule_enabled ? 'checked' : '' }} onchange="toggleSchedule('auto')">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brandGreen"></div>
                                </label>
                            </div>
                            <div id="auto-schedule-fields" class="space-y-3 {{ $setting->schedule_enabled ? '' : 'opacity-50 pointer-events-none' }}">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div>
                                        <label for="auto-schedule-type" class="block text-[10px] font-semibold text-brandMuted mb-1">Jenis jadwal</label>
                                        <select id="auto-schedule-type" onchange="toggleScheduleType('auto')"
                                            class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                            <option value="interval" {{ $setting->schedule_type === 'interval' ? 'selected' : '' }}>Interval</option>
                                            <option value="times" {{ $setting->schedule_type === 'times' ? 'selected' : '' }}>Jam tertentu</option>
                                        </select>
                                    </div>
                                    <div id="auto-interval-wrap" class="sm:col-span-2 flex flex-wrap gap-2 items-end {{ $setting->schedule_type === 'interval' ? '' : 'hidden' }}">
                                        <div class="flex-1">
                                            <label for="auto-schedule-interval" class="block text-[10px] font-semibold text-brandMuted mb-1">Setiap</label>
                                            <input id="auto-schedule-interval" type="number" min="1" max="1440" value="{{ $autoInterval['value'] }}"
                                                class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                        </div>
                                        <select id="auto-schedule-unit"
                                            class="px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                            <option value="minutes" {{ $autoInterval['unit'] === 'minutes' ? 'selected' : '' }}>menit sekali</option>
                                            <option value="hours" {{ $autoInterval['unit'] === 'hours' ? 'selected' : '' }}>jam sekali</option>
                                        </select>
                                    <div class="w-full grid grid-cols-2 gap-2">
    <div>
        <label for="auto-schedule-start" class="block text-[10px] font-semibold text-brandMuted mb-1">Dari jam</label>
        <input id="auto-schedule-start" type="time" value="{{ $setting->schedule_start_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
    <div>
        <label for="auto-schedule-end" class="block text-[10px] font-semibold text-brandMuted mb-1">Sampai jam</label>
        <input id="auto-schedule-end" type="time" value="{{ $setting->schedule_end_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
</div></div>
                                </div>

                                <div id="auto-times-wrap" class="{{ $setting->schedule_type === 'times' ? '' : 'hidden' }}">
                                    <p class="text-[10px] font-semibold text-brandMuted mb-1">Jam dosing</p>
                                    <div id="auto-times-list" class="space-y-2">
                                        @foreach(($setting->schedule_times ?? []) as $time)
                                        <div class="flex gap-2">
                                            <input type="time" value="{{ $time }}"
                                                class="auto-time-input flex-1 px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                            <button type="button" onclick="removeScheduleTime(this)"
                                                class="px-2.5 rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition" aria-label="Hapus jam">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                        @endforeach
                                    </div>
                                    <button type="button" onclick="addScheduleTime('auto-times-list')"
                                        class="mt-2 text-[11px] font-semibold text-brandGreen hover:underline">
                                        Tambah jam
                                    </button>
                                </div>
                                <div>
                                    <label for="auto-schedule-dose" class="block text-[10px] font-semibold text-brandMuted mb-1">Durasi pompa per jadwal (detik)</label>
                                    <input id="auto-schedule-dose" type="number" min="1" max="10" value="{{ $setting->schedule_duration_seconds }}"
                                        class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Footer -->
                    <div class="flex flex-row-reverse gap-2 bg-gray-50 px-5 py-3 border-t border-gray-100">
                        <button type="button" :disabled="savingAuto"
                            @click="savingAuto = true; saveAutoConfig().then(ok => { savingAuto = false; if (ok) autoOpen = false; })"
                            class="inline-flex items-center justify-center min-h-10 px-4 py-2 bg-brandGreen text-white text-xs font-semibold rounded-lg hover:bg-brandGreen/90 transition disabled:opacity-60 disabled:cursor-not-allowed">
                            <span x-show="!savingAuto && !started">Aktifkan Sesi Kontrol</span>
                            <span x-show="!savingAuto && started">Simpan &amp; Aktifkan</span>
                            <span x-show="savingAuto" x-cloak><i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Menyimpan...</span>
                        </button>
                        <button type="button" @click="autoOpen = false"
                            class="inline-flex items-center justify-center min-h-10 px-4 py-2 bg-white border border-brandBorder text-brandMuted text-xs font-semibold rounded-lg hover:bg-gray-100 transition">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Pengaturan Mode Otomatis Cocopeat -->
        <div x-show="cocoOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="coco-modal-title">
            <div class="flex items-center justify-center min-h-screen px-4 py-6">
                <div x-show="cocoOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="cocoOpen = false"></div>

                <div x-show="cocoOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden">

                    <div class="flex items-start gap-3 px-5 pt-5 pb-4 border-b border-gray-100">
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-brandText" id="coco-modal-title">Mode Otomatis — Media Cocopeat</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Pilih varietas, jadwal penyiraman, dan threshold kelembapan. Alat akan menyala setelah disimpan.</p>
                        </div>
                        <button type="button" @click="cocoOpen = false" class="ml-auto text-brandMuted hover:text-brandText p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Tutup">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="px-5 py-4 space-y-4">

                        <!-- Pilihan varietas cocopeat -->
                        <div class="space-y-3">
                            <div>
                                <label for="coco-plant-select" class="block text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5">Varietas Tanaman</label>
                                <select id="coco-plant-select" onchange="applyCocopeatPreset(this.value)"
                                    class="w-full px-3 py-2.5 bg-white border border-brandBorder rounded-xl text-xs font-semibold text-brandText focus:outline-none focus:border-brandGreen">
                                    @forelse($cocoPlants as $key => $plant)
                                    <option value="{{ $key }}" {{ $selectedCocoPlantKey === $key ? 'selected' : '' }}>{{ $plant['label'] }}</option>
                                    @empty
                                    <option value="">Belum ada varietas Media Cocopeat</option>
                                    @endforelse
                                </select>
                            </div>
                            <div class="flex items-start gap-3 rounded-xl border border-brandBorder bg-brandBg p-3">
                                <div class="w-16 h-16 rounded-xl overflow-hidden bg-emerald-50 border border-emerald-100 flex items-center justify-center shrink-0">
                                    <img id="coco-plant-image" src="{{ $selectedCocoPlant['image_url'] ?? '' }}" alt="Gambar {{ $selectedCocoPlant['label'] ?? 'varietas' }}"
                                        class="w-full h-full object-cover {{ empty($selectedCocoPlant['image_url'] ?? null) ? 'hidden' : '' }}">
                                    <i id="coco-plant-placeholder" class="fa-solid fa-wheat-awn text-brandGreen {{ empty($selectedCocoPlant['image_url'] ?? null) ? '' : 'hidden' }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <p id="coco-plant-name" class="text-sm font-semibold text-brandText">{{ $selectedCocoPlant['label'] ?? '-' }}</p>
                                    <p id="coco-plant-latin" class="text-[11px] italic text-brandMuted">{{ $selectedCocoPlant['latin'] ?? '' }}</p>
                                    <p id="coco-plant-description" class="text-[11px] text-brandMuted mt-1 leading-relaxed">{{ $selectedCocoPlant['description'] ?? '' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Jadwal penyiraman -->
                        @php($cocoPopInterval = $cocopeat->scheduleIntervalForForm())
                        <div class="rounded-xl border border-brandBorder bg-brandBg p-3 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold text-brandText">Jadwal Penyiraman</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" id="cocopop-schedule-enabled" class="sr-only peer"
                                        {{ $cocopeat->schedule_enabled ? 'checked' : '' }} onchange="toggleSchedule('cocopop')">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brandGreen"></div>
                                </label>
                            </div>
                            <div id="cocopop-schedule-fields" class="space-y-3 {{ $cocopeat->schedule_enabled ? '' : 'opacity-50 pointer-events-none' }}">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div>
                                        <label for="cocopop-schedule-type" class="block text-[10px] font-semibold text-brandMuted mb-1">Jenis jadwal</label>
                                        <select id="cocopop-schedule-type" onchange="toggleScheduleType('cocopop')"
                                            class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                            <option value="interval" {{ $cocopeat->schedule_type === 'interval' ? 'selected' : '' }}>Interval</option>
                                            <option value="times" {{ $cocopeat->schedule_type === 'times' ? 'selected' : '' }}>Jam tertentu</option>
                                        </select>
                                    </div>
                                    <div id="cocopop-interval-wrap" class="sm:col-span-2 flex flex-wrap gap-2 items-end {{ $cocopeat->schedule_type === 'interval' ? '' : 'hidden' }}">
                                        <div class="flex-1">
                                            <label for="cocopop-schedule-interval" class="block text-[10px] font-semibold text-brandMuted mb-1">Setiap</label>
                                            <input id="cocopop-schedule-interval" type="number" min="1" max="1440" value="{{ $cocoPopInterval['value'] }}"
                                                class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                        </div>
                                        <select id="cocopop-schedule-unit"
                                            class="px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                            <option value="minutes" {{ $cocoPopInterval['unit'] === 'minutes' ? 'selected' : '' }}>menit sekali</option>
                                            <option value="hours" {{ $cocoPopInterval['unit'] === 'hours' ? 'selected' : '' }}>jam sekali</option>
                                        </select>
                                    <div class="w-full grid grid-cols-2 gap-2">
    <div>
        <label for="cocopop-schedule-start" class="block text-[10px] font-semibold text-brandMuted mb-1">Dari jam</label>
        <input id="cocopop-schedule-start" type="time" value="{{ $cocopeat->schedule_start_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
    <div>
        <label for="cocopop-schedule-end" class="block text-[10px] font-semibold text-brandMuted mb-1">Sampai jam</label>
        <input id="cocopop-schedule-end" type="time" value="{{ $cocopeat->schedule_end_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
</div></div>
                                </div>

                                <div id="cocopop-times-wrap" class="{{ $cocopeat->schedule_type === 'times' ? '' : 'hidden' }}">
                                    <p class="text-[10px] font-semibold text-brandMuted mb-1">Jam penyiraman</p>
                                    <div id="cocopop-times-list" class="space-y-2">
                                        @foreach(($cocopeat->schedule_times ?? []) as $time)
                                        <div class="flex gap-2">
                                            <input type="time" value="{{ $time }}"
                                                class="flex-1 px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                            <button type="button" onclick="removeScheduleTime(this)"
                                                class="px-2.5 rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition" aria-label="Hapus jam">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                        @endforeach
                                    </div>
                                    <button type="button" onclick="addScheduleTime('cocopop-times-list')"
                                        class="mt-2 text-[11px] font-semibold text-brandGreen hover:underline">
                                        Tambah jam
                                    </button>
                                </div>
                                <div>
                                    <label for="cocopop-schedule-dose" class="block text-[10px] font-semibold text-brandMuted mb-1">Durasi pompa per jadwal (detik)</label>
                                    <input id="cocopop-schedule-dose" type="number" min="1" max="300" value="{{ $cocopeat->schedule_duration_seconds }}"
                                        class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                </div>
                            </div>
                        </div>

                        <!-- Threshold otomatis -->
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="cocopop-threshold-hum" class="block text-[10px] font-semibold text-brandMuted mb-1">Kelembapan minimum (%)</label>
                                <input id="cocopop-threshold-hum" type="number" min="0" max="100" value="{{ $cocopeat->threshold_humidity }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                            <div>
                                <label for="cocopop-threshold-temp" class="block text-[10px] font-semibold text-brandMuted mb-1">Suhu maksimum (Â°C)</label>
                                <input id="cocopop-threshold-temp" type="number" min="0" max="100" value="{{ $cocopeat->threshold_temperature }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                        </div>

                    </div>

                    <div class="flex flex-row-reverse gap-2 bg-gray-50 px-5 py-3 border-t border-gray-100">
                        <button type="button" :disabled="savingCoco"
                            @click="savingCoco = true; saveCocopeatAutoConfig().then(ok => { savingCoco = false; if (ok) cocoOpen = false; })"
                            class="inline-flex items-center justify-center min-h-10 px-4 py-2 bg-brandGreen text-white text-xs font-semibold rounded-lg hover:bg-brandGreen/90 transition disabled:opacity-60 disabled:cursor-not-allowed">
                            <span x-show="!savingCoco && !cocoStarted">Aktifkan Sesi Kontrol</span>
                            <span x-show="!savingCoco && cocoStarted">Simpan &amp; Aktifkan</span>
                            <span x-show="savingCoco" x-cloak><i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Menyimpan...</span>
                        </button>
                        <button type="button" @click="cocoOpen = false"
                            class="inline-flex items-center justify-center min-h-10 px-4 py-2 bg-white border border-brandBorder text-brandMuted text-xs font-semibold rounded-lg hover:bg-gray-100 transition">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB: COCOPEAT (kontrol irigasi) -->
        <div x-show="tab === 'cocopeat'" x-cloak class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-5 items-start">

            <!-- Mode Operasi -->
            <div id="step-coco-alat" x-show="step === 1" class="modern-card p-5 sm:p-6 xl:col-span-12 flex flex-col">
                <div class="mb-4">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-sm text-brandText">Mode Operasi</h3>
                        <p class="text-[11px] text-brandMuted mt-0.5">Status utama dan kendali penyiraman Media Cocopeat.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder sm:col-span-2">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Mode Aktif</p>
                        <p id="coco-mode-text" class="text-xs font-bold text-brandGreen mt-0.5">{{ $cocopeat->mode === 'manual' ? 'Manual (Web Override)' : 'Otomatis (Jadwal & Threshold)' }}</p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Status Alat</p>
                        <p class="flex items-center gap-1.5 text-xs font-bold mt-0.5">
                            <span id="coco-run-dot" class="w-2 h-2 rounded-full {{ $cocopeat->is_running ? 'bg-green-500 animate-pulse' : 'bg-gray-400' }}"></span>
                            <span id="coco-run-text" class="{{ $cocopeat->is_running ? 'text-brandGreen' : 'text-brandMuted' }}">{{ $cocopeat->is_running ? 'Alat Sedang Jalan' : ($cocopeat->started_at ? 'Alat Berhenti (sesi tersimpan)' : 'Alat Belum Dinyalakan') }}</span>
                        </p>
                        <p id="coco-online-text" class="text-[10px] font-semibold mt-1 {{ $cocoOnline ? 'text-brandGreen' : 'text-brandMuted' }}">
                            Perangkat: {{ $cocoOnline ? 'online (data masuk)' : 'offline' }}
                        </p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Status Valve Irigasi</p>
                        <p id="coco-valve-text" class="text-xs font-bold mt-0.5 {{ $cocoValve ? 'text-brandGreen' : 'text-brandMuted' }}">{{ $cocoValve ? 'Terbuka (air mengalir)' : 'Tertutup' }}</p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder sm:col-span-2">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Varietas Tanaman</p>
                        <p id="coco-plant-text" class="text-xs font-bold text-brandGreen mt-0.5">{{ $cocopeat->plantLabel() }}</p>
                    </div>
                    <div class="px-3.5 py-3 bg-brandBg rounded-xl border border-brandBorder sm:col-span-2">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Jadwal Penyiraman</p>
                        <p id="coco-schedule-summary" class="text-xs font-semibold text-brandText mt-0.5">{{ $cocopeat->scheduleSummary() }}</p>
                    </div>
                </div>
                <div class="mt-4 flex items-start gap-2 rounded-xl border border-brandBorder bg-gray-50 px-3.5 py-3 text-[11px] leading-relaxed text-brandMuted">
                    <div>
                        <p>Mode otomatis mengunci pompa manual, parameter tetap dapat diubah.</p>
                        <p class="mt-1.5"><strong class="text-brandText">Hentikan Alat</strong> hanya berhenti sementara tanpa panen. <strong class="text-brandText">Catat Panen</strong> mereset sesi tanam. Setelah panen, aktifkan sesi kontrol dan pilih tanaman kembali.</p>
                    </div>
                </div>
                <div class="mt-auto pt-4 space-y-2.5">
                    <button id="coco-btn-start" type="button" x-show="!cocoRunning" x-cloak
                        @click="cocoStarted ? startCocopeatDevice() : cocoOpen = true"
                        class="w-full flex items-center justify-center gap-1.5 min-h-10 px-3 py-2 text-xs font-semibold rounded-lg bg-brandGreen text-white hover:bg-brandGreen/90 transition">
                        <span x-text="cocoStarted ? 'Lanjutkan Sesi Kontrol' : 'Aktifkan Sesi Kontrol'"></span>
                    </button>
                    <p x-show="!cocoRunning" x-cloak class="text-[10px] text-brandMuted text-center">Aktifkan sesi kontrol untuk membuka mode Otomatis/Manual.</p>
                    <div x-show="cocoRunning" x-cloak class="flex gap-2">
                        <button id="coco-btn-auto" type="button" @click="resumeCocopeatAuto()">Otomatis</button>
                        <button id="coco-btn-manual" type="button" onclick="setCocopeatMode('manual')">Manual</button>
                    </div>
                    <button id="coco-btn-harvest" type="button" x-show="cocoStarted" x-cloak onclick="harvestCocopeat()"
                        class="w-full flex items-center justify-center gap-1.5 min-h-9 px-3 py-1.5 text-xs font-semibold rounded-lg border border-amber-200 text-amber-700 bg-amber-50 hover:bg-amber-100 transition">
                        <span x-text="cocoRunning ? 'Panen & Hentikan' : 'Catat Panen'"></span>
                    </button>
                    <button id="coco-btn-stop" type="button" x-show="cocoRunning" x-cloak onclick="stopCocopeatDevice()"
                        class="w-full flex items-center justify-center gap-1.5 min-h-9 px-3 py-1.5 text-xs font-semibold rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition">
                        Hentikan Alat
                    </button>
                </div>
            </div>

            <!-- LANGKAH 2: Tanaman -->
            <div id="step-coco-tanaman" x-show="step === 2" x-cloak class="modern-card p-5 sm:p-6 xl:col-span-12">
                <div class="mb-4">
                    <h3 class="font-semibold text-sm text-brandText">Pilih Tanaman</h3>
                    <p class="text-[11px] text-brandMuted mt-0.5">Varietas menentukan preset ppm, kelembapan, dan suhu media.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label for="coco-plant-pick" class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Varietas</label>
                        <select id="coco-plant-pick"
                            class="mt-1 w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs text-brandText focus:outline-none focus:border-brandGreen">
                            @foreach ($cocoPlants as $slug => $plant)
                                <option value="{{ $slug }}" @selected($slug === $cocopeat->plant_variety)>{{ $plant['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="button" onclick="saveCocoPlant()"
                            class="w-full px-3 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl">Simpan Tanaman</button>
                    </div>
                </div>
                <p class="text-[11px] text-brandMuted mt-3">Tanaman aktif:
                    <span id="coco-plant-active" class="font-semibold text-brandText">{{ $cocopeat->plantLabel() }}</span>
                </p>
            </div>

            <!-- Kolom kanan: aksi manual dan threshold -->
            <div x-show="step === 3 || step === 4" x-cloak class="flex flex-col gap-4 xl:col-span-12">

                <!-- Konfirmasi Pengadukan Manual (nutrisi diaduk oleh petugas) -->
                <div id="card-coco-mixing" x-show="step === 4" x-cloak class="modern-card p-5 sm:p-6 transition-all duration-300">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-sm text-brandText">Pengadukan Toren</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Nutrisi AB mix diaduk manual setelah dosing.</p>
                        </div>
                        <span id="coco-mixing-badge" class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-brandMuted">Siap</span>
                    </div>
                    <p id="coco-mixing-text" class="text-[11px] text-brandMuted mt-3 leading-relaxed">Belum ada nutrisi baru di toren.</p>
                    <button id="coco-mixing-btn" type="button" onclick="markCocopeatMixed()"
                        class="interactive-btn w-full mt-3 px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl">
                        Pengadukan Selesai
                    </button>
                </div>


                <!-- Buka / Tutup Irigasi Manual -->
                <div id="card-coco-pump" x-show="step === 4" x-cloak
                    class="modern-card p-5 sm:p-7 flex flex-col opacity-50 transition-all duration-300">
                    <div class="mb-4">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-base text-brandText">Buka / Tutup Irigasi</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Buka atau tutup solenoid valve irigasi secara langsung.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" onclick="setCocopeatPump('on')" class="interactive-btn py-3.5 bg-brandGreen text-white font-semibold text-sm rounded-xl shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            Buka
                        </button>
                        <button type="button" onclick="setCocopeatPump('off')" class="interactive-btn py-3.5 bg-brandAlert text-white font-semibold text-sm rounded-xl shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            Tutup
                        </button>
                    </div>
                    <p class="text-[11px] text-brandMuted mt-4">Aktif saat alat menyala pada mode Manual.</p>
                </div>

                <!-- Dosing Nutrisi Manual (pompa A/B ke toren) -->
                <div id="card-coco-dose" x-show="step === 4" x-cloak
                    class="modern-card p-5 sm:p-7 flex flex-col opacity-50 transition-all duration-300">
                    <div class="mb-4">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-base text-brandText">Dosing Nutrisi Manual</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Suntik nutrisi A, B, atau A+B ke toren saat mode manual.</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="coco-nutrient-pump" value="A" checked disabled class="sr-only peer">
                                <div class="py-3 text-center text-sm font-semibold rounded-xl border border-brandBorder bg-white text-brandMuted peer-checked:bg-brandGreen peer-checked:text-white peer-checked:border-brandGreen">Pump A</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="coco-nutrient-pump" value="B" disabled class="sr-only peer">
                                <div class="py-3 text-center text-sm font-semibold rounded-xl border border-brandBorder bg-white text-brandMuted peer-checked:bg-brandGreen peer-checked:text-white peer-checked:border-brandGreen">Pump B</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="coco-nutrient-pump" value="AB" disabled class="sr-only peer">
                                <div class="py-3 text-center text-sm font-semibold rounded-xl border border-brandBorder bg-white text-brandMuted peer-checked:bg-brandGreen peer-checked:text-white peer-checked:border-brandGreen">A + B</div>
                            </label>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-brandMuted mb-1.5">Durasi pompa aktif (1-10 detik):</label>
                            <div class="flex gap-2">
                                <input type="number" id="coco-dose-duration" value="3" min="1" max="10" disabled
                                    class="w-full px-3 py-2.5 bg-brandBg border border-brandBorder rounded-xl text-sm text-brandText focus:outline-none focus:border-brandGreen font-medium disabled:cursor-not-allowed">
                                <button onclick="triggerCocopeatDose()" disabled
                                    class="interactive-btn px-5 py-2.5 bg-brandGreen text-white text-sm font-semibold rounded-xl whitespace-nowrap disabled:cursor-not-allowed">
                                    Jalankan
                                </button>
                            </div>
                        </div>
                    </div>
                    <p class="text-[11px] text-brandMuted mt-4">Nutrisi masuk ke toren. Beri jeda 1-2 menit agar larut sebelum irigasi berikutnya.</p>
                </div>

                <!-- Nutrisi Toren: parameter closed-loop TDS -->
                <div id="card-coco-nutrisi" x-show="step === 3" x-cloak class="modern-card p-5 sm:p-6 transition-all duration-300 opacity-50">
                    <div class="mb-4">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-sm text-brandText">Nutrisi Toren</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Pompa A+B menyuntik saat TDS toren di bawah batas ini.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label for="coco-setpoint" class="block text-xs font-semibold text-brandMuted mb-1">Setpoint nutrisi toren (PPM)</label>
                            <input id="coco-setpoint" type="number" min="100" max="3000" value="{{ $cocopeat->setpoint_ppm }}"
                                class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen disabled:cursor-not-allowed">
                        </div>
                        <div>
                            <label for="coco-hysteresis" class="block text-xs font-semibold text-brandMuted mb-1">Histeresis bawah (PPM)</label>
                            <input id="coco-hysteresis" type="number" min="10" max="500" value="{{ $cocopeat->hysteresis_ppm }}"
                                class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen disabled:cursor-not-allowed">
                        </div>
                        <div>
                            <label for="coco-dose-auto" class="block text-xs font-semibold text-brandMuted mb-1">Durasi injeksi otomatis (detik)</label>
                            <input id="coco-dose-auto" type="number" min="1" max="10" value="{{ $cocopeat->dose_duration_seconds }}"
                                class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen disabled:cursor-not-allowed">
                        </div>
                        <button type="button" onclick="saveCocopeatNutrient()"
                            class="interactive-btn w-full px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                            Simpan Parameter Nutrisi
                        </button>
                        <p class="text-[10px] text-brandMuted">Contoh: setpoint 1000 &amp; histeresis 50 → injeksi dimulai saat TDS &lt; 950 PPM.</p>
                    </div>
                </div>

                <!-- Parameter Otomatis (Threshold) -->
                <div id="card-coco-threshold" x-show="step === 3" x-cloak class="modern-card p-5 sm:p-6 transition-all duration-300">
                    <div class="mb-4">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-sm text-brandText">Parameter Otomatis</h3>
                            <p class="text-[11px] text-brandMuted mt-0.5">Batas kelembapan dan suhu untuk penyiraman otomatis.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label for="coco-threshold-hum" class="block text-xs font-semibold text-brandMuted mb-1">Nyalakan pompa jika kelembapan di bawah (%)</label>
                            <input id="coco-threshold-hum" type="number" min="0" max="100" value="{{ $cocopeat->threshold_humidity }}"
                                class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                        </div>
                        <div>
                            <label for="coco-threshold-temp" class="block text-xs font-semibold text-brandMuted mb-1">Peringatan jika suhu di atas (&deg;C)</label>
                            <input id="coco-threshold-temp" type="number" min="0" max="100" value="{{ $cocopeat->threshold_temperature }}"
                                class="w-full px-3 py-2 bg-brandBg border border-brandBorder rounded-xl text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                        </div>
                        <button type="button" onclick="saveCocopeatThreshold()"
                            class="interactive-btn w-full px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-xl whitespace-nowrap">
                            Simpan Threshold
                        </button>
                    </div>
                </div>
            </div> <!-- Akhir kolom kanan -->

            <!-- Jadwal Penyiraman Otomatis -->
            @php($cocoInterval = $cocopeat->scheduleIntervalForForm())
            <div id="card-coco-schedule" x-show="step === 4" x-cloak class="modern-card p-5 sm:p-6 xl:col-span-12">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-start gap-3">
                        <div>
                            <h3 class="font-semibold text-sm text-brandText mb-1">Jadwal Penyiraman Otomatis</h3>
                            <p class="text-xs text-brandMuted">Ringkasan: <span id="coco-schedule-text" class="font-semibold text-brandText">{{ $cocopeat->scheduleSummary() }}</span></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="coco-schedule-enabled" class="sr-only peer"
                                {{ $cocopeat->schedule_enabled ? 'checked' : '' }} onchange="toggleSchedule('coco')">
                            <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brandGreen"></div>
                        </label>
                    </div>
                    <div id="coco-schedule-fields" class="space-y-3 {{ $cocopeat->schedule_enabled ? '' : 'opacity-50 pointer-events-none' }}">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label for="coco-schedule-type" class="block text-[10px] font-semibold text-brandMuted mb-1">Jenis jadwal</label>
                                <select id="coco-schedule-type" onchange="toggleScheduleType('coco')"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                    <option value="interval" {{ $cocopeat->schedule_type === 'interval' ? 'selected' : '' }}>Interval</option>
                                    <option value="times" {{ $cocopeat->schedule_type === 'times' ? 'selected' : '' }}>Jam tertentu</option>
                                </select>
                            </div>
                            <div id="coco-interval-wrap" class="sm:col-span-2 flex flex-wrap gap-2 items-end {{ $cocopeat->schedule_type === 'interval' ? '' : 'hidden' }}">
                                <div class="flex-1">
                                    <label for="coco-schedule-interval" class="block text-[10px] font-semibold text-brandMuted mb-1">Setiap</label>
                                    <input id="coco-schedule-interval" type="number" min="1" max="1440" value="{{ $cocoInterval['value'] }}"
                                        class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                </div>
                                <select id="coco-schedule-unit"
                                    class="px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                    <option value="minutes" {{ $cocoInterval['unit'] === 'minutes' ? 'selected' : '' }}>menit sekali</option>
                                    <option value="hours" {{ $cocoInterval['unit'] === 'hours' ? 'selected' : '' }}>jam sekali</option>
                                </select>
                            <div class="w-full grid grid-cols-2 gap-2">
    <div>
        <label for="coco-schedule-start" class="block text-[10px] font-semibold text-brandMuted mb-1">Dari jam</label>
        <input id="coco-schedule-start" type="time" value="{{ $cocopeat->schedule_start_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
    <div>
        <label for="coco-schedule-end" class="block text-[10px] font-semibold text-brandMuted mb-1">Sampai jam</label>
        <input id="coco-schedule-end" type="time" value="{{ $cocopeat->schedule_end_time }}" class="w-full px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
    </div>
</div></div>
                        </div>

                        <div id="coco-times-wrap" class="{{ $cocopeat->schedule_type === 'times' ? '' : 'hidden' }}">
                            <p class="text-[10px] font-semibold text-brandMuted mb-1">Jam penyiraman</p>
                            <div id="coco-times-list" class="space-y-2">
                                @foreach(($cocopeat->schedule_times ?? []) as $time)
                                <div class="flex gap-2">
                                    <input type="time" value="{{ $time }}"
                                        class="coco-time-input flex-1 px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                                    <button type="button" onclick="removeScheduleTime(this)"
                                        class="px-2.5 rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition" aria-label="Hapus jam">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                                @endforeach
                            </div>
                            <button type="button" onclick="addScheduleTime('coco-times-list')"
                                class="mt-2 text-[11px] font-semibold text-brandGreen hover:underline">
                                Tambah jam
                            </button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-end">
                            <div>
                                <label for="coco-schedule-dose" class="block text-[10px] font-semibold text-brandMuted mb-1">Durasi pompa per jadwal (detik)</label>
                                <input id="coco-schedule-dose" type="number" min="1" max="300" value="{{ $cocopeat->schedule_duration_seconds }}"
                                    class="w-full px-2.5 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen">
                            </div>
                            <div class="sm:col-span-2 sm:text-right">
                                <button type="button" onclick="saveCocopeatSchedule()"
                                    class="interactive-btn px-3.5 py-2 bg-brandGreen text-white text-xs font-semibold rounded-lg whitespace-nowrap">
                                    Simpan Jadwal
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

        </div> <!-- Akhir TAB: COCOPEAT -->
    </div> <!-- Akhir wrapper tab -->

    <x-slot:scripts>
        <script>
            // ===== Kontrol Hidroponik (Dosing Pump) =====
            @php($hydroMixingState = [
                'required' => $setting->mixingRequired(),
                'pending_since' => $setting->mixing_pending_since?->toIso8601String(),
                'acknowledged_at' => $setting->mixing_acknowledged_at?->toIso8601String(),
            ])
            const HYDRO = {
                settingsUrl: "{{ route('hydroponic.settings') }}",
                doseUrl: "{{ route('hydroponic.dose') }}",
                mixingUrl: "{{ route('hydroponic.mixing-done') }}",
                statusUrl: "{{ route('hydroponic.status') }}",
                harvestUrl: "{{ route('plant-log.harvest') }}",
                mode: "{{ $setting->mode }}",
                plant: "{{ $setting->plant_type }}",
                running: {{ $setting->is_running ? 'true' : 'false' }},
                started: {{ $setting->started_at ? 'true' : 'false' }},
                online: {{ $hydroOnline ? 'true' : 'false' }},
                plants: @json($autoPlants),
                // Nutrisi diaduk manual: `required` = ESP32 sedang menahan alat.
                mixing: @json($hydroMixingState),
            };

            async function hydroPost(url, payload) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(firstError || data.message || 'Permintaan gagal.');
                }
                return data;
            }

            function renderHydroMode() {
                const manual = HYDRO.mode === 'manual';
                document.getElementById('hydro-mode-text').innerText = manual ? 'Manual (Web Override)' : 'Otomatis (Closed-Loop)';
                document.getElementById('hydro-btn-auto').className = `flex-1 py-1.5 text-xs font-semibold rounded-lg border transition ${manual ? 'bg-white text-brandMuted border-brandBorder' : 'bg-brandGreen text-white border-brandGreen'}`;
                document.getElementById('hydro-btn-manual').className = `flex-1 py-1.5 text-xs font-semibold rounded-lg border transition ${manual ? 'bg-brandGreen text-white border-brandGreen' : 'bg-white text-brandMuted border-brandBorder'}`;

                // Status operasi alat: jalan / berhenti.
                document.getElementById('hydro-run-text').innerText = HYDRO.running
                    ? 'Alat Sedang Jalan'
                    : (HYDRO.started ? 'Alat Berhenti (sesi tersimpan)' : 'Alat Belum Dinyalakan');
                document.getElementById('hydro-run-text').className = HYDRO.running ? 'text-brandGreen' : 'text-brandMuted';
                document.getElementById('hydro-run-dot').className = `w-2 h-2 rounded-full ${HYDRO.running ? 'bg-green-500 animate-pulse' : 'bg-gray-400'}`;

                // Sinkronkan state Alpine agar tombol popup & Hentikan Alat mengikuti status terbaru.
                window.dispatchEvent(new CustomEvent('hydro-state', { detail: { running: HYDRO.running } }));
                window.dispatchEvent(new CustomEvent('hydro-started', { detail: { started: HYDRO.started } }));

                // Dosing manual hanya bisa dipakai pada mode manual dan saat alat menyala.
                const doseCard = document.getElementById('card-hydro-dose');
                doseCard.classList.toggle('opacity-50', !manual || !HYDRO.running);
                doseCard.querySelectorAll('input, button').forEach(el => el.disabled = !manual || !HYDRO.running);

                // Catatan: kartu "Setting Parameter" sengaja TIDAK dikunci oleh mode.
                // Parameter nutrisi adalah pengaturan, bukan aktuasi, sehingga tetap bisa
                // diubah kapan saja (termasuk saat alat berjalan pada mode otomatis).

                const plantLabel = HYDRO.plants[HYDRO.plant]?.label ?? 'Pakcoy';
                document.getElementById('hydro-plant-text').innerText = plantLabel;
            }

            async function setHydroMode(mode) {
                try {
                    const data = await hydroPost(HYDRO.settingsUrl, { mode });
                    HYDRO.mode = data.setting.mode;
                    HYDRO.running = data.setting.is_running;
                    renderHydroMode();

                    if (mode === 'manual') {
                        showToast('Mode Manual aktif. Dosing manual dapat digunakan.', 'success');
                    } else {
                        showToast('Mode Otomatis aktif. Dosing diatur otomatis oleh ESP32.', 'info');
                    }
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            /**
             * Hentikan alat. Alat tidak dianggap panen; pengaturan terakhir tetap tersimpan
             * dan akan dilanjutkan saat tombol Nyalakan Alat ditekan kembali.
             */
            async function stopHydroDevice() {
                const result = await Swal.fire({
                    title: 'Hentikan Alat?',
                    text: 'Alat berhenti tanpa panen. Pengaturan dan tanaman tetap tersimpan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Hentikan',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { popup: 'rounded-2xl' }
                });

                if (!result.isConfirmed) return;

                try {
                    const data = await hydroPost(HYDRO.settingsUrl, { is_running: false });
                    HYDRO.mode = data.setting.mode;
                    HYDRO.running = data.setting.is_running;
                    HYDRO.started = data.setting.started_at !== null;
                    renderHydroMode();
                    showToast('Alat berhenti. Sesi tanam tetap tersimpan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            /**
             * Nyalakan alat. Bila sesi tanam sudah ada, pengaturan terakhir langsung dilanjutkan.
             * Bila belum ada sesi (pertama kali atau setelah panen), tanaman wajib dipilih.
             */
            async function startHydroDevice(plant = null) {
                const isNewSession = !HYDRO.started;
                const selectedPlant = plant;

                if (isNewSession && !selectedPlant) {
                    showToast('Pilih tanaman terlebih dahulu sebelum menyalakan alat.', 'info');
                    return false;
                }

                try {
                    const payload = { is_running: true };
                    if (isNewSession) {
                        payload.plant_type = selectedPlant;
                    }

                    const data = await hydroPost(HYDRO.settingsUrl, payload);
                    HYDRO.mode = data.setting.mode;
                    HYDRO.plant = data.setting.plant_type;
                    HYDRO.running = data.setting.is_running;
                    HYDRO.started = data.setting.started_at !== null;

                    document.getElementById('hydro-setpoint-input').value = data.setting.setpoint_ppm;
                    document.getElementById('hydro-hysteresis-input').value = data.setting.hysteresis_ppm;
                    document.getElementById('hydro-dose-auto-input').value = data.setting.dose_duration_seconds;
                    syncHydroForms(data.setting, data.schedule_summary);
                    if (isNewSession) {
                        applyPlantPreset(HYDRO.plant);
                    }
                    renderHydroMode();

                    const label = HYDRO.plants[HYDRO.plant]?.label ?? data.plant_label ?? 'tanaman';
                    showToast(isNewSession
                        ? `Alat menyala untuk ${label}. Pilih mode Otomatis atau Manual untuk melanjutkan.`
                        : `Alat menyala kembali untuk ${label}. Mode ${HYDRO.mode === 'auto' ? 'Otomatis' : 'Manual'} dilanjutkan.`, 'success');
                    return true;
                } catch (e) {
                    showToast(e.message, 'info');
                    return false;
                }
            }

            /**
             * Isi otomatis parameter pada pop up sesuai preset tanaman yang dipilih.
             */
            async function resumeAutoMode() {
                try {
                    const data = await hydroPost(HYDRO.settingsUrl, { mode: 'auto' });
                    HYDRO.mode = data.setting.mode;
                    HYDRO.running = data.setting.is_running;
                    syncHydroForms(data.setting, data.schedule_summary);
                    renderHydroMode();
                    showToast('Mode Otomatis aktif. Jadwal dan parameter tersimpan digunakan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function renderHydroPlantPreview(plantKey) {
                const preset = HYDRO.plants[plantKey];
                if (!preset) return;

                document.getElementById('auto-plant-name').innerText = preset.label;
                document.getElementById('auto-plant-latin').innerText = preset.latin || '';
                document.getElementById('auto-plant-description').innerText = preset.description || '';

                const image = document.getElementById('auto-plant-image');
                const placeholder = document.getElementById('auto-plant-placeholder');
                if (preset.image_url) {
                    image.src = preset.image_url;
                    image.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                } else {
                    image.removeAttribute('src');
                    image.classList.add('hidden');
                    placeholder.classList.remove('hidden');
                }
            }

            function applyPlantPreset(plantKey) {
                const preset = HYDRO.plants[plantKey];
                if (!preset) return;

                const select = document.getElementById('auto-plant-select');
                if (select && select.value !== plantKey) {
                    select.value = plantKey;
                }

                document.getElementById('auto-setpoint').value = preset.setpoint_ppm;
                document.getElementById('auto-hysteresis').value = preset.hysteresis_ppm;
                document.getElementById('auto-duration').value = preset.dose_duration_seconds;

                document.getElementById('auto-plant-name').innerText = preset.label;
                document.getElementById('auto-plant-latin').innerText = preset.latin || '';
                document.getElementById('auto-plant-description').innerText = preset.description || '';

                const image = document.getElementById('auto-plant-image');
                const placeholder = document.getElementById('auto-plant-placeholder');
                if (preset.image_url) {
                    image.src = preset.image_url;
                    image.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                } else {
                    image.removeAttribute('src');
                    image.classList.add('hidden');
                    placeholder.classList.remove('hidden');
                }
            }

            /**
             * Simpan tanaman + parameter lalu aktifkan mode otomatis.
             * Mengembalikan Promise<boolean> agar Alpine bisa menutup pop up saat berhasil.
             */
            async function saveAutoConfig() {
                if (HYDRO.started && !HYDRO.running) {
                    showToast('Tekan Lanjutkan Sesi Kontrol terlebih dahulu untuk melanjutkan sesi tanam.', 'info');
                    return false;
                }

                const isStarting = !HYDRO.started;
                const plant = document.getElementById('auto-plant-select')?.value;
                const setpoint = parseInt(document.getElementById('auto-setpoint').value, 10);
                const hysteresis = parseInt(document.getElementById('auto-hysteresis').value, 10);
                const duration = parseInt(document.getElementById('auto-duration').value, 10);

                if (!plant || [setpoint, hysteresis, duration].some(value => !Number.isFinite(value))) {
                    showToast('Lengkapi tanaman dan seluruh parameter otomatis terlebih dahulu.', 'info');
                    return false;
                }

                try {
                    const data = await hydroPost(HYDRO.settingsUrl, {
                        mode: 'auto',
                        plant_type: plant,
                        is_running: true,
                        setpoint_ppm: setpoint,
                        hysteresis_ppm: hysteresis,
                        dose_duration_seconds: duration,
                        ...collectSchedule('auto'),
                    });

                    HYDRO.mode = data.setting.mode;
                    HYDRO.plant = data.setting.plant_type;
                    HYDRO.running = data.setting.is_running;
                    HYDRO.started = data.setting.started_at !== null;

                    document.getElementById('hydro-setpoint-input').value = data.setting.setpoint_ppm;
                    document.getElementById('hydro-hysteresis-input').value = data.setting.hysteresis_ppm;
                    document.getElementById('hydro-dose-auto-input').value = data.setting.dose_duration_seconds;
                    syncHydroForms(data.setting, data.schedule_summary);

                    // Simpan nilai terbaru untuk pop up saat dibuka lagi nanti.
                    document.getElementById('auto-setpoint').value = data.setting.setpoint_ppm;
                    document.getElementById('auto-hysteresis').value = data.setting.hysteresis_ppm;
                    document.getElementById('auto-duration').value = data.setting.dose_duration_seconds;

                    renderHydroMode();

                    const label = HYDRO.plants[HYDRO.plant]?.label ?? data.plant_label ?? 'tanaman';
                    showToast(isStarting
                        ? `Alat menyala. Mode Otomatis aktif untuk ${label}.`
                        : `Mode Otomatis aktif untuk ${label}.`, 'success');
                    return true;
                } catch (e) {
                    showToast(e.message, 'info');
                    return false;
                }
            }

            async function saveHydroSchedule() {
                const schedule = collectSchedule('hydrosch');
                if (!validateSchedule(schedule)) {
                    return;
                }

                try {
                    const data = await hydroPost(HYDRO.settingsUrl, schedule);
                    syncHydroForms(data.setting, data.schedule_summary);
                    showToast(`Jadwal dosing AB Mix disimpan: ${data.schedule_summary}.`, 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function syncHydroForms(setting, summary) {
                if (!setting) return;

                if (setting.plant_type) {
                    HYDRO.plant = setting.plant_type;
                    const plantSelect = document.getElementById('auto-plant-select');
                    if (plantSelect) {
                        plantSelect.value = setting.plant_type;
                    }
                    renderHydroPlantPreview(setting.plant_type);
                }

                fillScheduleForm('auto', setting);
                fillScheduleForm('hydrosch', setting);

                if (summary !== undefined) {
                    ['hydro-schedule-summary', 'hydro-schedule-text'].forEach(id => {
                        const text = document.getElementById(id);
                        if (text) text.innerText = summary;
                    });
                }
            }

            async function saveHydroParams() {
                try {
                    const data = await hydroPost(HYDRO.settingsUrl, {
                        setpoint_ppm: parseInt(document.getElementById('hydro-setpoint-input').value, 10),
                        hysteresis_ppm: parseInt(document.getElementById('hydro-hysteresis-input').value, 10),
                        dose_duration_seconds: parseInt(document.getElementById('hydro-dose-auto-input').value, 10),
                    });
                    const s = data.setting;

                    // Sinkronkan input pop up "Mode Otomatis" agar nilai yang baru
                    // disimpan tidak tertimpa angka lama saat pop up dibuka lagi.
                    ['auto-setpoint', 'auto-hysteresis', 'auto-duration'].forEach((id, i) => {
                        const el = document.getElementById(id);
                        if (el) el.value = [s.setpoint_ppm, s.hysteresis_ppm, s.dose_duration_seconds][i];
                    });

                    showToast(`Parameter disimpan. Setpoint ${s.setpoint_ppm} ± ${s.hysteresis_ppm} PPM.`, 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function triggerDose() {
                const pump = document.querySelector('input[name="hydro-pump"]:checked').value;
                const duration = parseInt(document.getElementById('hydro-dose-duration').value, 10);
                const label = pump === 'AB' ? 'Pump A + B' : `Pump ${pump}`;

                Swal.fire({
                    title: 'Jalankan Dosing Manual?',
                    text: `${label} akan menyuntikkan nutrisi pekat selama ${duration} detik.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#2E6C31',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Jalankan!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { popup: 'rounded-2xl' }
                }).then(async (result) => {
                    if (!result.isConfirmed) return;
                    try {
                        await hydroPost(HYDRO.doseUrl, { pump, duration_seconds: duration });
                        showToast(`Perintah dosing dikirim. Menunggu ESP32.`, 'success');
                    } catch (e) {
                        showToast(e.message, 'info');
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', renderHydroMode);

            // ===== Kontrol Irigasi Cocopeat =====
            @php($cocoMixingState = [
                'required' => $cocopeat->mixingRequired(),
                'pending_since' => $cocopeat->mixing_pending_since?->toIso8601String(),
                'acknowledged_at' => $cocopeat->mixing_acknowledged_at?->toIso8601String(),
            ])
            const COCOPEAT = {
                settingsUrl: "{{ route('cocopeat.settings') }}",
                doseUrl: "{{ route('cocopeat.dose') }}",
                mixingUrl: "{{ route('cocopeat.mixing-done') }}",
                statusUrl: "{{ route('cocopeat.status') }}",
                harvestUrl: "{{ route('plant-log.harvest') }}",
                mode: "{{ $cocopeat->mode }}",
                plant: "{{ $cocopeat->plant_variety }}",
                pump: "{{ $cocopeat->pump_manual_state }}",
                running: {{ $cocopeat->is_running ? 'true' : 'false' }},
                started: {{ $cocopeat->started_at ? 'true' : 'false' }},
                online: {{ $cocoOnline ? 'true' : 'false' }},
                plants: @json($cocoPlants),
                // Nutrisi diaduk manual: `required` = ESP32 sedang menahan irigasi.
                mixing: @json($cocoMixingState),
            };

            /**
             * Tampilkan status pengadukan manual pada kartu konfirmasi.
             * `prefix` = 'hydro' (tandon) | 'coco' (toren).
             */
            function renderMixingState(prefix, state, placeLabel) {
                const badge = document.getElementById(`${prefix}-mixing-badge`);
                const text = document.getElementById(`${prefix}-mixing-text`);
                const button = document.getElementById(`${prefix}-mixing-btn`);
                if (!badge || !text || !button) return;

                const pending = !!state?.required;
                const missed = !pending && !!state?.pending_since;
                const ack = state?.acknowledged_at
                    ? new Date(state.acknowledged_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                    : null;

                button.classList.remove('ring-2', 'ring-amber-300');

                if (pending) {
                    badge.innerText = 'Menunggu diaduk';
                    badge.className = 'shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700';
                    text.innerText = `Nutrisi baru masuk ${placeLabel}. Aduk dulu, lalu tekan tombol di bawah. Irigasi & dosing otomatis ditahan sampai dikonfirmasi.`;
                    button.classList.add('ring-2', 'ring-amber-300');
                    return;
                }

                if (missed) {
                    badge.innerText = 'Terlewat';
                    badge.className = 'shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-brandMuted';
                    text.innerText = 'Batas tunggu pengadukan sudah lewat, alat berjalan otomatis lagi. Tekan tombol bila pengadukan baru selesai.';
                    return;
                }

                badge.innerText = 'Siap';
                badge.className = 'shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-brandGreen';
                text.innerText = ack
                    ? `Terakhir dikonfirmasi pukul ${ack}. Alat boleh berjalan otomatis.`
                    : 'Belum ada nutrisi baru. Alat boleh berjalan otomatis.';
            }

            /**
             * Kirim konfirmasi "Pengadukan Selesai" agar ESP32 berhenti menahan alat.
             */
            async function confirmMixingDone(prefix) {
                const placeLabel = prefix === 'coco' ? 'toren' : 'tandon';
                const config = prefix === 'coco' ? COCOPEAT : HYDRO;

                const result = await Swal.fire({
                    title: `Pengadukan ${placeLabel[0].toUpperCase()}${placeLabel.slice(1)} Selesai?`,
                    text: `Konfirmasi ini membuka kembali irigasi & dosing otomatis untuk ${placeLabel}.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#2E6C31',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Sudah Diaduk',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { popup: 'rounded-2xl' }
                });

                if (!result.isConfirmed) return;

                try {
                    const data = await hydroPost(config.mixingUrl, {});
                    config.mixing = {
                        required: false,
                        pending_since: null,
                        acknowledged_at: data.mixing?.acknowledged_at ?? null,
                    };
                    renderMixingState(prefix, config.mixing, placeLabel);
                    showToast(`Pengadukan ${placeLabel} dikonfirmasi. Alat kembali berjalan otomatis.`, 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function markHydroMixed() {
                return confirmMixingDone('hydro');
            }

            function markCocopeatMixed() {
                return confirmMixingDone('coco');
            }

            document.addEventListener('DOMContentLoaded', () => {
                renderMixingState('hydro', HYDRO.mixing, 'tandon');
                renderMixingState('coco', COCOPEAT.mixing, 'toren');
            });

            // ===== Alur kerja bertahap: stepper + banner "Sekarang" =====
            // Urutan: 1 Alat -> 2 Tanaman -> 3 Parameter -> 4 Aktuator.
            // Tujuan: pengguna hanya melihat satu langkah aktif + satu tombol.
            const FLOW_META = [
                { n: 1, label: 'Alat' },
                { n: 2, label: 'Tanaman' },
                { n: 3, label: 'Parameter' },
                { n: 4, label: 'Aktuator' },
            ];
            let flowActiveStep = 1;

            function flowTabKey() {
                const el = document.getElementById('active-tab');
                return (el && el.value === 'cocopeat') ? 'cocopeat' : 'hidroponik';
            }

            /** Parameter dianggap siap bila pernah disimpan, atau sesi alat sudah dimulai. */
            function flowParamSaved(tabKey) {
                try {
                    if (localStorage.getItem(`hortisync.flow.param.${tabKey}`) === '1') return true;
                } catch (e) { /* localStorage bisa diblokir */ }
                const cfg = tabKey === 'cocopeat' ? COCOPEAT : HYDRO;
                return !!cfg.started;
            }

            function flowMarkParamSaved(tabKey) {
                try { localStorage.setItem(`hortisync.flow.param.${tabKey}`, '1'); } catch (e) { /* abaikan */ }
            }

            function flowData() {
                const tabKey = flowTabKey();
                const coco = tabKey === 'cocopeat';
                const cfg = coco ? COCOPEAT : HYDRO;
                return {
                    tabKey,
                    coco,
                    running: !!cfg.running,
                    online: !!cfg.online,
                    plantKey: cfg.plant || '',
                    plantLabel: (cfg.plants && cfg.plants[cfg.plant] && cfg.plants[cfg.plant].label) || '-',
                    mixing: !!(cfg.mixing && cfg.mixing.required),
                    paramSaved: flowParamSaved(tabKey),
                    mode: cfg.mode,
                };
            }

            function renderControlFlow() {
                const wrap = document.getElementById('flow-steps');
                if (!wrap) return;

                const d = flowData();
                const done = { 1: d.running, 2: !!d.plantKey, 3: d.paramSaved, 4: d.running && d.paramSaved };
                flowActiveStep = !done[1] ? 1 : (!done[2] ? 2 : (!done[3] ? 3 : 4));

                const stepInput = document.getElementById('active-step');
                const currentStep = parseInt((stepInput && stepInput.value) || '1', 10) || 1;

                wrap.innerHTML = FLOW_META.map((m, i) => {
                    const isDone = done[m.n];
                    const isActive = m.n === currentStep;
                    const isLocked = m.n > 1 && !d.online;
                    const chip = isLocked
                        ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'
                        : (isDone
                            ? 'bg-green-50 text-green-700 border-green-300'
                            : (isActive ? 'bg-white text-brandText border-brandGreen shadow-sm' : 'bg-brandBg text-brandMuted border-brandBorder'));
                    const badge = isLocked
                        ? 'bg-gray-200 text-gray-400'
                        : ((isDone || isActive) ? 'bg-brandGreen text-white' : 'bg-gray-200 text-brandMuted');
                    const mark = isLocked ? '&#128274;' : (isDone ? '&#10003;' : m.n);
                    const arrow = i < FLOW_META.length - 1
                        ? '<span class="text-brandMuted/60 text-[10px] shrink-0">&#8594;</span>'
                        : '';
                    return `<button type="button" onclick="flowGo(${m.n})"
                        class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold whitespace-nowrap transition ${chip}">
                        <span class="w-4 h-4 rounded-full grid place-items-center text-[9px] font-bold ${badge}">${mark}</span>
                        ${m.label}
                    </button>${arrow}`;
                }).join('');

                let msg;
                let cta;
                const tempat = d.coco ? 'Toren' : 'Tandon';
                if (!d.online) {
                    msg = 'Langkah 1 — Perangkat offline. Sambungkan alat dulu; langkah 2–4 masih terkunci.';
                    cta = 'Buka Langkah 1';
                } else if (!d.running) {
                    msg = 'Langkah 1 — Nyalakan alat dan pilih mode operasi dulu.';
                    cta = 'Buka Langkah 1';
                } else if (d.mixing) {
                    msg = `Langkah 4 — ${tempat} baru diisi nutrisi. Aduk dulu, lalu tekan "Pengadukan Selesai".`;
                    cta = 'Buka Pengadukan';
                } else if (!d.plantKey) {
                    msg = 'Langkah 2 — Pilih tanaman yang sedang dibudidayakan.';
                    cta = 'Pilih Tanaman';
                } else if (!d.paramSaved) {
                    msg = 'Langkah 3 — Simpan setpoint, durasi, dan jadwal.';
                    cta = 'Isi Parameter';
                } else if (d.mode === 'auto') {
                    msg = `Semua langkah selesai — alat berjalan otomatis untuk ${d.plantLabel}.`;
                    cta = 'Buka Aktuator';
                } else {
                    msg = `Semua langkah selesai — mode manual aktif (${d.plantLabel}).`;
                    cta = 'Buka Aktuator';
                }

                const text = document.getElementById('flow-banner-text');
                const btn = document.getElementById('flow-banner-btn');
                if (text) text.textContent = msg;
                if (btn) btn.textContent = cta;
            }

            function flowScrollTo(id) {
                const el = document.getElementById(id);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            /**
             * Pindah langkah wizard. Langkah 2–4 terkunci selama perangkat offline,
             * karena tanpa data perangkat setelan tidak bisa diverifikasi.
             */
            function flowGo(step) {
                const d = flowData();
                if (step > 1 && !d.online) {
                    showToast('Perangkat offline — sambungkan alat dulu sebelum mengisi langkah ini.', 'info');
                    step = 1;
                }
                window.dispatchEvent(new CustomEvent('flow-step', { detail: { step } }));
                renderControlFlow();

                const target = step === 1 ? (d.coco ? 'step-coco-alat' : 'step-hydro-alat')
                    : step === 2 ? (d.coco ? 'step-coco-tanaman' : 'step-hydro-tanaman')
                    : step === 3 ? (d.coco ? 'card-coco-nutrisi' : 'card-hydro-params')
                    : (d.coco ? 'card-coco-mixing' : 'card-hydro-mixing');
                setTimeout(() => flowScrollTo(target), 80);
            }

            function flowPrev() {
                const el = document.getElementById('active-step');
                const cur = parseInt((el && el.value) || '1', 10) || 1;
                flowGo(Math.max(1, cur - 1));
            }

            function flowGoActive() { flowGo(flowActiveStep); }

            /** Simpan varietas tanaman hidroponik dari Langkah 2. */
            async function saveHydroPlant() {
                const sel = document.getElementById('hydro-plant-select');
                if (!sel) return;
                try {
                    const data = await hydroPost(HYDRO.settingsUrl, { plant_type: sel.value });
                    HYDRO.plant = (data.setting && data.setting.plant_type) || sel.value;
                    const active = document.getElementById('hydro-plant-active');
                    if (active) active.textContent = HYDRO.plants[HYDRO.plant]?.label ?? sel.value;
                    renderControlFlow();
                    showToast('Varietas tanaman tersimpan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            /** Simpan varietas tanaman cocopeat dari Langkah 2. */
            async function saveCocoPlant() {
                const sel = document.getElementById('coco-plant-pick');
                if (!sel) return;
                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, { plant_variety: sel.value });
                    COCOPEAT.plant = (data.setting && data.setting.plant_variety) || sel.value;
                    const active = document.getElementById('coco-plant-active');
                    if (active) active.textContent = COCOPEAT.plants[COCOPEAT.plant]?.label ?? sel.value;
                    renderControlFlow();
                    showToast('Varietas tanaman tersimpan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            /** Klik tombol apa pun di kartu parameter = parameter sudah disentuh/disimpan. */
            function flowBindParamCards() {
                [
                    ['card-hydro-params', 'hidroponik'],
                    ['card-hydro-schedule', 'hidroponik'],
                    ['card-coco-nutrisi', 'cocopeat'],
                    ['card-coco-threshold', 'cocopeat'],
                    ['card-coco-schedule', 'cocopeat'],
                ].forEach(([id, tabKey]) => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    el.addEventListener('click', (ev) => {
                        if (!ev.target.closest('button')) return;
                        flowMarkParamSaved(tabKey);
                        renderControlFlow();
                    }, true);
                });
            }

            document.addEventListener('DOMContentLoaded', () => {
                renderControlFlow();
                flowBindParamCards();
                setInterval(renderControlFlow, 2000);
            });

            /**
             * Tampilkan status koneksi perangkat: "online" berarti data sensor
             * masih masuk dalam 2 menit terakhir (bukan berarti sesi web aktif).
             */
            /**
             * Tampilkan status valve irigasi cocopeat: terbuka (air mengalir)
             * atau tertutup. Dasar nilainya state perangkat bila data masih
             * segar, selain itu perintah terakhir dari web.
             */
            function renderCocopeatValve(open) {
                const el = document.getElementById('coco-valve-text');
                if (!el) return;

                el.innerText = open ? 'Terbuka (air mengalir)' : 'Tertutup';
                el.className = `text-xs font-bold mt-0.5 ${open ? 'text-brandGreen' : 'text-brandMuted'}`;
            }

            function renderDeviceOnline(prefix, online) {
                const el = document.getElementById(`${prefix}-online-text`);
                if (!el) return;

                el.innerText = online ? 'Perangkat: online (data masuk)' : 'Perangkat: offline';
                el.className = `text-[10px] font-semibold mt-1 ${online ? 'text-brandGreen' : 'text-brandMuted'}`;
            }

            async function refreshDeviceOnline() {
                try {
                    const [hydro, coco] = await Promise.all([
                        fetch(HYDRO.statusUrl, { headers: { Accept: 'application/json' } }).then(r => r.json()),
                        fetch(COCOPEAT.statusUrl, { headers: { Accept: 'application/json' } }).then(r => r.json()),
                    ]);

                    HYDRO.online = !!hydro.device_online;
                    COCOPEAT.online = !!coco.device_online;

                    renderDeviceOnline('hydro', HYDRO.online);
                    renderDeviceOnline('coco', COCOPEAT.online);

                    // Status valve mengikuti kondisi nyata perangkat bila data masih segar.
                    if (coco.latest && typeof coco.latest.pompa_aktif !== 'undefined') {
                        renderCocopeatValve(!!coco.latest.pompa_aktif);
                    }
                } catch (e) {
                    // Abaikan: koneksi sedang sibuk atau offline sebentar.
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                renderDeviceOnline('hydro', HYDRO.online);
                renderDeviceOnline('coco', COCOPEAT.online);
                refreshDeviceOnline();
                setInterval(refreshDeviceOnline, 15000);
            });

            function toggleSchedule(prefix) {
                const enabled = document.getElementById(`${prefix}-schedule-enabled`)?.checked;
                const fields = document.getElementById(`${prefix}-schedule-fields`);
                if (!fields) return;
                fields.classList.toggle('opacity-50', !enabled);
                fields.classList.toggle('pointer-events-none', !enabled);
            }

            function toggleScheduleType(prefix) {
                const type = document.getElementById(`${prefix}-schedule-type`)?.value;
                document.getElementById(`${prefix}-interval-wrap`)?.classList.toggle('hidden', type !== 'interval');
                document.getElementById(`${prefix}-times-wrap`)?.classList.toggle('hidden', type !== 'times');
            }

            function addScheduleTime(containerId, value = '') {
                const container = document.getElementById(containerId);
                if (!container) return;

                const row = document.createElement('div');
                row.className = 'flex gap-2';

                const input = document.createElement('input');
                input.type = 'time';
                input.value = value;
                input.className = 'flex-1 px-2.5 py-2 bg-white border border-brandBorder rounded-lg text-xs font-medium text-brandText focus:outline-none focus:border-brandGreen';

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'px-2.5 rounded-lg border border-red-200 text-brandAlert bg-red-50 hover:bg-red-100 transition';
                button.setAttribute('aria-label', 'Hapus jam');
                button.innerHTML = '<i class="fa-solid fa-xmark"></i>';
                button.addEventListener('click', () => removeScheduleTime(button));

                row.append(input, button);
                container.append(row);
            }

            function removeScheduleTime(button) {
                button.closest('div')?.remove();
            }

            function collectSchedule(prefix) {
                const enabledEl = document.getElementById(`${prefix}-schedule-enabled`);
                const typeEl = document.getElementById(`${prefix}-schedule-type`);
                const intervalEl = document.getElementById(`${prefix}-schedule-interval`);
                const unitEl = document.getElementById(`${prefix}-schedule-unit`);
                const doseEl = document.getElementById(`${prefix}-schedule-dose`);
                const intervalValue = parseInt(intervalEl?.value, 10);
                const unit = unitEl?.value ?? 'minutes';
                const times = Array.from(document.querySelectorAll(`#${prefix}-times-list input[type="time"]`))
                    .map(input => input.value)
                    .filter(Boolean);

                return {
                    schedule_enabled: !!enabledEl?.checked,
                    schedule_type: typeEl?.value ?? 'interval',
                    schedule_interval_minutes: Number.isFinite(intervalValue)
                        ? (unit === 'hours' ? intervalValue * 60 : intervalValue)
                        : null,
                    schedule_start_time: document.getElementById(`${prefix}-schedule-start`)?.value || null,
                    schedule_end_time: document.getElementById(`${prefix}-schedule-end`)?.value || null,
                    schedule_times: times,
                    schedule_duration_seconds: parseInt(doseEl?.value, 10),
                };
            }

            function validateSchedule(schedule) {
                if (!schedule.schedule_enabled) {
                    return true;
                }

                if (schedule.schedule_type === 'interval' && (!schedule.schedule_interval_minutes || schedule.schedule_interval_minutes < 1)) {
                    showToast('Isi interval jadwal (menit/jam) terlebih dahulu.', 'info');
                    return false;
                }

                if (schedule.schedule_type === 'times' && schedule.schedule_times.length === 0) {
                    showToast('Tambahkan minimal satu jam jadwal.', 'info');
                    return false;
                }

                if (!Number.isFinite(schedule.schedule_duration_seconds) || schedule.schedule_duration_seconds < 1) {
                    showToast('Isi durasi pompa per jadwal dengan benar.', 'info');
                    return false;
                }

                return true;
            }

            function fillScheduleForm(prefix, setting) {
                const enabled = document.getElementById(`${prefix}-schedule-enabled`);
                if (!enabled || !setting) return;
                enabled.checked = !!setting.schedule_enabled;
                document.getElementById(`${prefix}-schedule-type`).value = setting.schedule_type || 'interval';

                const minutes = parseInt(setting.schedule_interval_minutes ?? 60, 10) || 60;
                const useHours = minutes >= 60 && minutes % 60 === 0;
                document.getElementById(`${prefix}-schedule-unit`).value = useHours ? 'hours' : 'minutes';
                document.getElementById(`${prefix}-schedule-interval`).value = useHours ? minutes / 60 : minutes;
                document.getElementById(`${prefix}-schedule-dose`).value = setting.schedule_duration_seconds ?? 3;

                const startTime = document.getElementById(`${prefix}-schedule-start`);
                const endTime = document.getElementById(`${prefix}-schedule-end`);
                if (startTime) startTime.value = setting.schedule_start_time ?? '';
                if (endTime) endTime.value = setting.schedule_end_time ?? '';

                const list = document.getElementById(`${prefix}-times-list`);
                if (list) {
                    list.innerHTML = '';
                    (setting.schedule_times || []).forEach(time => addScheduleTime(`${prefix}-times-list`, time));
                }

                toggleSchedule(prefix);
                toggleScheduleType(prefix);
            }


            function showToast(message, type = 'success') {
                if (typeof Swal === 'undefined') {
                    console.log(message);
                    return;
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: type === 'success' ? 'success' : 'info',
                    title: message,
                    showConfirmButton: false,
                    timer: 3200,
                    timerProgressBar: true,
                    customClass: { popup: 'rounded-2xl shadow-lg' },
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    },
                });
            }

            async function setCocopeatMode(mode) {
                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, { mode });
                    COCOPEAT.mode = data.setting.mode;
                    COCOPEAT.pump = data.setting.pump_manual_state;
                    COCOPEAT.running = data.setting.is_running;
                    renderCocopeatMode();
                    showToast(
                        mode === 'manual'
                            ? 'Mode Manual aktif. Pompa dapat dikendalikan lewat tombol ON/OFF.'
                            : 'Mode Otomatis aktif. Pompa mengikuti jadwal dan threshold.',
                        'success'
                    );
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            async function setCocopeatPump(state) {
                if (COCOPEAT.mode !== 'manual') {
                    showToast('Buka/tutup valve hanya bisa pada mode Manual.', 'info');
                    return;
                }

                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, { pump_manual_state: state });
                    COCOPEAT.pump = data.setting.pump_manual_state;
                    renderCocopeatMode();
                    showToast(`Perintah valve dikirim: ${state === 'on' ? 'BUKA' : 'TUTUP'}. ESP32 menerapkan pada polling berikutnya.`, 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function renderCocopeatMode() {
                const manual = COCOPEAT.mode === 'manual';
                const modeText = document.getElementById('coco-mode-text');
                if (!modeText) return;

                modeText.innerText = manual ? 'Manual (Web Override)' : 'Otomatis (Jadwal & Threshold)';
                document.getElementById('coco-btn-auto').className = `flex-1 py-1.5 text-xs font-semibold rounded-lg border transition ${manual ? 'bg-white text-brandMuted border-brandBorder' : 'bg-brandGreen text-white border-brandGreen'}`;
                document.getElementById('coco-btn-manual').className = `flex-1 py-1.5 text-xs font-semibold rounded-lg border transition ${manual ? 'bg-brandGreen text-white border-brandGreen' : 'bg-white text-brandMuted border-brandBorder'}`;

                const pumpCard = document.getElementById('card-coco-pump');
                pumpCard.classList.toggle('opacity-50', !manual || !COCOPEAT.running);
                pumpCard.querySelectorAll('button').forEach(button => button.disabled = !manual || !COCOPEAT.running);

                // Dosing nutrisi ke toren: hanya saat manual dan alat menyala.
                // Parameter nutrisi (card-coco-nutrisi) TIDAK dikunci karena hanya pengaturan.
                ['card-coco-dose'].forEach(id => {
                    const card = document.getElementById(id);
                    if (!card) return;
                    const locked = !manual || !COCOPEAT.running;
                    card.classList.toggle('opacity-50', locked);
                    card.querySelectorAll('input, button').forEach(el => el.disabled = locked);
                });

                const pumpText = document.getElementById('coco-valve-text');
                if (pumpText) {
                    renderCocopeatValve(COCOPEAT.pump === 'on');
                }

                const plantText = document.getElementById('coco-plant-text');
                if (plantText) {
                    plantText.innerText = COCOPEAT.plants[COCOPEAT.plant]?.label ?? 'Cabai Rawit';
                }

                // Status alat & sinkronisasi dengan Alpine (tombol popup / Hentikan Alat).
                document.getElementById('coco-run-text').innerText = COCOPEAT.running
                    ? 'Alat Sedang Jalan'
                    : (COCOPEAT.started ? 'Alat Berhenti (sesi tersimpan)' : 'Alat Belum Dinyalakan');
                document.getElementById('coco-run-text').className = COCOPEAT.running ? 'text-brandGreen' : 'text-brandMuted';
                document.getElementById('coco-run-dot').className = `w-2 h-2 rounded-full ${COCOPEAT.running ? 'bg-green-500 animate-pulse' : 'bg-gray-400'}`;
                window.dispatchEvent(new CustomEvent('coco-state', { detail: { running: COCOPEAT.running } }));
                window.dispatchEvent(new CustomEvent('coco-started', { detail: { started: COCOPEAT.started } }));

                // Catatan: jadwal & threshold sengaja tidak dikunci oleh mode maupun
                // status alat, karena keduanya hanya pengaturan (bukan aktuasi).
            }

            function renderCocopeatPlantPreview(plantKey) {
                const preset = COCOPEAT.plants[plantKey];
                if (!preset) return;

                const name = document.getElementById('coco-plant-name');
                const latin = document.getElementById('coco-plant-latin');
                const description = document.getElementById('coco-plant-description');
                if (name) name.innerText = preset.label;
                if (latin) latin.innerText = preset.latin || '';
                if (description) description.innerText = preset.description || '';

                const image = document.getElementById('coco-plant-image');
                const placeholder = document.getElementById('coco-plant-placeholder');
                if (image && placeholder) {
                    if (preset.image_url) {
                        image.src = preset.image_url;
                        image.classList.remove('hidden');
                        placeholder.classList.add('hidden');
                    } else {
                        image.removeAttribute('src');
                        image.classList.add('hidden');
                        placeholder.classList.remove('hidden');
                    }
                }
            }

            function applyCocopeatPreset(plantKey) {
                const preset = COCOPEAT.plants[plantKey];
                if (!preset) return;

                const select = document.getElementById('coco-plant-select');
                if (select && select.value !== plantKey) {
                    select.value = plantKey;
                }

                const humidity = document.getElementById('cocopop-threshold-hum');
                const temperature = document.getElementById('cocopop-threshold-temp');
                if (humidity && preset.threshold_humidity !== null) humidity.value = preset.threshold_humidity;
                if (temperature && preset.threshold_temperature !== null) temperature.value = preset.threshold_temperature;

                renderCocopeatPlantPreview(plantKey);
            }

            async function saveCocopeatSchedule() {
                const schedule = collectSchedule('coco');
                if (!validateSchedule(schedule)) {
                    return;
                }

                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, schedule);
                    syncCocopeatForms(data.setting, data.schedule_summary);
                    showToast(`Jadwal penyiraman cocopeat disimpan: ${data.schedule_summary}.`, 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            async function saveCocopeatThreshold() {
                const humidity = parseInt(document.getElementById('coco-threshold-hum').value, 10);
                const temperature = parseInt(document.getElementById('coco-threshold-temp').value, 10);

                if (!Number.isFinite(humidity) || !Number.isFinite(temperature)) {
                    showToast('Lengkapi nilai threshold kelembapan dan suhu.', 'info');
                    return;
                }

                try {
                    await hydroPost(COCOPEAT.settingsUrl, { threshold_humidity: humidity, threshold_temperature: temperature }).then((data) => syncCocopeatForms(data.setting));
                    showToast('Threshold disimpan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            async function saveCocopeatNutrient() {
                const setpoint = parseInt(document.getElementById('coco-setpoint').value, 10);
                const hysteresis = parseInt(document.getElementById('coco-hysteresis').value, 10);
                const duration = parseInt(document.getElementById('coco-dose-auto').value, 10);

                if (![setpoint, hysteresis, duration].every(value => Number.isFinite(value))) {
                    showToast('Lengkapi setpoint, histeresis, dan durasi injeksi.', 'info');
                    return;
                }

                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, {
                        setpoint_ppm: setpoint,
                        hysteresis_ppm: hysteresis,
                        dose_duration_seconds: duration,
                    });
                    syncCocopeatForms(data.setting);
                    showToast(
                        `Parameter nutrisi disimpan. TDS < ${setpoint - hysteresis} PPM → injeksi ${duration} detik.`,
                        'success'
                    );
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function triggerCocopeatDose() {
                const pump = document.querySelector('input[name="coco-nutrient-pump"]:checked')?.value ?? 'A';
                const duration = parseInt(document.getElementById('coco-dose-duration').value, 10);
                const label = pump === 'AB' ? 'Pump A + B' : `Pump ${pump}`;

                Swal.fire({
                    title: 'Suntik Nutrisi ke Toren?',
                    text: `${label} akan menyuntik nutrisi pekat selama ${duration} detik.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#2E6C31',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Jalankan!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { popup: 'rounded-2xl' }
                }).then(async (result) => {
                    if (!result.isConfirmed) return;
                    try {
                        await hydroPost(COCOPEAT.doseUrl, { pump, duration_seconds: duration });
                        showToast('Perintah dosing nutrisi dikirim. Menunggu ESP32.', 'success');
                    } catch (e) {
                        showToast(e.message, 'info');
                    }
                });
            }

            async function resumeCocopeatAuto() {
                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, { mode: 'auto' });
                    COCOPEAT.mode = data.setting.mode;
                    COCOPEAT.pump = data.setting.pump_manual_state;
                    COCOPEAT.running = data.setting.is_running;
                    syncCocopeatForms(data.setting, data.schedule_summary);
                    renderCocopeatMode();
                    showToast('Mode Otomatis aktif. Jadwal dan threshold tersimpan digunakan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            async function stopCocopeatDevice() {
                const result = await Swal.fire({
                    title: 'Hentikan Alat Cocopeat?',
                    text: 'Alat berhenti tanpa panen. Pengaturan dan varietas tetap tersimpan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Hentikan',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { popup: 'rounded-2xl' }
                });

                if (!result.isConfirmed) return;

                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, { is_running: false });
                    COCOPEAT.mode = data.setting.mode;
                    COCOPEAT.pump = data.setting.pump_manual_state;
                    COCOPEAT.running = data.setting.is_running;
                    COCOPEAT.started = data.setting.started_at !== null;
                    renderCocopeatMode();
                    showToast('Alat berhenti. Sesi tanam tetap tersimpan.', 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            /**
             * Nyalakan alat cocopeat. Sesi lama dilanjutkan tanpa memilih varietas lagi.
             * Setelah panen, sesi baru wajib memilih varietas.
             */
            async function startCocopeatDevice(plant = null) {
                const isNewSession = !COCOPEAT.started;
                const selectedPlant = plant;

                if (isNewSession && !selectedPlant) {
                    showToast('Pilih varietas terlebih dahulu sebelum menyalakan alat.', 'info');
                    return false;
                }

                try {
                    const payload = { is_running: true };
                    if (isNewSession) {
                        payload.plant_variety = selectedPlant;
                    }

                    const data = await hydroPost(COCOPEAT.settingsUrl, payload);
                    COCOPEAT.mode = data.setting.mode;
                    COCOPEAT.plant = data.setting.plant_variety;
                    COCOPEAT.pump = data.setting.pump_manual_state;
                    COCOPEAT.running = data.setting.is_running;
                    COCOPEAT.started = data.setting.started_at !== null;
                    syncCocopeatForms(data.setting, data.schedule_summary);
                    if (isNewSession) {
                        applyCocopeatPreset(COCOPEAT.plant);
                    }
                    renderCocopeatMode();

                    const label = COCOPEAT.plants[COCOPEAT.plant]?.label ?? data.plant_label ?? 'tanaman';
                    showToast(isNewSession
                        ? `Alat cocopeat menyala untuk ${label}. Pilih mode Otomatis atau Manual untuk melanjutkan.`
                        : `Alat cocopeat menyala kembali untuk ${label}. Mode ${COCOPEAT.mode === 'auto' ? 'Otomatis' : 'Manual'} dilanjutkan.`, 'success');
                    return true;
                } catch (e) {
                    showToast(e.message, 'info');
                    return false;
                }
            }

            function localDateInputValue() {
                const today = new Date();
                return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
            }

            async function promptHarvest(label, running) {
                const statusText = 'Panen akan menghentikan alat dan mereset sesi tanam. Data panen disimpan di Catatan & Panen.';

                const result = await Swal.fire({
                    title: 'Catat Panen & Reset Sesi?',
                    html: `
                        <p style="font-size:0.875rem;color:#4B5563;line-height:1.5;">${label} — ${statusText}</p>
                        <div style="text-align:left;margin-top:1rem;">
                            <label for="harvest-date" style="display:block;font-size:0.75rem;font-weight:600;color:#4B5563;margin-bottom:0.25rem;">Tanggal panen</label>
                            <input id="harvest-date" type="date" value="${localDateInputValue()}" class="swal2-input" style="margin:0;width:100%;box-sizing:border-box;">
                            <label for="harvest-note" style="display:block;font-size:0.75rem;font-weight:600;color:#4B5563;margin-top:0.75rem;margin-bottom:0.25rem;">Catatan panen (opsional)</label>
                            <textarea id="harvest-note" rows="3" placeholder="Misal: hasil panen 1,2 kg, kondisi tanaman sehat..." class="swal2-textarea" style="margin:0;width:100%;box-sizing:border-box;"></textarea>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#2E6C31',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Catat Panen',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { popup: 'rounded-2xl' },
                    preConfirm: () => {
                        const date = document.getElementById('harvest-date')?.value;
                        if (!date) {
                            Swal.showValidationMessage('Tanggal panen wajib diisi.');
                            return false;
                        }
                        return {
                            harvested_at: date,
                            notes: (document.getElementById('harvest-note')?.value || '').trim(),
                        };
                    },
                });

                return result.isConfirmed ? result.value : null;
            }

            async function harvestDevice(type, label) {
                const isHydro = type === 'hidroponik';
                const payload = await promptHarvest(label, isHydro ? HYDRO.running : COCOPEAT.running);
                if (!payload) return;

                try {
                    const url = isHydro ? HYDRO.harvestUrl : COCOPEAT.harvestUrl;
                    const data = await hydroPost(url, { type, ...payload });

                    if (isHydro) {
                        HYDRO.mode = data.setting.mode;
                        HYDRO.running = data.setting.is_running;
                        HYDRO.started = data.setting.started_at !== null;
                        renderHydroMode();
                    } else {
                        COCOPEAT.mode = data.setting.mode;
                        COCOPEAT.pump = data.setting.pump_manual_state;
                        COCOPEAT.running = data.setting.is_running;
                        COCOPEAT.started = data.setting.started_at !== null;
                        renderCocopeatMode();
                    }

                    showToast(`Panen ${label} dicatat. Sesi tanam direset.`, 'success');
                } catch (e) {
                    showToast(e.message, 'info');
                }
            }

            function harvestHydro() {
                const label = HYDRO.plants[HYDRO.plant]?.label ?? 'Pakcoy';
                return harvestDevice('hidroponik', label);
            }

            function harvestCocopeat() {
                const label = COCOPEAT.plants[COCOPEAT.plant]?.label ?? 'Media Cocopeat';
                return harvestDevice('cocopeat', label);
            }

            function syncCocopeatForms(setting, summary) {
                if (!setting) return;

                fillScheduleForm('coco', setting);
                fillScheduleForm('cocopop', setting);

                const hum = document.getElementById('coco-threshold-hum');
                const temp = document.getElementById('coco-threshold-temp');
                const popHum = document.getElementById('cocopop-threshold-hum');
                const popTemp = document.getElementById('cocopop-threshold-temp');
                if (hum) hum.value = setting.threshold_humidity;
                if (temp) temp.value = setting.threshold_temperature;
                if (popHum) popHum.value = setting.threshold_humidity;
                if (popTemp) popTemp.value = setting.threshold_temperature;

                ['coco-setpoint', 'coco-hysteresis', 'coco-dose-auto'].forEach((id, i) => {
                    const el = document.getElementById(id);
                    if (el) el.value = [setting.setpoint_ppm, setting.hysteresis_ppm, setting.dose_duration_seconds][i];
                });

                if (setting.plant_variety) {
                    COCOPEAT.plant = setting.plant_variety;
                    const plantSelect = document.getElementById('coco-plant-select');
                    if (plantSelect) plantSelect.value = setting.plant_variety;
                    renderCocopeatPlantPreview(setting.plant_variety);
                }

                const plantText = document.getElementById('coco-plant-text');
                if (plantText) {
                    plantText.innerText = COCOPEAT.plants[COCOPEAT.plant]?.label ?? 'Cabai Rawit';
                }

                if (summary !== undefined) {
                    ['coco-schedule-summary', 'coco-schedule-text'].forEach(id => {
                        const text = document.getElementById(id);
                        if (text) text.innerText = summary;
                    });
                }
            }

            async function saveCocopeatAutoConfig() {
                if (COCOPEAT.started && !COCOPEAT.running) {
                    showToast('Tekan Lanjutkan Sesi Kontrol terlebih dahulu untuk melanjutkan sesi tanam.', 'info');
                    return false;
                }

                const isStarting = !COCOPEAT.started;
                const schedule = collectSchedule('cocopop');
                if (!validateSchedule(schedule)) {
                    return false;
                }

                const plant = document.getElementById('coco-plant-select')?.value;
                const humidity = parseInt(document.getElementById('cocopop-threshold-hum').value, 10);
                const temperature = parseInt(document.getElementById('cocopop-threshold-temp').value, 10);
                if (!plant) {
                    showToast('Pilih varietas Media Cocopeat terlebih dahulu.', 'info');
                    return false;
                }
                if (!Number.isFinite(humidity) || !Number.isFinite(temperature)) {
                    showToast('Lengkapi threshold kelembapan dan suhu.', 'info');
                    return false;
                }

                try {
                    const data = await hydroPost(COCOPEAT.settingsUrl, {
                        mode: 'auto',
                        is_running: true,
                        plant_variety: plant,
                        ...schedule,
                        threshold_humidity: humidity,
                        threshold_temperature: temperature,
                    });

                    COCOPEAT.mode = data.setting.mode;
                    COCOPEAT.plant = data.setting.plant_variety;
                    COCOPEAT.pump = data.setting.pump_manual_state;
                    COCOPEAT.running = data.setting.is_running;
                    COCOPEAT.started = data.setting.started_at !== null;
                    syncCocopeatForms(data.setting, data.schedule_summary);
                    renderCocopeatMode();

                    const label = COCOPEAT.plants[COCOPEAT.plant]?.label ?? 'varietas';
                    showToast(isStarting
                        ? `Alat menyala. Mode Otomatis aktif untuk ${label}.`
                        : `Mode Otomatis aktif untuk ${label}.`, 'success');
                    return true;
                } catch (e) {
                    showToast(e.message, 'info');
                    return false;
                }
            }

            document.addEventListener('DOMContentLoaded', renderCocopeatMode);

        </script>
    </x-slot:scripts>
</x-brmp-layout>
