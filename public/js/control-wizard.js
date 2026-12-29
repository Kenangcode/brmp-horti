/**
 * Wizard Pusat Kontrol — 4 langkah: Alat -> Tanaman -> Parameter -> Aktuator.
 * Vanilla JS agar tidak bergantung pada urutan inisialisasi Alpine.
 */
(function () {
    'use strict';

    var init = window.WIZARD_INIT || {};
    var R = init.routes || {};

    var STEPS = [
        { n: 1, label: 'Alat' },
        { n: 2, label: 'Tanaman' },
        { n: 3, label: 'Parameter' },
        { n: 4, label: 'Aktuator' },
    ];

    var state = {
        tab: 'hidroponik',
        step: 1,
        hydro: Object.assign({}, init.hydro),
        coco: Object.assign({}, init.coco),
        plants: init.plants || {},
        saved: {
            hidroponik: !!(init.hydro && init.hydro.started),
            cocopeat: !!(init.coco && init.coco.started),
        },
        demo: false,
        busy: false,
    };

    function el(id) { return document.getElementById(id); }
    function cfg() { return state.tab === 'hidroponik' ? state.hydro : state.coco; }
    function isHydro() { return state.tab === 'hidroponik'; }
    function settingsUrl() { return isHydro() ? R.hydroSettings : R.cocoSettings; }
    function statusUrl() { return isHydro() ? R.hydroStatus : R.cocoStatus; }
    function mixingUrl() { return isHydro() ? R.hydroMixing : R.cocoMixing; }
    function doseUrl() { return isHydro() ? R.hydroDose : R.cocoDose; }

    function plantLabel() {
        var p = state.plants[cfg().plant];
        return p ? p.label : 'Belum dipilih';
    }

    /** Langkah maksimum yang terbuka: offline mengunci di langkah 1.
     *  Mode demo membuka semua langkah tanpa menyentuh perangkat. */
    function effOnline() { return state.demo || !!cfg().online; }
    function effRunning() { return state.demo || !!cfg().running; }

    function maxStep() {
        // Semua langkah selalu terbuka: pengguna bebas melompat ke tahap mana pun.
        return 4;
    }

    function toast(msg) {
        var box = el('wizard-toast');
        if (!box) return;
        box.querySelector('p').textContent = msg;
        box.classList.remove('hidden');
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { box.classList.add('hidden'); }, 2600);
    }

    function post(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': init.csrf,
            },
            body: JSON.stringify(payload || {}),
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) {
                    var first = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(first || data.message || 'Permintaan gagal.');
                }
                return data;
            });
        });
    }

    function hydrateFromStatus(payload) {
        if (!payload || !payload.setting) return;
        var s = payload.setting;
        var target = state.tab === 'hidroponik' ? state.hydro : state.coco;
        target.online = !!payload.device_online;
        target.running = !!s.is_running;
        target.started = !!s.started_at;
        target.mode = s.mode || target.mode;
        target.mixing_required = !!s.mixing_required;
        target.plant = (state.tab === 'hidroponik' ? s.plant_type : s.plant_variety) || target.plant;
        target.schedule_summary = s.schedule_summary || target.schedule_summary;
        if (state.tab !== 'hidroponik') target.pump_manual_state = s.pump_manual_state || target.pump_manual_state;
    }

    /* ---------- Render ---------- */

    function renderTabs() {
        document.querySelectorAll('[data-tab]').forEach(function (btn) {
            var on = btn.getAttribute('data-tab') === state.tab;
            btn.className = 'px-3 py-1.5 rounded-lg text-[11px] font-semibold transition ' +
                (on ? 'bg-brandGreen text-white shadow-sm' : 'text-brandMuted hover:text-brandText');
        });
    }

    function renderStepper() {
        var max = maxStep();
        var ol = el('stepper');
        if (!ol) return;

        var html = '<div class="relative w-full">' +
            '<div class="absolute left-6 right-6 top-4 h-px bg-gray-200"></div>' +
            '<div class="relative flex items-start justify-between">';

        STEPS.forEach(function (s) {
            var locked = s.n > max;
            var done = s.n < state.step && !locked;
            var active = s.n === state.step;

            var circle = 'w-8 h-8 rounded-full grid place-items-center text-xs font-bold z-10 transition ' +
                (done ? 'bg-brandGreen text-white'
                    : active ? 'bg-brandGreen text-white ring-4 ring-brandGreen/15'
                        : locked ? 'bg-gray-100 text-gray-400'
                            : 'bg-white text-brandMuted border border-gray-200');

            html += '<div class="flex flex-col items-center gap-1.5 flex-1">' +
                '<span class="' + circle + '">' + (done ? '✓' : s.n) + '</span>' +
                '<button type="button" onclick="Wizard.goTo(' + s.n + ')" class="text-[11px] font-semibold ' +
                (active ? 'text-brandText' : locked ? 'text-gray-400 cursor-not-allowed' : 'text-brandMuted') + '">' +
                s.label + '</button></div>';
        });

        ol.innerHTML = html + '</div></div>';
    }

    function renderPanels() {
        [1, 2, 3, 4].forEach(function (n) {
            var p = el('panel-' + n);
            if (p) p.classList.toggle('hidden', n !== state.step);
        });
        if (state.step === 3) fillParamsForms();
    }

    function renderStep1() {
        var c = cfg();
        var online = effOnline();
        var running = effRunning();

        el('op-subtitle').textContent = isHydro()
            ? 'Status utama dan kendali dosing nutrisi hidroponik.'
            : 'Status utama dan kendali penyiraman Media Cocopeat.';

        el('st-mode').textContent = c.mode === 'auto' ? 'Otomatis (Closed-Loop)' : 'Manual (Web Override)';

        el('st-dot').className = 'w-2 h-2 rounded-full ' + (running ? 'bg-green-500 animate-pulse' : 'bg-gray-400');
        var session = el('st-session');
        session.textContent = running ? 'Alat Sedang Jalan' : (c.started ? 'Alat Berhenti (sesi tersimpan)' : 'Alat Belum Dinyalakan');
        session.className = running ? 'text-brandGreen' : 'text-brandMuted';

        var onlineEl = el('st-online');
        onlineEl.textContent = 'Perangkat: ' + (c.online ? 'online (data masuk)' : 'offline');
        onlineEl.className = 'text-[10px] font-semibold mt-1 ' + (c.online ? 'text-brandGreen' : 'text-brandMuted');

        el('st-plant').textContent = plantLabel();
        el('st-schedule').textContent = c.schedule_summary || 'Belum diatur';

        // Status valve hanya relevan untuk cocopeat (solenoid NC).
        var valveBox = el('st-valve-box');
        var valve = el('st-valve');
        if (valveBox && valve) {
            valveBox.classList.toggle('hidden', isHydro());
            if (!isHydro()) {
                var open = c.pump_manual_state === 'on' || !!c.valve_open;
                valve.textContent = open ? 'Terbuka (air mengalir)' : 'Tertutup';
                valve.className = 'text-xs font-bold mt-0.5 ' + (open ? 'text-brandGreen' : 'text-brandMuted');
            }
        }

        var start = el('btn-session');
        start.textContent = c.started ? 'Lanjutkan Sesi Kontrol' : 'Aktifkan Sesi Kontrol';
        start.disabled = !online;
        start.classList.toggle('opacity-50', !online);
        start.classList.toggle('cursor-not-allowed', !online);

        var hint = el('session-hint');
        if (hint) {
            hint.classList.toggle('hidden', running);
            hint.textContent = !c.plant
                ? 'Belum ada varietas dipilih — buka Langkah 2, lalu aktifkan sesi kontrol.'
                : 'Tekan Aktifkan Sesi Kontrol untuk memulai.';
        }
        el('btn-stop').classList.toggle('hidden', !running);
        el('btn-harvest').classList.toggle('hidden', !c.started);

        document.querySelectorAll('[data-mode]').forEach(function (btn) {
            var on = btn.getAttribute('data-mode') === c.mode;
            btn.className = 'flex-1 py-1.5 text-xs font-semibold rounded-lg border transition ' +
                (on ? 'bg-brandGreen text-white border-brandGreen' : 'bg-white text-brandMuted border-brandBorder');
        });
    }


    function renderStep2() {
        el('st-plant-2').textContent = plantLabel();
        document.querySelectorAll('.plant-card').forEach(function (card) {
            var on = card.getAttribute('data-plant') === cfg().plant;
            card.className = 'plant-card relative text-left rounded-xl p-3 transition ' +
                (on ? 'bg-white ring-2 ring-brandGreen' : 'bg-brandBg/60 hover:bg-brandBg');
            var badge = card.querySelector('.check-badge');
            if (badge) badge.classList.toggle('hidden', !on);
        });
    }

    function renderStep4() {
        var c = cfg();
        el('schedule-title').textContent = isHydro() ? 'Jadwal dosing AB Mix' : 'Jadwal penyiraman otomatis';
        el('manual-valve').classList.toggle('hidden', isHydro());
        el('mixing-title').textContent = 'Pengadukan ' + (isHydro() ? 'tandon' : 'toren');

        var badge = el('mixing-badge');
        var text = el('mixing-text');
        if (c.mixing_required) {
            badge.textContent = 'Belum diaduk';
            badge.className = 'shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700';
            text.textContent = 'Nutrisi baru masuk — aduk manual lalu konfirmasi. Aktuasi otomatis ditahan.';
        } else {
            badge.textContent = 'Siap';
            badge.className = 'shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-brandMuted';
            text.textContent = 'Belum ada nutrisi baru.';
        }
        el('btn-valve').textContent = c.pump_manual_state === 'on' ? 'Tutup Irigasi Manual' : 'Buka Irigasi Manual';
        renderManualGate();
    }

    /**
     * Dosing/irigasi manual hanya boleh saat sesi aktif DAN mode manual.
     * Tampilkan alasannya + tombol perbaikan sekali klik.
     */
    function renderManualGate() {
        var c = cfg();
        var gate = el('manual-gate');
        var text = el('manual-gate-text');
        var btn = el('manual-gate-btn');
        if (!gate) return;

        var blocked = !c.running || c.mode !== 'manual';
        gate.classList.toggle('hidden', !blocked);

        if (blocked) {
            if (!c.running) {
                if (text) text.textContent = 'Sesi kontrol belum aktif, jadi perintah manual tidak akan diterima alat.';
                if (btn) {
                    btn.textContent = 'Aktifkan Sesi Kontrol';
                    btn.dataset.action = 'start';
                }
            } else {
                if (text) text.textContent = 'Mode Otomatis sedang aktif, sehingga dosing dan irigasi manual dikunci.';
                if (btn) {
                    btn.textContent = 'Pakai Mode Manual';
                    btn.dataset.action = 'manual';
                }
            }
        }

        document.querySelectorAll('[data-requires-manual]').forEach(function (node) {
            node.disabled = blocked;
            node.classList.toggle('opacity-50', blocked);
            node.classList.toggle('cursor-not-allowed', blocked);
        });
    }

    function fixManualGate() {
        var btn = el('manual-gate-btn');
        var action = btn ? btn.dataset.action : '';
        if (action === 'start') return startSession();
        return setMode('manual');
    }

    function renderFooter() {
        var c = cfg();
        var summary = [
            isHydro() ? 'Hidroponik DFT' : 'Irigasi Tetes Cocopeat',
            c.online ? 'Online' : 'Offline',
            plantLabel(),
        ];
        if (isHydro()) summary.push('Target ' + c.setpoint_ppm + ' PPM');
        else summary.push('Lembap ≤ ' + c.threshold_humidity + '%');

        el('footer-summary').textContent = summary.join(' • ');
        el('btn-prev').disabled = state.step === 1;
        el('btn-prev').classList.toggle('opacity-40', state.step === 1);

        var next = el('btn-next');
        next.textContent = state.step === 4 ? 'Selesai' : 'Lanjut →';
        next.disabled = false;
        next.classList.remove('opacity-50');
    }

    /** Penanda mode demo: banner + gaya tombol. */
    function renderDemo() {
        var banner = el('demo-banner');
        if (banner) banner.classList.toggle('hidden', !state.demo);
        var btn = el('btn-demo');
        if (btn) {
            btn.textContent = state.demo ? 'Demo: aktif' : 'Mode demo';
            btn.className = 'px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold transition ' +
                (state.demo
                    ? 'border-blue-300 bg-blue-50 text-blue-700'
                    : 'border-dashed border-gray-300 text-brandMuted');
        }
    }

    function toggleDemo() {
        state.demo = !state.demo;
        toast(state.demo
            ? 'Mode demo aktif — semua langkah terbuka, aksi tidak dikirim ke perangkat.'
            : 'Mode demo nonaktif — kembali memakai status perangkat sebenarnya.');
        render();
    }

    function render() {
        renderTabs();
        renderDemo();
        renderStepper();
        renderPanels();
        renderStep1();
        renderStep2();
        renderStep4();
        renderFooter();
    }

    /* ---------- Isi form ---------- */

    function fillParamsForms() {
        var h = state.hydro;
        var c = state.coco;
        el('p-setpoint').value = h.setpoint_ppm;
        el('p-hysteresis').value = h.hysteresis_ppm;
        el('p-duration').value = h.dose_duration_seconds;
        el('p-humidity').value = c.threshold_humidity;
        el('p-temperature').value = c.threshold_temperature;
        el('p-hysteresis-coco').value = c.hysteresis_ppm;
        el('p-duration-coco').value = c.dose_duration_seconds;

        el('params-hydro').classList.toggle('hidden', !isHydro());
        el('params-coco').classList.toggle('hidden', isHydro());
    }

    function fillScheduleForms() {
        var c = cfg();
        el('s-enabled').checked = !!c.schedule_enabled;
        el('s-type').value = c.schedule_type === 'times' ? 'times' : 'interval';
        el('s-interval').value = c.schedule_interval_minutes;
        el('s-start').value = c.schedule_start_time || '';
        el('s-end').value = c.schedule_end_time || '';
        el('s-duration').value = c.schedule_duration_seconds;
        el('s-times').value = (c.schedule_times || []).join(', ');
        el('m-duration').value = c.dose_duration_seconds;
        onScheduleTypeChange();
    }

    function onScheduleTypeChange() {
        var times = el('s-type').value === 'times';
        el('s-times-wrap').classList.toggle('hidden', !times);
        el('s-interval-wrap').classList.toggle('hidden', times);
    }


    /* ---------- Aksi ---------- */

    /** Jalankan aksi secara lokal saja saat mode demo (tidak menyentuh perangkat). */
    function sim(message) {
        toast('Demo: ' + message);
        render();
        return Promise.resolve(true);
    }

    function setTab(tab) {
        if (tab !== 'hidroponik' && tab !== 'cocopeat') return;
        state.tab = tab;
        state.step = 1;
        fillScheduleForms();
        render();
    }

    function goTo(n) {
        if (n > maxStep()) {
            toast(n === 1 ? 'Buka langkah 1 dulu.' : 'Selesaikan langkah sebelumnya dulu.');
            return;
        }
        state.step = n;
        if (n === 3) fillParamsForms();
        if (n === 4) fillScheduleForms();
        render();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function prev() { if (state.step > 1) goTo(state.step - 1); }

    function next() {
        var c = cfg();
        if (state.step === 1) { goTo(c.plant ? 2 : 2); return; }
        if (state.step === 2) {
            if (!c.plant) { toast('Pilih salah satu varietas.'); return; }
            savePlant(c.plant).then(function () { goTo(3); });
            return;
        }
        if (state.step === 3) {
            saveParams().then(function (ok) { if (ok) goTo(4); });
            return;
        }
        toast('Selesai — pengaturan tersimpan pada perangkat.');
    }

    function startSession() {
        var c = cfg();
        // Server mewajibkan varietas tanaman sudah dipilih sebelum sesi pertama.
        if (!c.plant) {
            goTo(2);
            toast('Pilih varietas tanaman dulu, lalu tekan Aktifkan Sesi Kontrol.');
            return Promise.resolve(false);
        }
        if (state.demo) {
            cfg().running = true;
            cfg().started = true;
            return sim('sesi kontrol diaktifkan.');
        }
        return post(settingsUrl(), { is_running: true }).then(function (data) {
            var s = data.setting || {};
            var c = cfg();
            c.running = true;
            c.started = true;
            c.mode = s.mode || c.mode;
            toast('Sesi kontrol diaktifkan.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function stopSession() {
        if (state.demo) {
            cfg().running = false;
            return sim('alat dihentikan.');
        }
        return post(settingsUrl(), { is_running: false }).then(function () {
            var c = cfg();
            c.running = false;
            c.started = true;
            toast('Alat dihentikan (sesi tersimpan).');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function setMode(mode) {
        if (state.demo) {
            cfg().mode = mode;
            cfg().running = true;
            return sim('mode ' + (mode === 'auto' ? 'otomatis' : 'manual') + ' dipilih.');
        }
        return post(settingsUrl(), { mode: mode }).then(function (data) {
            var c = cfg();
            c.mode = mode;
            if (data.setting && typeof data.setting.is_running === 'boolean') c.running = data.setting.is_running;
            toast(mode === 'auto' ? 'Mode otomatis aktif.' : 'Mode manual aktif.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function applyPreset(slug) {
        var p = state.plants[slug];
        if (!p) return;
        state.hydro.setpoint_ppm = p.setpoint_ppm || state.hydro.setpoint_ppm;
        state.hydro.hysteresis_ppm = p.hysteresis_ppm || state.hydro.hysteresis_ppm;
        state.coco.threshold_humidity = p.threshold_humidity || state.coco.threshold_humidity;
        state.coco.threshold_temperature = p.threshold_temperature || state.coco.threshold_temperature;
        state.coco.setpoint_ppm = p.setpoint_ppm || state.coco.setpoint_ppm;
        state.coco.hysteresis_ppm = p.hysteresis_ppm || state.coco.hysteresis_ppm;
    }

    function selectPlant(slug) {
        cfg().plant = slug;
        applyPreset(slug);
        fillParamsForms();
        render();
    }

    function savePlant(slug) {
        if (state.demo) {
            cfg().plant = slug;
            return sim('varietas tersimpan.');
        }
        var payload = isHydro() ? { plant_type: slug } : { plant_variety: slug };
        return post(settingsUrl(), payload).then(function (data) {
            if (data.setting) {
                cfg().plant = (isHydro() ? data.setting.plant_type : data.setting.plant_variety) || slug;
            }
            toast('Varietas tanaman tersimpan.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function savePlantCurrent() {
        if (!cfg().plant) { toast('Pilih varietas dulu.'); return Promise.resolve(false); }
        return savePlant(cfg().plant).then(function (ok) {
            if (!ok) return false;
            // Langsung aktifkan sesi agar alat tidak berhenti di status "Belum Dinyalakan".
            if (cfg().running) return true;
            return startSession();
        });
    }

    /** Catat panen: mengakhiri sesi tanam dan menghentikan alat. */
    function harvest() {
        var c = cfg();
        if (!c.started) { toast('Belum ada sesi tanam yang bisa dipanen.'); return Promise.resolve(false); }
        if (!window.confirm('Catat panen dan akhiri sesi tanam? Alat akan berhenti.')) return Promise.resolve(false);

        return post(R.harvest, { type: state.tab, stop_device: true }).then(function () {
            var t = cfg();
            t.running = false;
            t.started = false;
            t.mode = 'manual';
            state.saved[state.tab] = false;
            toast('Panen dicatat. Sesi tanam direset.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function saveParams() {
        var payload = isHydro() ? {
            setpoint_ppm: parseInt(el('p-setpoint').value, 10),
            hysteresis_ppm: parseInt(el('p-hysteresis').value, 10),
            dose_duration_seconds: parseInt(el('p-duration').value, 10),
        } : {
            threshold_humidity: parseInt(el('p-humidity').value, 10),
            threshold_temperature: parseInt(el('p-temperature').value, 10),
            hysteresis_ppm: parseInt(el('p-hysteresis-coco').value, 10),
            dose_duration_seconds: parseInt(el('p-duration-coco').value, 10),
        };

        var c = cfg();
        Object.keys(payload).forEach(function (k) {
            if (!isNaN(payload[k])) c[k] = payload[k];
        });

        if (state.demo) {
            state.saved[state.tab] = true;
            return sim('parameter tersimpan.');
        }

        return post(settingsUrl(), payload).then(function () {
            state.saved[state.tab] = true;
            toast('Parameter tersimpan.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    /* ---------- Jadwal & aktuator ---------- */

    function markScheduleDirty() { /* nilai dibaca saat tombol simpan ditekan */ }

    function saveSchedule() {
        var type = el('s-type').value === 'times' ? 'times' : 'interval';
        var payload = {
            schedule_enabled: el('s-enabled').checked,
            schedule_type: type,
            schedule_duration_seconds: parseInt(el('s-duration').value, 10),
            schedule_start_time: el('s-start').value || null,
            schedule_end_time: el('s-end').value || null,
        };

        if (type === 'times') {
            payload.schedule_times = el('s-times').value.split(',')
                .map(function (t) { return t.trim(); })
                .filter(function (t) { return /^\d{2}:\d{2}$/.test(t); });
        } else {
            payload.schedule_interval_minutes = parseInt(el('s-interval').value, 10);
        }

        var c = cfg();
        Object.keys(payload).forEach(function (k) { c[k] = payload[k]; });

        if (state.demo) return sim('jadwal tersimpan.');

        return post(settingsUrl(), payload).then(function () {
            toast('Jadwal tersimpan.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function dose(pump) {
        var duration = parseInt(el('m-duration').value, 10);
        if (isNaN(duration) || duration < 1) duration = 1;
        if (duration > 10) duration = 10;

        if (state.demo) return sim('pompa ' + pump + ' dijalankan ' + duration + ' detik.');

        return post(doseUrl(), { pump: pump, duration_seconds: duration }).then(function () {
            toast('Perintah dosing ' + pump + ' dikirim (' + duration + ' dtk).');
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function toggleValve() {
        var c = state.coco;
        var next = c.pump_manual_state === 'on' ? 'off' : 'on';
        if (state.demo) {
            c.pump_manual_state = next;
            return sim(next === 'on' ? 'irigasi dibuka.' : 'irigasi ditutup.');
        }
        return post(R.cocoSettings, { pump_manual_state: next }).then(function () {
            c.pump_manual_state = next;
            toast(next === 'on' ? 'Perintah buka irigasi dikirim.' : 'Perintah tutup irigasi dikirim.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    function confirmMixing() {
        if (state.demo) {
            cfg().mixing_required = false;
            return sim('pengadukan dikonfirmasi.');
        }
        return post(mixingUrl(), {}).then(function () {
            cfg().mixing_required = false;
            toast('Pengadukan dikonfirmasi. Aktuasi otomatis kembali aktif.');
            render();
            return true;
        }).catch(function (e) { toast(e.message); return false; });
    }

    /* ---------- Polling status ---------- */

    function refresh() {
        if (state.demo) return Promise.resolve();
        return fetch(statusUrl(), { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) { hydrateFromStatus(data); render(); })
            .catch(function () { /* biarkan UI memakai data terakhir */ });
    }

    window.Wizard = {
        setTab: setTab,
        goTo: goTo,
        prev: prev,
        next: next,
        startSession: startSession,
        stopSession: stopSession,
        setMode: setMode,
        selectPlant: selectPlant,
        savePlantCurrent: savePlantCurrent,
        harvest: harvest,
        saveParams: saveParams,
        saveSchedule: saveSchedule,
        markScheduleDirty: markScheduleDirty,
        onScheduleTypeChange: onScheduleTypeChange,
        dose: dose,
        toggleValve: toggleValve,
        confirmMixing: confirmMixing,
        fixManualGate: fixManualGate,
        toggleDemo: toggleDemo,
        refresh: refresh,
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Deep-link dari lonceng: /control?step=4 langsung membuka langkah tersebut.
        var requested = parseInt(new URLSearchParams(window.location.search).get('step') || '', 10);
        if (requested >= 1 && requested <= 4) state.step = requested;

        fillScheduleForms();
        render();
        refresh();
        setInterval(refresh, 20000);
    });
})();

