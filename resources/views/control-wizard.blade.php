<x-brmp-layout>
    <x-slot:title>Pusat Kontrol - HortiSync</x-slot:title>

    @php
        $plants = \App\Models\PlantVariety::options();

        $hydroData = [
            'online' => $hydroOnline,
            'running' => (bool) $setting->is_running,
            'started' => $setting->started_at !== null,
            'mode' => $setting->mode,
            'plant' => $setting->plant_type,
            'setpoint_ppm' => (int) $setting->setpoint_ppm,
            'hysteresis_ppm' => (int) $setting->hysteresis_ppm,
            'dose_duration_seconds' => (int) $setting->dose_duration_seconds,
            'schedule_enabled' => (bool) $setting->schedule_enabled,
            'schedule_type' => $setting->schedule_type ?: 'interval',
            'schedule_interval_minutes' => (int) ($setting->schedule_interval_minutes ?? 60),
            'schedule_start_time' => $setting->schedule_start_time,
            'schedule_end_time' => $setting->schedule_end_time,
            'schedule_times' => $setting->schedule_times ?? [],
            'schedule_duration_seconds' => (int) $setting->schedule_duration_seconds,
            'mixing_required' => $setting->mixingRequired(),
            'mixing_since' => $setting->mixing_pending_since?->toIso8601String(),
        ];

        $cocoData = [
            'online' => $cocoOnline,
            'running' => (bool) $cocopeat->is_running,
            'started' => $cocopeat->started_at !== null,
            'mode' => $cocopeat->mode,
            'plant' => $cocopeat->plant_variety,
            'pump_manual_state' => $cocopeat->pump_manual_state,
            'setpoint_ppm' => (int) $cocopeat->setpoint_ppm,
            'hysteresis_ppm' => (int) $cocopeat->hysteresis_ppm,
            'dose_duration_seconds' => (int) $cocopeat->dose_duration_seconds,
            'threshold_humidity' => (int) $cocopeat->threshold_humidity,
            'threshold_temperature' => (int) $cocopeat->threshold_temperature,
            'schedule_enabled' => (bool) $cocopeat->schedule_enabled,
            'schedule_type' => $cocopeat->schedule_type ?: 'times',
            'schedule_interval_minutes' => (int) ($cocopeat->schedule_interval_minutes ?? 60),
            'schedule_start_time' => $cocopeat->schedule_start_time,
            'schedule_end_time' => $cocopeat->schedule_end_time,
            'schedule_times' => $cocopeat->schedule_times ?? [],
            'schedule_duration_seconds' => (int) $cocopeat->schedule_duration_seconds,
            'mixing_required' => $cocopeat->mixingRequired(),
            'mixing_since' => $cocopeat->mixing_pending_since?->toIso8601String(),
            'valve_open' => $cocoValve,
        ];

        $wizardInit = [
            'hydro' => $hydroData,
            'coco' => $cocoData,
            'plants' => $plants,
            'routes' => [
                'hydroSettings' => route('hydroponic.settings'),
                'hydroDose' => route('hydroponic.dose'),
                'hydroMixing' => route('hydroponic.mixing-done'),
                'hydroStatus' => route('hydroponic.status'),
                'cocoSettings' => route('cocopeat.settings'),
                'cocoDose' => route('cocopeat.dose'),
                'cocoMixing' => route('cocopeat.mixing-done'),
                'cocoStatus' => route('cocopeat.status'),
                'advanced' => route('control.advanced'),
            ],
            'csrf' => csrf_token(),
        ];
    @endphp

    <div class="bg-[#f8fafc] -mx-4 md:-mx-6 px-4 md:px-6 pt-2 pb-6" id="wizard-root">
        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-brandText tracking-tight">Pusat Kontrol</h1>
                <p class="text-brandMuted text-xs mt-0.5">Atur alat, tanaman, parameter, lalu aktuator dalam empat langkah.</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="inline-flex p-0.5 rounded-xl bg-white border border-gray-200 shadow-sm">
                    <button type="button" data-tab="hidroponik" onclick="Wizard.setTab('hidroponik')"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition">Hidroponik DFT</button>
                    <button type="button" data-tab="cocopeat" onclick="Wizard.setTab('cocopeat')"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition">Irigasi Tetes Cocopeat</button>
                </div>
                <a href="{{ route('control.advanced') }}"
                    title="Halaman kontrol rinci (versi lama): panen, kontrol manual teknis, pengaturan penuh"
                    class="text-[11px] font-semibold text-brandMuted hover:text-brandGreen transition">Kontrol rinci ↗</a>
                <button type="button" id="btn-demo" onclick="Wizard.toggleDemo()"
                    class="px-2.5 py-1.5 rounded-lg border border-dashed border-gray-300 text-[11px] font-semibold text-brandMuted">Mode demo</button>
            </div>
        </div>

        <!-- Penanda mode demo -->
        <div id="demo-banner" class="hidden mb-4 rounded-xl bg-blue-50 px-4 py-2.5">
            <p class="text-[11px] font-medium text-blue-800">
                Mode demo aktif — status dan aksi disimulasikan untuk presentasi. Tidak ada perintah yang dikirim ke perangkat.
            </p>
        </div>
        <!-- Stepper -->
        <div class="bg-white rounded-2xl shadow-sm px-4 md:px-8 py-5 mb-4">
            <ol class="flex items-start justify-between gap-1" id="stepper"></ol>
        </div>

        <!-- ===== Langkah 1: Alat ===== -->
        <section id="panel-1" class="bg-white rounded-2xl shadow-sm p-5 md:p-7">
            <div id="gate-banner" class="hidden mb-4 rounded-xl bg-amber-50 px-4 py-3">
                <p class="text-[11px] font-medium text-amber-800">
                    Perangkat offline — langkah 2–4 terkunci sampai data sensor masuk (maks. 2 menit terakhir).
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Status perangkat</p>
                    <p id="st-online" class="mt-1 text-sm font-semibold text-brandText">—</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Sesi kontrol</p>
                    <p id="st-session" class="mt-1 text-sm font-semibold text-brandText">—</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Mode operasi</p>
                    <p id="st-mode" class="mt-1 text-sm font-semibold text-brandText">—</p>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap items-center gap-2">
                <button type="button" id="btn-session" onclick="Wizard.startSession()"
                    class="px-4 py-2 rounded-lg bg-brandGreen text-white text-xs font-semibold">Nyalakan Alat</button>
                <button type="button" id="btn-stop" onclick="Wizard.stopSession()"
                    class="px-4 py-2 rounded-lg border border-red-200 bg-red-50 text-brandAlert text-xs font-semibold">Hentikan Alat</button>
                <div class="inline-flex p-0.5 rounded-lg bg-brandBg">
                    <button type="button" data-mode="auto" onclick="Wizard.setMode('auto')"
                        class="px-3 py-1.5 rounded-md text-[11px] font-semibold">Otomatis</button>
                    <button type="button" data-mode="manual" onclick="Wizard.setMode('manual')"
                        class="px-3 py-1.5 rounded-md text-[11px] font-semibold">Manual</button>
                </div>
            </div>
        </section>

        <!-- ===== Langkah 2: Tanaman ===== -->
        <section id="panel-2" class="bg-white rounded-2xl shadow-sm p-5 md:p-7 hidden">
            <h2 class="text-sm font-semibold text-brandText">Pilih varietas tanaman</h2>
            <p class="text-[11px] text-brandMuted mt-0.5">Pilihan ini mengisi rekomendasi parameter di langkah berikutnya.</p>
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3" id="plant-grid">
                @foreach ($plants as $slug => $plant)
                    <button type="button" data-plant="{{ $slug }}" onclick="Wizard.selectPlant('{{ $slug }}')"
                        class="plant-card relative text-left rounded-xl p-3 bg-brandBg/60 transition">
                        <span class="check-badge absolute top-2 right-2 hidden w-4 h-4 rounded-full bg-brandGreen text-white grid place-items-center text-[9px]">✓</span>
                        <p class="text-xs font-semibold text-brandText pr-5">{{ $plant['label'] }}</p>
                        <p class="text-[10px] text-brandMuted mt-0.5">Target {{ $plant['setpoint_ppm'] ?? '—' }} ppm</p>
                    </button>
                @endforeach
            </div>
        </section>

        <!-- ===== Langkah 3: Parameter ===== -->
        <section id="panel-3" class="bg-white rounded-2xl shadow-sm p-5 md:p-7 hidden">
            <h2 class="text-sm font-semibold text-brandText">Parameter otomatis</h2>
            <p class="text-[11px] text-brandMuted mt-0.5">Nilai ini dipakai ESP32 untuk memutuskan kapan pompa dijalankan.</p>

            <div id="params-hydro" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Setpoint nutrisi (ppm)</span>
                    <input id="p-setpoint" type="number" min="100" max="3000"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Histeresis (± ppm)</span>
                    <input id="p-hysteresis" type="number" min="10" max="500"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Durasi pompa dosing (detik)</span>
                    <input id="p-duration" type="number" min="1" max="10"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
            </div>

            <div id="params-coco" class="mt-4 grid grid-cols-1 sm:grid-cols-4 gap-4 hidden">
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Ambang kelembapan (%)</span>
                    <input id="p-humidity" type="number" min="0" max="100"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Suhu maksimum (°C)</span>
                    <input id="p-temperature" type="number" min="0" max="100"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Histeresis (± ppm)</span>
                    <input id="p-hysteresis-coco" type="number" min="10" max="500"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
                <label class="block">
                    <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Durasi dosing (detik)</span>
                    <input id="p-duration-coco" type="number" min="1" max="10"
                        class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                </label>
            </div>

            <button type="button" onclick="Wizard.saveParams()"
                class="mt-5 px-4 py-2 rounded-lg bg-brandGreen text-white text-xs font-semibold">Simpan Parameter</button>
        </section>

        <!-- ===== Langkah 4: Aktuator ===== -->
        <section id="panel-4" class="hidden">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Kiri: penjadwalan otomatis -->
                <div class="bg-white rounded-2xl shadow-sm p-5 md:p-7">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-brandText" id="schedule-title">Jadwal otomatis</h2>
                            <p class="text-[11px] text-brandMuted mt-0.5">Jalankan pompa tanpa campur tangan manual.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input id="s-enabled" type="checkbox" class="sr-only peer" onchange="Wizard.markScheduleDirty()">
                            <span class="w-9 h-5 rounded-full bg-gray-200 peer-checked:bg-brandGreen transition relative">
                                <span class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white transition peer-checked:translate-x-4"></span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <label class="block">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Jenis jadwal</span>
                            <select id="s-type" onchange="Wizard.onScheduleTypeChange()"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                                <option value="interval">Interval</option>
                                <option value="times">Jam tertentu</option>
                            </select>
                        </label>
                        <label class="block" id="s-interval-wrap">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Interval (menit)</span>
                            <input id="s-interval" type="number" min="1" max="1440" oninput="Wizard.markScheduleDirty()"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                        </label>
                        <label class="block">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Jam mulai</span>
                            <input id="s-start" type="time" oninput="Wizard.markScheduleDirty()"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                        </label>
                        <label class="block">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Jam selesai</span>
                            <input id="s-end" type="time" oninput="Wizard.markScheduleDirty()"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                        </label>
                        <label class="block col-span-2" id="s-times-wrap">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Jam eksekusi (pisah koma, mis. 08:58, 11:58)</span>
                            <input id="s-times" type="text" placeholder="08:58, 11:58, 15:58" oninput="Wizard.markScheduleDirty()"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                        </label>
                        <label class="block">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Durasi aktif (detik)</span>
                            <input id="s-duration" type="number" min="1" max="300" oninput="Wizard.markScheduleDirty()"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                        </label>
                    </div>

                    <button type="button" onclick="Wizard.saveSchedule()"
                        class="mt-4 px-4 py-2 rounded-lg bg-brandGreen text-white text-xs font-semibold">Simpan Jadwal</button>
                </div>

                <!-- Kanan: aksi manual / override -->
                <div class="bg-white rounded-2xl shadow-sm p-5 md:p-7">
                    <h2 class="text-sm font-semibold text-brandText">Aksi manual</h2>
                    <p class="text-[11px] text-brandMuted mt-0.5">Perintah langsung ke ESP32, mengabaikan jadwal.</p>

                    <div id="manual-valve" class="mt-4 hidden">
                        <button type="button" id="btn-valve" onclick="Wizard.toggleValve()"
                            class="w-full px-4 py-2.5 rounded-lg bg-brandGreen text-white text-xs font-semibold">Buka Irigasi Manual</button>
                        <p class="text-[10px] text-brandMuted mt-1.5">Hanya berlaku pada mode manual.</p>
                    </div>

                    <div class="mt-4">
                        <label class="block">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-brandMuted">Durasi dosing (detik)</span>
                            <input id="m-duration" type="number" min="1" max="10"
                                class="mt-1 w-full rounded-lg bg-[#f8fafc] px-3 py-2 text-xs text-brandText focus:outline-none focus:ring-1 focus:ring-brandGreen">
                        </label>
                        <div class="mt-2.5 grid grid-cols-3 gap-2">
                            <button type="button" onclick="Wizard.dose('A')"
                                class="px-3 py-2 rounded-lg bg-brandBg text-brandText text-xs font-semibold">Pompa A</button>
                            <button type="button" onclick="Wizard.dose('B')"
                                class="px-3 py-2 rounded-lg bg-brandBg text-brandText text-xs font-semibold">Pompa B</button>
                            <button type="button" onclick="Wizard.dose('AB')"
                                class="px-3 py-2 rounded-lg bg-brandBg text-brandText text-xs font-semibold">A + B</button>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-gray-100">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-brandText" id="mixing-title">Pengadukan tandon</p>
                                <p class="text-[11px] text-brandMuted mt-0.5" id="mixing-text">Belum ada nutrisi baru.</p>
                            </div>
                            <span id="mixing-badge" class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-brandMuted">Siap</span>
                        </div>
                        <button type="button" id="btn-mixing" onclick="Wizard.confirmMixing()"
                            class="mt-3 w-full px-4 py-2 rounded-lg bg-brandGreen text-white text-xs font-semibold">Pengadukan Selesai</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Navigasi langkah: tombol saja, tanpa panel -->
        <div class="mt-5 flex flex-col sm:flex-row sm:items-center gap-2">
            <p id="footer-summary" class="text-[11px] text-brandMuted flex-1 min-w-0">—</p>
            <div class="flex items-center gap-2 sm:justify-end">
                <button type="button" id="btn-prev" onclick="Wizard.prev()"
                    class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-[11px] font-semibold text-brandMuted">← Sebelumnya</button>
                <button type="button" id="btn-next" onclick="Wizard.next()"
                    class="px-4 py-1.5 rounded-lg bg-brandGreen text-white text-[11px] font-semibold">Lanjut →</button>
            </div>
        </div>

        <!-- Toast ringan -->
        <div id="wizard-toast" class="fixed bottom-16 left-1/2 -translate-x-1/2 z-40 hidden">
            <p class="px-3.5 py-2 rounded-xl bg-brandText text-white text-[11px] font-medium shadow-lg"></p>
        </div>
    </div>

    <x-slot:scripts>
        <script>
            window.WIZARD_INIT = @js($wizardInit);
        </script>
        <script src="{{ asset('js/control-wizard.js') }}"></script>
    </x-slot:scripts>
</x-brmp-layout>

