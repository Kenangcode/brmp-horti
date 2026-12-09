<x-brmp-layout>
    <x-slot:title>Dashboard HortiSync</x-slot:title>

    <div x-data="{ range: '1jam', chartSensor: 'hidroponik', statusSensor: 'hidroponik' }">
        <div class="mb-5 flex flex-col lg:flex-row lg:items-end justify-between gap-3">
            <div>
                <p class="text-[10px] uppercase font-bold tracking-[0.16em] text-brandGreen">Overview</p>
                <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight mt-1">Dashboard</h1>
                <p class="text-brandMuted mt-1 text-sm">Selamat datang kembali, {{ Auth::user()->name }}. Berikut ringkasan operasional hari ini.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-white border border-brandBorder text-[11px] font-medium text-brandMuted">
                    <i class="fa-regular fa-calendar text-brandGreen"></i> {{ now()->translatedFormat('d M Y') }}
                </span>
                <button type="button" onclick="exportData()"
                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-brandGreen text-white text-[11px] font-semibold hover:bg-brandGreen/90 transition">
                    <i class="fa-solid fa-file-export text-[10px]"></i> Export CSV
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
            <a href="{{ route('plant-log') }}" class="modern-card p-4 group">
                <div class="flex items-start justify-between">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center"><i class="fa-solid fa-wheat-awn text-sm"></i></div>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-brandMuted/40 group-hover:text-brandGreen transition"></i>
                </div>
                <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mt-3">Panen Bulan Ini</p>
                <p class="text-2xl font-bold text-brandText leading-tight mt-0.5">{{ $stats['harvest_month'] }}</p>
                <p class="text-[10px] text-brandMuted mt-1">Panen terakhir {{ $latestHarvest?->harvested_at?->format('d M') ?? '-' }}</p>
            </a>
            <a href="{{ route('inventory.index') }}" class="modern-card p-4 group">
                <div class="flex items-start justify-between">
                    <div class="w-9 h-9 rounded-xl bg-red-50 text-brandAlert border border-red-100 flex items-center justify-center"><i class="fa-solid fa-boxes-stacked text-sm"></i></div>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-brandMuted/40 group-hover:text-brandGreen transition"></i>
                </div>
                <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mt-3">Stok Menipis</p>
                <p class="text-2xl font-bold leading-tight mt-0.5 {{ $stats['low_stock'] > 0 ? 'text-brandAlert' : 'text-brandText' }}">{{ $stats['low_stock'] }}</p>
                <p class="text-[10px] text-brandMuted mt-1">dari {{ $stats['total_inventory'] }} bahan tercatat</p>
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-4">
            <div class="xl:col-span-2 modern-card p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-semibold text-brandText"
                                x-text="chartSensor === 'hidroponik' ? 'Tren Nutrisi & pH Air' : 'Tren Kelembapan & Suhu Tanah'"></h2>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[9px] font-bold"
                                :class="chartSensor === 'hidroponik' ? 'bg-green-50 text-brandGreen border-green-100' : 'bg-amber-50 text-amber-700 border-amber-100'">
                                <span class="w-1.5 h-1.5 rounded-full" :class="chartSensor === 'hidroponik' ? 'bg-brandGreen' : 'bg-amber-500'"></span>
                                <span x-text="chartSensor === 'hidroponik' ? 'Hidroponik' : 'Cocopeat'"></span>
                            </span>
                        </div>
                        <p class="text-[11px] text-brandMuted mt-0.5"
                            x-text="chartSensor === 'hidroponik' ? 'Data TDS dan pH air dari sensor hidroponik.' : 'Data kelembapan dan suhu tanah dari sensor cocopeat.'"></p>
                    </div>
                    <div class="flex flex-col items-start sm:items-end gap-1.5">
                        <div class="inline-flex p-0.5 rounded-lg bg-brandBg border border-brandBorder">
                            <button type="button" @click="chartSensor = 'hidroponik'; setChartType('hidroponik')"
                                :class="chartSensor === 'hidroponik' ? 'bg-brandGreen text-white shadow-sm' : 'text-brandMuted hover:text-brandText'"
                                class="px-2.5 py-1 rounded-md text-[10px] font-semibold transition">Hidroponik</button>
                            <button type="button" @click="chartSensor = 'cocopeat'; setChartType('cocopeat')"
                                :class="chartSensor === 'cocopeat' ? 'bg-amber-500 text-white shadow-sm' : 'text-brandMuted hover:text-brandText'"
                                class="px-2.5 py-1 rounded-md text-[10px] font-semibold transition">Cocopeat</button>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" @click="range = '1jam'; updateChart('1jam')"
                                :class="range === '1jam' ? 'bg-brandGreen text-white border-brandGreen' : 'bg-white text-brandMuted border-brandBorder hover:text-brandGreen'"
                                class="px-2.5 py-1 text-[10px] font-semibold rounded-lg border transition">1 Jam</button>
                            <button type="button" @click="range = '24jam'; updateChart('24jam')"
                                :class="range === '24jam' ? 'bg-brandGreen text-white border-brandGreen' : 'bg-white text-brandMuted border-brandBorder hover:text-brandGreen'"
                                class="px-2.5 py-1 text-[10px] font-semibold rounded-lg border transition">24 Jam</button>
                        </div>
                    </div>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="historyChart"></canvas>
                </div>
            </div>


            <div class="modern-card p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <div>
                        <h2 class="text-sm font-semibold text-brandText">Status Alat &amp; Sensor</h2>
                        <p class="text-[11px] text-brandMuted mt-0.5">Pilih lahan untuk melihat kondisi sensor dan alat.</p>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-50 text-brandGreen border border-green-100 text-[9px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span> Live
                    </span>
                </div>

                <div class="inline-flex p-0.5 rounded-lg bg-brandBg border border-brandBorder mb-3">
                    <button type="button" @click="statusSensor = 'hidroponik'; setStatusType('hidroponik')"
                        :class="statusSensor === 'hidroponik' ? 'bg-brandGreen text-white shadow-sm' : 'text-brandMuted hover:text-brandText'"
                        class="px-2.5 py-1 rounded-md text-[10px] font-semibold transition">Hidroponik</button>
                    <button type="button" @click="statusSensor = 'cocopeat'; setStatusType('cocopeat')"
                        :class="statusSensor === 'cocopeat' ? 'bg-amber-500 text-white shadow-sm' : 'text-brandMuted hover:text-brandText'"
                        class="px-2.5 py-1 rounded-md text-[10px] font-semibold transition">Cocopeat</button>
                </div>

                <div x-show="statusSensor === 'hidroponik'">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">TDS</p>
                            <p id="val-tds" class="text-sm font-bold text-brandText mt-0.5">-- PPM</p>
                        </div>
                        <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">pH Air</p>
                            <p id="val-ph" class="text-sm font-bold text-brandText mt-0.5">-- pH</p>
                        </div>
                        <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Mode</p>
                            <p id="hydro-mode" class="text-xs font-semibold text-brandText mt-0.5">{{ $hydroSetting->mode === 'manual' ? 'Manual' : 'Otomatis' }}</p>
                        </div>
                        <div class="rounded-lg bg-brandBg border border-brandBorder p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Target</p>
                            <p id="hydro-setpoint" class="text-xs font-semibold text-brandText mt-0.5">Setpoint {{ $hydroSetting->setpoint_ppm }} ± {{ $hydroSetting->hysteresis_ppm }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <span id="pump-a-status" class="px-2 py-1 rounded text-[10px] font-bold border bg-gray-100 text-brandMuted border-gray-200">Pump A: Standby</span>
                        <span id="pump-b-status" class="px-2 py-1 rounded text-[10px] font-bold border bg-gray-100 text-brandMuted border-gray-200">Pump B: Standby</span>
                        <span id="tds-status" class="px-2 py-1 rounded text-[10px] font-semibold bg-gray-100 text-brandMuted border border-gray-200">Menunggu data</span>
                    </div>

                    <div class="mt-3 pt-3 border-t border-brandBorder">
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Dosing Terbaru</p>
                            <a href="{{ route('control') }}" class="text-[10px] font-semibold text-brandGreen hover:underline">Pusat Kontrol</a>
                        </div>
                        <div class="space-y-1.5 max-h-24 overflow-y-auto" id="hydro-log">
                            <p class="text-[11px] text-brandMuted">Memuat...</p>
                        </div>
                    </div>
                </div>

                <div x-show="statusSensor === 'cocopeat'" x-cloak>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Kelembapan Tanah</p>
                            <p id="coco-val-moisture" class="text-sm font-bold text-brandText mt-0.5">{{ $latestCocopeat?->kelembapan_tanah !== null ? number_format((float) $latestCocopeat->kelembapan_tanah, 0).'%' : '--%' }}</p>
                        </div>
                        <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Suhu Tanah</p>
                            <p id="coco-val-temp" class="text-sm font-bold text-brandText mt-0.5">{{ $latestCocopeat?->suhu_tanah !== null ? number_format((float) $latestCocopeat->suhu_tanah, 1).'°C' : '--°C' }}</p>
                        </div>
                        <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Mode</p>
                            <p id="coco-mode" class="text-xs font-semibold text-brandText mt-0.5">{{ $cocopeatSetting->mode === 'manual' ? 'Manual' : 'Otomatis' }}</p>
                        </div>
                        <div class="rounded-lg bg-amber-50/60 border border-amber-100 p-2.5">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Pompa</p>
                            <p id="coco-pump" class="text-xs font-semibold text-brandText mt-0.5">{{ $cocopeatSetting->pump_manual_state === 'on' ? 'ON (manual)' : 'Standby' }}</p>
                        </div>
                    </div>

                    <div class="mt-2 rounded-lg bg-brandBg border border-brandBorder p-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[9px] uppercase font-bold tracking-wider text-brandMuted">Jadwal Penyiraman</p>
                            <span id="coco-sensor-status" class="text-[9px] font-semibold text-brandMuted">Menunggu data</span>
                        </div>
                        <p id="coco-schedule" class="text-[11px] font-semibold text-brandText mt-0.5">{{ $cocopeatSetting->scheduleSummary() }}</p>
                    </div>

                    <div class="mt-3 pt-3 border-t border-brandBorder flex items-center justify-between gap-2">
                        <p class="text-[10px] text-brandMuted">Ambang: <strong class="text-brandText">{{ $cocopeatSetting->threshold_humidity }}%</strong> RH · <strong class="text-brandText">{{ $cocopeatSetting->threshold_temperature }}°C</strong></p>
                        <a href="{{ route('control') }}" class="text-[10px] font-semibold text-brandGreen hover:underline">Pusat Kontrol</a>
                    </div>
                </div>
            </div>
        </div>


        <div class="grid grid-cols-1 gap-4">
            <div class="modern-card p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h2 class="text-sm font-semibold text-brandText">Aktivitas Terbaru</h2>
                        <p class="text-[11px] text-brandMuted mt-0.5">Catatan &amp; panen terakhir.</p>
                    </div>
                    <a href="{{ route('plant-log') }}" class="text-[10px] font-semibold text-brandGreen hover:underline">Semua</a>
                </div>
                <div class="space-y-2">
                    @forelse($recentLogs as $log)
                    <div class="flex items-start gap-2">
                        <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $log->type === 'hidroponik' ? 'bg-green-50 text-brandGreen border border-green-100' : 'bg-amber-50 text-amber-600 border border-amber-100' }}">
                            <i class="fa-solid {{ $log->isHarvest() ? 'fa-wheat-awn' : ($log->type === 'hidroponik' ? 'fa-droplet' : 'fa-seedling') }} text-[10px]"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold text-brandText truncate">{{ $log->title }}</p>
                            <p class="text-[9px] text-brandMuted mt-0.5">{{ $log->user?->name ?? 'Sistem' }} &bull; {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                        @if($log->isHarvest())
                        <span class="shrink-0 text-[9px] font-semibold text-amber-700 bg-amber-50 border border-amber-100 rounded-full px-1.5 py-0.5">Panen</span>
                        @endif
                    </div>
                    @empty
                    <div class="py-6 text-center text-[11px] text-brandMuted">
                        <i class="fa-regular fa-note-sticky block text-lg text-brandMuted/40 mb-1"></i>
                        Belum ada aktivitas.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        @if($lowStock->isNotEmpty())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-[11px] text-red-700">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><strong>Stok menipis:</strong> {{ $lowStock->pluck('name')->implode(', ') }}</span>
            </div>
            <a href="{{ route('inventory.index') }}" class="text-[10px] font-bold text-brandAlert hover:underline whitespace-nowrap">Cek stok bahan <i class="fa-solid fa-arrow-right text-[9px] ml-0.5"></i></a>
        </div>
        @endif

    </div>

    <x-slot:scripts>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            Chart.defaults.color = '#6B7280';
            Chart.defaults.borderColor = '#E5E7EB';

            const hydroChart = new Chart(document.getElementById('historyChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'TDS (PPM)',
                            data: [],
                            yAxisID: 'y',
                            borderColor: '#153987',
                            backgroundColor: 'rgba(21, 57, 135, 0.08)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 2
                        },
                        {
                            label: 'pH Air',
                            data: [],
                            yAxisID: 'y1',
                            borderColor: '#DC2626',
                            borderWidth: 2,
                            tension: 0.4,
                            pointRadius: 2
                        },
                        {
                            label: 'Setpoint',
                            data: [],
                            yAxisID: 'y',
                            borderColor: '#2E6C31',
                            borderWidth: 1.5,
                            borderDash: [6, 4],
                            pointRadius: 0
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', labels: { boxWidth: 10, font: { size: 10 } } } },
                    scales: {
                        y: {
                            beginAtZero: false,
                            position: 'left',
                            title: { display: true, text: 'PPM', font: { size: 10 } },
                            grid: { color: '#F3F4F6' }
                        },
                        y1: {
                            position: 'right',
                            title: { display: true, text: 'pH', font: { size: 10 } },
                            grid: { drawOnChartArea: false }
                        },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });

            let hydroRange = '1jam';
            let chartType = 'hidroponik';
            let statusType = 'hidroponik';
            const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            function configureChartFor(type) {
                const isHydro = type === 'hidroponik';
                const first = hydroChart.data.datasets[0];
                const second = hydroChart.data.datasets[1];

                first.label = isHydro ? 'TDS (PPM)' : 'Kelembapan (%)';
                first.borderColor = isHydro ? '#153987' : '#2E6C31';
                first.backgroundColor = isHydro ? 'rgba(21, 57, 135, 0.08)' : 'rgba(46, 108, 49, 0.10)';
                second.label = isHydro ? 'pH Air' : 'Suhu Tanah (°C)';
                hydroChart.options.scales.y1.title.text = isHydro ? 'pH' : '°C';
                hydroChart.data.datasets[2].label = 'Setpoint';
                hydroChart.data.datasets[2].hidden = !isHydro;
                hydroChart.options.scales.y.title.text = isHydro ? 'PPM' : '%';
                hydroChart.options.plugins.legend.labels.filter = (item) => isHydro || item.datasetIndex !== 2;
                hydroChart.setDatasetVisibility(2, isHydro);
                hydroChart.update();
            }

            function setChartType(type) {
                chartType = type;
                configureChartFor(type);
                loadChart();
            }

            function setStatusType(type) {
                statusType = type;
                loadStatus();
            }

            function updateChart(timeframe) {
                if (timeframe) hydroRange = timeframe;
                loadChart();
            }

            function setPumpBadge(id, active, label) {
                const el = document.getElementById(id);
                if (!el) return;
                el.innerText = `${label}: ${active ? 'Aktif' : 'Standby'}`;
                el.className = `px-2 py-1 rounded text-[10px] font-bold border ${active ? 'bg-blue-50 text-brandBlue border-blue-100 animate-pulse' : 'bg-gray-100 text-brandMuted border-gray-200'}`;
            }


            function renderHydroLogs(logs) {
                const box = document.getElementById('hydro-log');
                if (!box) return;
                if (!logs.length) {
                    box.innerHTML = '<p class="text-[11px] text-brandMuted">Belum ada dosing tercatat.</p>';
                    return;
                }
                box.innerHTML = logs.slice(0, 3).map(l => {
                    const src = l.source === 'manual' ? 'Manual' : 'Otomatis';
                    const dot = l.source === 'manual' ? 'bg-brandBlue' : 'bg-brandGreen';
                    return `<div class="flex gap-2">
                        <div class="mt-1 w-1.5 h-1.5 rounded-full ${dot} shrink-0"></div>
                        <div>
                            <p class="text-[10px] font-semibold text-brandText">Pump ${escapeHtml(l.pump)} (${src})</p>
                            <p class="text-[9px] text-brandMuted">${escapeHtml(l.time)} WIB • ${escapeHtml(l.duration_seconds)} dtk</p>
                        </div>
                    </div>`;
                }).join('');
            }

            function updateNavbarSensorStatus(sensor) {
                const online = sensor && (Date.now() - new Date(sensor.created_at).getTime()) < 120000;
                const status = document.getElementById('sensor-status');
                const indicator = document.getElementById('sensor-indicator');
                if (status) status.innerText = online ? 'Sensor Online' : 'Sensor Offline';
                if (indicator) indicator.className = online ? 'w-2.5 h-2.5 rounded-full bg-green-500 animate-pulse' : 'w-2.5 h-2.5 rounded-full bg-brandAlert';
                return online;
            }

            function renderHydro(data, { chart = true, status = true } = {}) {
                const s = data.setting;
                const sensor = data.latest;

                if (chart) {
                    configureChartFor('hidroponik');
                    hydroChart.data.labels = data.series.labels;
                    hydroChart.data.datasets[0].data = data.series.tds;
                    hydroChart.data.datasets[1].data = data.series.ph;
                    hydroChart.data.datasets[2].data = data.series.labels.map(() => s.setpoint_ppm);
                    hydroChart.update();
                }

                if (!status) return;

                const low = s.setpoint_ppm - s.hysteresis_ppm;
                const high = s.setpoint_ppm + s.hysteresis_ppm;

                document.getElementById('hydro-setpoint').innerText = `Setpoint ${s.setpoint_ppm} ± ${s.hysteresis_ppm}`;
                document.getElementById('hydro-mode').innerText = s.mode === 'manual' ? 'Manual' : 'Otomatis';

                if (sensor) {
                    document.getElementById('val-tds').innerText = `${Math.round(sensor.tds_ppm)} PPM`;
                    document.getElementById('val-ph').innerText = sensor.ph_air !== null && sensor.ph_air !== undefined
                        ? Number(sensor.ph_air).toFixed(2)
                        : '-- pH';

                    const badge = document.getElementById('tds-status');
                    if (sensor.tds_ppm < low) {
                        badge.innerText = 'Rendah';
                        badge.className = 'px-2 py-1 rounded text-[10px] font-semibold bg-red-50 text-brandAlert border border-red-100';
                    } else if (sensor.tds_ppm > high) {
                        badge.innerText = 'Tinggi';
                        badge.className = 'px-2 py-1 rounded text-[10px] font-semibold bg-yellow-50 text-yellow-700 border border-yellow-100';
                    } else {
                        badge.innerText = 'Normal';
                        badge.className = 'px-2 py-1 rounded text-[10px] font-semibold bg-green-50 text-brandGreen border border-green-100';
                    }

                    setPumpBadge('pump-a-status', sensor.dosing_a_aktif, 'Pump A');
                    setPumpBadge('pump-b-status', sensor.dosing_b_aktif, 'Pump B');
                    updateNavbarSensorStatus(sensor);
                }

                renderHydroLogs(data.logs);
            }

            function renderCocopeat(data, { chart = true, status = true } = {}) {
                const s = data.setting;
                const sensor = data.latest;

                if (chart) {
                    configureChartFor('cocopeat');
                    hydroChart.data.labels = data.series.labels;
                    hydroChart.data.datasets[0].data = data.series.moisture;
                    hydroChart.data.datasets[1].data = data.series.temp;
                    hydroChart.data.datasets[2].data = [];
                    hydroChart.update();
                }

                if (!status) return;

                const online = updateNavbarSensorStatus(sensor);
                document.getElementById('coco-mode').innerText = s.mode === 'manual' ? 'Manual' : 'Otomatis';
                document.getElementById('coco-pump').innerText = s.pump_manual_state === 'on' ? 'ON (manual)' : 'Standby';
                document.getElementById('coco-schedule').innerText = s.schedule_summary || 'Belum diatur';

                const moisture = document.getElementById('coco-val-moisture');
                const temp = document.getElementById('coco-val-temp');
                const cocoStatus = document.getElementById('coco-sensor-status');

                if (sensor) {
                    moisture.innerText = sensor.kelembapan_tanah !== null ? `${Math.round(sensor.kelembapan_tanah)}%` : '--%';
                    temp.innerText = sensor.suhu_tanah !== null ? `${Number(sensor.suhu_tanah).toFixed(1)}°C` : '--°C';
                } else {
                    moisture.innerText = '--%';
                    temp.innerText = '--°C';
                }

                if (cocoStatus) {
                    cocoStatus.innerText = online ? 'Sensor Online' : 'Sensor Offline';
                    cocoStatus.className = online ? 'text-[9px] font-semibold text-brandGreen' : 'text-[9px] font-semibold text-brandAlert';
                }
            }

            async function fetchOverview(type) {
                const url = type === 'cocopeat'
                    ? `{{ route('cocopeat.overview') }}?range=${hydroRange}`
                    : `{{ route('hydroponic.overview') }}?range=${hydroRange}`;

                try {
                    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error(response.status);
                    return await response.json();
                } catch (error) {
                    console.error(`API ${type} Offline:`, error);
                    return null;
                }
            }

            async function fetchStatus(type) {
                const url = type === 'cocopeat'
                    ? `{{ route('cocopeat.status') }}`
                    : `{{ route('hydroponic.status') }}`;

                try {
                    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error(response.status);
                    return await response.json();
                } catch (error) {
                    console.error(`Status ${type} Offline:`, error);
                    return null;
                }
            }

            async function loadChart() {
                const type = chartType;
                const data = await fetchOverview(type);
                if (!data) return;

                if (type === 'cocopeat') {
                    renderCocopeat(data, { chart: true, status: false });
                } else {
                    renderHydro(data, { chart: true, status: false });
                }
            }

            async function loadStatus() {
                const type = statusType;
                const data = await fetchStatus(type);

                if (!data) {
                    updateNavbarSensorStatus(null);
                    if (type === 'cocopeat') {
                        const status = document.getElementById('coco-sensor-status');
                        if (status) {
                            status.innerText = 'Sensor Offline';
                            status.className = 'text-[9px] font-semibold text-brandAlert';
                        }
                    }
                    return;
                }

                if (type === 'cocopeat') {
                    renderCocopeat(data, { chart: false, status: true });
                } else {
                    renderHydro(data, { chart: false, status: true });
                }
            }

            function exportData() {
                window.location.href = "{{ route('sensor.export') }}";
            }

            loadChart();
            loadStatus();
            setInterval(loadStatus, 10000);
        </script>
    </x-slot:scripts>
</x-brmp-layout>

