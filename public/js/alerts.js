/**
 * Lonceng notifikasi: alert operasional (perangkat offline, menunggu
 * pengadukan, perintah dosing tertunda) + badge jumlah yang belum dibaca.
 */
(function () {
    'use strict';

    var URL_ALERTS = '/alerts';
    var POLL_MS = 60000;
    var KEY = 'hortisync.alerts.read';
    var cache = [];

    function el(id) { return document.getElementById(id); }

    function readSet() {
        try { return new Set(JSON.parse(localStorage.getItem(KEY) || '[]')); }
        catch (e) { return new Set(); }
    }

    function saveSet(set) {
        try { localStorage.setItem(KEY, JSON.stringify(Array.from(set))); } catch (e) { /* abaikan */ }
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function render() {
        var list = el('alert-list');
        var badge = el('alert-badge');
        var read = readSet();
        var unread = cache.filter(function (a) { return !read.has(a.id); }).length;

        if (badge) {
            badge.textContent = unread > 9 ? '9+' : String(unread);
            badge.classList.toggle('hidden', unread === 0);
        }
        if (!list) return;

        if (!cache.length) {
            list.innerHTML = '<p class="px-3.5 py-6 text-center text-[11px] text-brandMuted">Tidak ada notifikasi.</p>';
            return;
        }

        list.innerHTML = cache.map(function (a) {
            var unreadItem = !read.has(a.id);
            var dot = a.level === 'critical' ? 'bg-brandAlert' : 'bg-amber-400';
            return '<a href="' + a.url + '" onclick="Alerts.markRead(\'' + a.id + '\')" ' +
                'class="flex items-start gap-2.5 px-3.5 py-2.5 hover:bg-gray-50 transition ' +
                (unreadItem ? '' : 'opacity-60') + '">' +
                '<span class="mt-1.5 w-1.5 h-1.5 rounded-full ' + dot + ' shrink-0"></span>' +
                '<span class="min-w-0">' +
                '<span class="block text-[11px] font-semibold text-brandText">' + escapeHtml(a.title) + '</span>' +
                '<span class="block text-[10px] text-brandMuted leading-snug mt-0.5">' + escapeHtml(a.message) + '</span>' +
                '</span></a>';
        }).join('');
    }

    function refresh() {
        fetch(URL_ALERTS, { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (!data || !Array.isArray(data.alerts)) return;
                cache = data.alerts;
                render();
            })
            .catch(function () { /* biarkan data terakhir */ });
    }

    function markRead(id) {
        var set = readSet();
        set.add(id);
        saveSet(set);
        setTimeout(render, 50);
    }

    function markAllRead() {
        var set = readSet();
        cache.forEach(function (a) { set.add(a.id); });
        saveSet(set);
        render();
    }

    window.Alerts = { markRead: markRead, markAllRead: markAllRead, refresh: refresh };

    document.addEventListener('DOMContentLoaded', function () {
        refresh();
        setInterval(refresh, POLL_MS);
    });
})();
