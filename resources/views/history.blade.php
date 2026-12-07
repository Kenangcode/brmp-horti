<x-brmp-layout>
    <x-slot:title>Riwayat Sensor - BRMP Hortikultura</x-slot:title>
    
    <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Riwayat Pembacaan Sensor</h1>
            <p class="text-brandMuted mt-1 text-sm">Pembacaan sensor dan riwayat dosing nutrisi dalam satu tampilan tab.</p>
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

</x-brmp-layout>
