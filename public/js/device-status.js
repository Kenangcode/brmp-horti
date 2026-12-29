/**
 * Indikator status perangkat di top bar.
 * Satu indikator per alat (hidro & coco) supaya bisa online sendiri-sendiri.
 * Online = data sensor masuk dalam 2 menit terakhir.
 */
(function () {
    'use strict';

    var URL_STATUS = '/status/devices';
    var POLL_MS = 30000;
    var LABEL = { hidroponik: 'Hidro', cocopeat: 'Coco' };

    function el(id) { return document.getElementById(id); }

    function setDot(id, state) {
        var dot = el(id);
        if (!dot) return;
        var color = state === 'online' ? 'bg-green-500'
            : state === 'stale' ? 'bg-amber-400'
                : 'bg-gray-400';
        dot.className = 'w-2.5 h-2.5 rounded-full ' + color;
        dot.title = state === 'online' ? 'online (data < 2 menit)'
            : state === 'stale' ? 'data terakhir > 2 menit'
                : 'belum ada data';
    }

    function summarize(data) {
        var on = [];
        var off = [];
        ['hidroponik', 'cocopeat'].forEach(function (key) {
            var d = data && data[key];
            if (d && d.online) on.push(LABEL[key]);
            else off.push(LABEL[key]);
        });
        if (on.length === 2) return '2 alat online';
        if (on.length === 1) return on[0] + ' online, ' + off[0] + ' offline';
        return '2 alat offline';
    }

    function refresh() {
        fetch(URL_STATUS, { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (!data) return;
                ['hidroponik', 'cocopeat'].forEach(function (key) {
                    var d = data[key] || {};
                    var state = d.online ? 'online' : (d.last_at ? 'stale' : 'none');
                    setDot(key === 'hidroponik' ? 'dot-hydro' : 'dot-coco', state);
                });
                var text = el('sensor-status');
                if (text) {
                    text.textContent = summarize(data);
                    text.className = 'hidden md:inline ' + (summarize(data).indexOf('2 alat offline') >= 0
                        ? 'text-brandAlert'
                        : 'text-brandText');
                }
            })
            .catch(function () { /* biarkan indikator terakhir */ });
    }

    document.addEventListener('DOMContentLoaded', function () {
        refresh();
        setInterval(refresh, POLL_MS);
    });
})();
