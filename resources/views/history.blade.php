<x-brmp-layout>
    <x-slot:title>Monitor & Riwayat - HortiSync</x-slot:title>
    
    <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Monitor & Riwayat</h1>
            <p class="text-brandMuted mt-1 text-sm">Status alat &amp; sensor terkini, pembacaan sensor, dan riwayat dosing nutrisi dalam satu halaman.</p>
        </div>
        
        <!-- Action Buttons -->
        <form method="GET" action="{{ route('history') }}" class="flex flex-col sm:flex-row gap-2 sm:gap-3 w-full md:w-auto">
            <div class="relative flex-1 md:flex-none">
                <select name="type" onchange="this.form.submit()" class="w-full min-h-11 appearance-none pl-10 pr-8 py-2.5 bg-white border border-brandBorder text-brandText rounded-lg shadow-sm focus:outline-none focus:ring-1 focus:ring-brandGreen focus:border-brandGreen cursor-pointer text-base sm:text-sm font-medium transition">
                    <option value="">Semua Lahan</option>
                    <option value="hidroponik" {{ request('type') == 'hidroponik' ? 'selected' : '' }}>Hidroponik</option>
                    <option value="cocopeat" {{ request('type') == 'cocopeat' ? 'selected' : '' }}>Cocopeat</option>
                </select>
                <i class="fa-solid fa-filter text-brandMuted absolute left-3 top-1/2 transform -translate-y-1/2 text-sm"></i>
            </div>
            
            @if(Auth::user())
            <a href="{{ route('sensor.export') }}" class="flex-1 md:flex-none flex items-center justify-center gap-2 min-h-11 px-4 py-2 bg-brandGreen text-white rounded-lg shadow-sm hover:bg-brandGreen/90 transition text-sm font-medium">
                <i class="fa-solid fa-download"></i> Export
            </a>
            @endif
        </form>
    </div>

    @php($initialMonitor = request('type') === 'cocopeat' ? 'cocopeat' : 'hidroponik')

    <!-- STATUS ALAT & SENSOR (live, ringan) -->
    <div class="modern-card p-4 sm:p-5 mb-4" x-data="{ statusSensor: '{{ $initialMonitor }}' }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-semibold text-brandText">Status Alat &amp; Sensor</h2>
                <p class="text-[11px] text-brandMuted mt-0.5">Kondisi terkini sensor dan aktuator. Diperbarui otomatis setiap 10 detik tanpa memuat ulang tabel.</p>
            </div>
            <span id="mon-sensor-state" class="inline-flex px-2 py-0.5 rounded-full bg-gray-100 text-brandMuted border border-gray-200 text-[9px] font-bold">Menunggu data</span>
        </div>

        <div class="inline-flex p-0.5 rounded-lg bg-brandBg border border-brandBorder mb-3">
            <button type="button" @click="statusSensor = 'hidroponik'; setMonitorType('hidroponik')"
                :class="statusSensor === 'hidroponik' ? 'bg-brandGreen text-white shadow-sm' : 'text-brandMuted hover:text-brandText'"
                class="px-2.5 py-1 rounded-md text-[10px] font-semibold transition">Hidroponik</button>
            <button type="button" @click="statusSensor = 'cocopeat'; setMonitorType('cocopeat')"
                :class="statusSensor === 'cocopeat' ? 'bg-amber-500 text-white shadow-sm' : 'text-brandMuted hover:text-brandText'"
                class="px-2.5 py-1 rounded-md text-[10px] font-semibold transition">Cocopeat</button>
        </div>

        <div x-show="statusSensor === 'hidroponik'">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
                <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">TDS</p>
                    <p id="mon-hydro-tds" class="text-sm font-bold text-brandText mt-0.5">-- PPM</p>
                </div>
                <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Suhu Air</p>
                    <p id="mon-hydro-temp" class="text-sm font-bold text-brandText mt-0.5">-- °C</p>
                </div>
                <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Mode</p>
                    <p id="mon-hydro-mode" class="text-xs font-semibold text-brandText mt-0.5">-</p>
                </div>
                <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Target</p>
                    <p id="mon-hydro-setpoint" class="text-xs font-semibold text-brandText mt-0.5">-</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                <span id="mon-pump-a" class="px-2 py-1 rounded text-[10px] font-bold border bg-gray-100 text-brandMuted border-gray-200">Pump A: Standby</span>
                <span id="mon-pump-b" class="px-2 py-1 rounded text-[10px] font-bold border bg-gray-100 text-brandMuted border-gray-200">Pump B: Standby</span>
                <a href="{{ route('control') }}" class="ml-auto text-[10px] font-semibold text-brandGreen hover:underline">Pusat Kontrol</a>
            </div>
        </div>

        <div x-show="statusSensor === 'cocopeat'" x-cloak>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
                <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Kelembapan Tanah</p>
                    <p id="mon-coco-moisture" class="text-sm font-bold text-brandText mt-0.5">--%</p>
                </div>
                <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Suhu Tanah</p>
                    <p id="mon-coco-temp" class="text-sm font-bold text-brandText mt-0.5">--°C</p>
                </div>
                <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Mode</p>
                    <p id="mon-coco-mode" class="text-xs font-semibold text-brandText mt-0.5">-</p>
                </div>
                <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Pompa</p>
                    <p id="mon-coco-pump" class="text-xs font-semibold text-brandText mt-0.5">-</p>
                </div>
            </div>

            <div class="mt-2 rounded-lg bg-brandBg border border-brandBorder p-2.5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Jadwal Penyiraman</p>
                    <a href="{{ route('control') }}" class="text-[10px] font-semibold text-brandGreen hover:underline">Pusat Kontrol</a>
                </div>
                <p id="mon-coco-schedule" class="text-[11px] font-semibold text-brandText mt-0.5">-</p>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-brandBorder">
            <p class="text-[10px] text-brandMuted">Pembacaan terakhir: <span id="mon-last-read" class="font-semibold text-brandText">-</span></p>
        </div>
    </div>

    @php($showDosing = request('type') !== 'cocopeat')

    <div x-data="{ tab: 'sensor' }">
        <!-- Tab Selector -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
            <div class="flex p-1 bg-gray-200/50 rounded-xl border border-gray-200 max-w-fit">
                <button @click="tab = 'sensor'"
                    :class="tab === 'sensor' ? 'bg-white shadow-sm text-brandGreen font-semibold' : 'text-brandMuted hover:text-brandText'"
                    class="px-4 py-1.5 rounded-lg text-xs transition-all duration-200">
                    <i class="fa-solid fa-table-list mr-1"></i> Data Sensor
                    <span class="ml-1 px-1.5 py-0.5 rounded-full bg-brandBg text-[10px] font-bold text-brandMuted">{{ $sensors->total() }}</span>
                </button>
                @if($showDosing)
                <button @click="tab = 'dosing'"
                    :class="tab === 'dosing' ? 'bg-white shadow-sm text-brandGreen font-semibold' : 'text-brandMuted hover:text-brandText'"
                    class="px-4 py-1.5 rounded-lg text-xs transition-all duration-200">
                    <i class="fa-solid fa-flask mr-1"></i> Dosing Nutrisi
                    <span class="ml-1 px-1.5 py-0.5 rounded-full bg-brandBg text-[10px] font-bold text-brandMuted">{{ $dosingLogs->count() }}</span>
                </button>
                @endif
            </div>
            <p class="text-[11px] text-brandMuted">
                <span x-show="tab === 'sensor'">Menampilkan {{ $sensors->firstItem() ?? 0 }}-{{ $sensors->lastItem() ?? 0 }} dari {{ $sensors->total() }} pembacaan</span>
                @if($showDosing)
                <span x-show="tab === 'dosing'" x-cloak>Menampilkan {{ $dosingLogs->count() }} log dosing terbaru</span>
                @endif
            </p>
        </div>

        <!-- TAB: DATA SENSOR -->
        <div x-show="tab === 'sensor'" class="modern-card overflow-hidden">
            <!-- Tampilan mobile: kartu per pembacaan -->
            <div class="sm:hidden p-3 space-y-2">
                @forelse($sensors as $sensor)
                @php($isHydro = $sensor->type === 'hidroponik')
                <div class="rounded-lg border border-gray-100 bg-white px-3 py-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-[11px] text-brandMuted">
                            <span class="font-semibold text-brandText">{{ $sensor->created_at->format('d M Y') }}</span>
                            &middot; {{ $sensor->created_at->format('H:i') }}
                        </div>
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $isHydro ? 'bg-blue-50 text-brandBlue' : 'bg-orange-50 text-orange-600' }}">
                            <i class="fa-solid {{ $isHydro ? 'fa-water' : 'fa-seedling' }} text-[9px]"></i>
                            {{ $isHydro ? 'Hidroponik' : 'Cocopeat' }}
                        </span>
                    </div>
                    <dl class="grid grid-cols-4 gap-1.5 mt-2">
                        <div>
                            <dt class="text-[10px] uppercase tracking-wide text-brandMuted">Suhu</dt>
                            <dd class="text-xs font-semibold text-brandText whitespace-nowrap">
                                {{ $isHydro
                                    ? ($sensor->suhu_air !== null ? number_format($sensor->suhu_air, 1) . '°C' : '-')
                                    : ($sensor->suhu_tanah !== null ? number_format($sensor->suhu_tanah, 1) . '°C' : '-') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[10px] uppercase tracking-wide text-brandMuted">RH</dt>
                            <dd class="text-xs font-semibold text-brandText whitespace-nowrap">{{ $isHydro ? '-' : ($sensor->kelembapan_tanah !== null ? number_format($sensor->kelembapan_tanah, 0) . '%' : '-') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] uppercase tracking-wide text-brandMuted">pH</dt>
                            <dd class="text-xs font-semibold text-brandText">{{ $isHydro ? '-' : ($sensor->ph_tanah ?? '-') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] uppercase tracking-wide text-brandMuted">TDS</dt>
                            <dd class="text-xs font-semibold text-brandText">{{ $isHydro ? ($sensor->tds_ppm !== null ? (int) round($sensor->tds_ppm) : '-') : '-' }}</dd>
                        </div>
                    </dl>
                    @if($isHydro)
                    <div class="flex items-center gap-3 mt-1.5 text-[10px] font-semibold">
                        <span class="inline-flex items-center gap-1 {{ $sensor->dosing_a_aktif ? 'text-brandGreen' : 'text-brandMuted' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $sensor->dosing_a_aktif ? 'bg-brandGreen' : 'bg-gray-300' }}"></span>Pump A {{ $sensor->dosing_a_aktif ? 'aktif' : 'mati' }}
                        </span>
                        <span class="inline-flex items-center gap-1 {{ $sensor->dosing_b_aktif ? 'text-brandGreen' : 'text-brandMuted' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $sensor->dosing_b_aktif ? 'bg-brandGreen' : 'bg-gray-300' }}"></span>Pump B {{ $sensor->dosing_b_aktif ? 'aktif' : 'mati' }}
                        </span>
                    </div>
                    @endif
                </div>
                @empty
                <p class="py-6 text-center text-xs text-brandMuted">
                    <i class="fa-solid fa-database mr-1"></i> Belum ada data sensor yang tersimpan.
                </p>
                @endforelse
            </div>
            <!-- Tampilan tablet/desktop: tabel -->
            <div class="hidden sm:block overflow-auto max-h-[68vh] scroll-touch">
                <table class="w-full min-w-[720px] text-left text-xs text-gray-500">
                    <thead class="sticky top-0 z-10 text-[11px] text-brandMuted uppercase tracking-wide bg-gray-50 border-b border-brandBorder">
                        <tr>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Waktu</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Lahan</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">Suhu (°C)</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">RH (%)</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">pH</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">TDS (PPM)</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Dosing</th>
                        </tr>
                    </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($sensors as $sensor)
                    @php($isHydro = $sensor->type === 'hidroponik')
                    <tr class="odd:bg-white even:bg-gray-50/50 hover:bg-emerald-50/40 transition">
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="font-medium text-brandText">{{ $sensor->created_at->format('d M Y') }}</span>
                            <span class="block text-[11px] text-brandMuted">{{ $sensor->created_at->format('H:i:s') }}</span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $isHydro ? 'bg-blue-50 text-brandBlue' : 'bg-orange-50 text-orange-600' }}">
                                <i class="fa-solid {{ $isHydro ? 'fa-water' : 'fa-seedling' }} text-[10px]"></i>
                                {{ $isHydro ? 'Hidroponik' : 'Cocopeat' }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right font-semibold text-brandText whitespace-nowrap">
                            @if($isHydro)
                                {{ $sensor->suhu_air !== null ? number_format($sensor->suhu_air, 1) . '°C' : '-' }}
                            @else
                                {{ $sensor->suhu_tanah !== null ? number_format($sensor->suhu_tanah, 1) . '°C' : '-' }}
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right text-brandText whitespace-nowrap">{{ $isHydro ? '-' : ($sensor->kelembapan_tanah !== null ? number_format($sensor->kelembapan_tanah, 0) . '%' : '-') }}</td>
                        <td class="px-3 py-2 text-right text-brandText">{{ $isHydro ? '-' : ($sensor->ph_tanah ?? '-') }}</td>
                        <td class="px-3 py-2 text-right font-semibold text-brandText">{{ $isHydro ? ($sensor->tds_ppm !== null ? (int) round($sensor->tds_ppm) : '-') : '-' }}</td>
                        <td class="px-3 py-2">
                            @if($isHydro)
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold {{ $sensor->dosing_a_aktif ? 'text-brandGreen' : 'text-brandMuted' }}" title="Pompa A: {{ $sensor->dosing_a_aktif ? 'Aktif' : 'Mati' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $sensor->dosing_a_aktif ? 'bg-brandGreen' : 'bg-gray-300' }}"></span>A
                                </span>
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold {{ $sensor->dosing_b_aktif ? 'text-brandGreen' : 'text-brandMuted' }}" title="Pompa B: {{ $sensor->dosing_b_aktif ? 'Aktif' : 'Mati' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $sensor->dosing_b_aktif ? 'bg-brandGreen' : 'bg-gray-300' }}"></span>B
                                </span>
                            </div>
                            @else
                            <span class="text-brandMuted">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center text-brandMuted">
                            <i class="fa-solid fa-database mr-1"></i> Belum ada data sensor yang tersimpan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
            <div class="px-3 py-2 border-t border-gray-100 bg-white">
                {{ $sensors->links() }}
            </div>
        </div>

        @if($showDosing)
        <!-- TAB: RIWAYAT DOSING -->
        <div x-show="tab === 'dosing'" x-cloak class="modern-card overflow-hidden">
            <!-- Tampilan mobile: kartu per log dosing -->
            <div class="sm:hidden p-3 space-y-2">
                @forelse($dosingLogs as $log)
                <div class="rounded-lg border border-gray-100 bg-white px-3 py-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-[11px] text-brandMuted">
                            <span class="font-semibold text-brandText">{{ $log->created_at->format('d M Y') }}</span>
                            &middot; {{ $log->created_at->format('H:i') }}
                        </div>
                        <span class="inline-flex px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $log->pump === 'AB' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-brandBlue' }}">
                            {{ $log->pump === 'AB' ? 'A + B' : 'Pompa ' . $log->pump }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1.5 text-[11px] text-brandMuted">
                        @if($log->source === 'manual')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                            <i class="fa-solid fa-hand text-[9px]"></i> Manual{{ $log->user ? ' (' . $log->user->name . ')' : '' }}
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-emerald-50 text-brandGreen font-semibold">
                            <i class="fa-solid fa-robot text-[9px]"></i> Otomatis
                        </span>
                        @endif
                        <span>{{ $log->duration_seconds }} dtk</span>
                        <span class="text-gray-300">&middot;</span>
                        <span>{{ $log->volume_ml !== null ? number_format($log->volume_ml, 1) . ' mL' : '- mL' }}</span>
                        @if($log->ppm_before !== null && $log->ppm_after !== null)
                        <span class="text-gray-300">&middot;</span>
                        <span class="font-medium text-brandText">{{ (int) round($log->ppm_before) }} &rarr; {{ (int) round($log->ppm_after) }} PPM</span>
                        @endif
                    </div>
                </div>
                @empty
                <p class="py-6 text-center text-xs text-brandMuted">
                    <i class="fa-solid fa-flask mr-1"></i> Belum ada dosing yang tercatat.
                </p>
                @endforelse
            </div>
            <!-- Tampilan tablet/desktop: tabel -->
            <div class="hidden sm:block overflow-auto max-h-[68vh] scroll-touch">
                <table class="w-full min-w-[620px] text-left text-xs text-gray-500">
                    <thead class="sticky top-0 z-10 text-[11px] text-brandMuted uppercase tracking-wide bg-gray-50 border-b border-brandBorder">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">Waktu</th>
                            <th class="px-3 py-2.5 font-semibold">Pompa</th>
                            <th class="px-3 py-2.5 font-semibold">Sumber</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Durasi</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Volume</th>
                            <th class="px-3 py-2.5 font-semibold text-right">PPM Sebelum → Sesudah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($dosingLogs as $log)
                        <tr class="odd:bg-white even:bg-gray-50/50 hover:bg-emerald-50/40 transition">
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="font-medium text-brandText">{{ $log->created_at->format('d M Y') }}</span>
                                <span class="block text-[11px] text-brandMuted">{{ $log->created_at->format('H:i:s') }}</span>
                            </td>
                            <td class="px-3 py-2">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $log->pump === 'AB' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-brandBlue' }}">
                                    {{ $log->pump === 'AB' ? 'A + B' : $log->pump }}
                                </span>
                            </td>
                            <td class="px-3 py-2">
                                @if($log->source === 'manual')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold">
                                    <i class="fa-solid fa-hand text-[10px]"></i> Manual{{ $log->user ? ' (' . $log->user->name . ')' : '' }}
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-brandGreen text-[11px] font-semibold">
                                    <i class="fa-solid fa-robot text-[10px]"></i> Otomatis
                                </span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right text-brandText whitespace-nowrap">{{ $log->duration_seconds }} dtk</td>
                            <td class="px-3 py-2 text-right text-brandText whitespace-nowrap">{{ $log->volume_ml !== null ? number_format($log->volume_ml, 1) . ' mL' : '-' }}</td>
                            <td class="px-3 py-2 text-right text-brandText whitespace-nowrap">
                                @if($log->ppm_before !== null && $log->ppm_after !== null)
                                    {{ (int) round($log->ppm_before) }} <span class="text-brandMuted">→</span> {{ (int) round($log->ppm_after) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-brandMuted">
                                <i class="fa-solid fa-flask mr-1"></i> Belum ada dosing yang tercatat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <x-slot:scripts>
        <script>
            (function () {
                let monitorType = @json($initialMonitor);
                let monitorTimer = null;

                function monitorEl(id) {
                    return document.getElementById(id);
                }

                function setMonitorText(id, value) {
                    const el = monitorEl(id);
                    if (el) el.innerText = value;
                }

                function setSensorState(hasData, online) {
                    const badge = monitorEl('mon-sensor-state');
                    if (!badge) return;

                    badge.innerText = !hasData ? 'Belum ada data' : (online ? 'Sensor Online' : 'Sensor Offline');
                    badge.className = 'inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold border ' + (!hasData
                        ? 'bg-gray-100 text-brandMuted border-gray-200'
                        : (online ? 'bg-green-50 text-brandGreen border-green-100' : 'bg-red-50 text-brandAlert border-red-100'));
                }

                function setPumpChip(id, active, label) {
                    const el = monitorEl(id);
                    if (!el) return;

                    el.innerText = label + ': ' + (active ? 'Aktif' : 'Standby');
                    el.className = 'px-2 py-1 rounded text-[10px] font-bold border ' + (active
                        ? 'bg-blue-50 text-brandBlue border-blue-100 animate-pulse'
                        : 'bg-gray-100 text-brandMuted border-gray-200');
                }

                function renderMonitorStatus(type, data) {
                    const latest = data ? data.latest : null;
                    const online = !!latest && (Date.now() - new Date(latest.created_at).getTime()) < 120000;

                    setSensorState(!!latest, online);
                    setMonitorText('mon-last-read', latest
                        ? new Date(latest.created_at).toLocaleString('id-ID', {
                            day: '2-digit', month: 'short', year: 'numeric',
                            hour: '2-digit', minute: '2-digit', second: '2-digit',
                        }) + ' WIB'
                        : '-');

                    if (!data) return;

                    if (type === 'cocopeat') {
                        const setting = data.setting || {};
                        const moisture = latest && latest.kelembapan_tanah !== null ? Math.round(latest.kelembapan_tanah) + '%' : '--%';
                        const temp = latest && latest.suhu_tanah !== null ? Number(latest.suhu_tanah).toFixed(1) + '°C' : '--°C';

                        setMonitorText('mon-coco-moisture', moisture);
                        setMonitorText('mon-coco-temp', temp);
                        setMonitorText('mon-coco-mode', setting.mode === 'manual' ? 'Manual' : 'Otomatis');
                        setMonitorText('mon-coco-pump', setting.pump_manual_state === 'on' ? 'ON (manual)' : 'Standby');
                        setMonitorText('mon-coco-schedule', setting.schedule_summary || 'Belum diatur');
                        return;
                    }

                    const setting = data.setting || {};
                    const tds = latest && latest.tds_ppm !== null ? Math.round(latest.tds_ppm) + ' PPM' : '-- PPM';
                    const temp = latest && latest.suhu_air !== null ? Number(latest.suhu_air).toFixed(1) + '°C' : '--°C';

                    setMonitorText('mon-hydro-tds', tds);
                    setMonitorText('mon-hydro-temp', temp);
                    setMonitorText('mon-hydro-mode', setting.mode === 'manual' ? 'Manual' : 'Otomatis');
                    setMonitorText('mon-hydro-setpoint', setting.setpoint_ppm
                        ? 'Setpoint ' + setting.setpoint_ppm + ' ± ' + setting.hysteresis_ppm
                        : '-');
                    setPumpChip('mon-pump-a', !!(latest && latest.dosing_a_aktif), 'Pump A');
                    setPumpChip('mon-pump-b', !!(latest && latest.dosing_b_aktif), 'Pump B');
                }

                async function loadMonitorStatus() {
                    const type = monitorType;
                    const url = type === 'cocopeat'
                        ? @json(route('cocopeat.status'))
                        : @json(route('hydroponic.status'));

                    try {
                        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!response.ok) throw new Error(response.status);

                        renderMonitorStatus(type, await response.json());
                    } catch (error) {
                        renderMonitorStatus(type, null);
                    }
                }

                window.setMonitorType = function (type) {
                    monitorType = type;
                    loadMonitorStatus();
                };

                document.addEventListener('DOMContentLoaded', function () {
                    loadMonitorStatus();
                    monitorTimer = setInterval(loadMonitorStatus, 10000);

                    // Hemat request saat tab tidak aktif.
                    document.addEventListener('visibilitychange', function () {
                        if (document.hidden) {
                            clearInterval(monitorTimer);
                            monitorTimer = null;
                        } else if (!monitorTimer) {
                            loadMonitorStatus();
                            monitorTimer = setInterval(loadMonitorStatus, 10000);
                        }
                    });
                });
            })();
        </script>
    </x-slot:scripts>

</x-brmp-layout>
