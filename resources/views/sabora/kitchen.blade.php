<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#000000">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/favicon.png">
    <title>Cocina · Sabora</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #000; color: #fff; font-size: 20px; }
        .bar { display: flex; align-items: center; gap: 12px; padding: 10px 16px; background: #111; border-bottom: 2px solid #333; flex-wrap: wrap; }
        .bar h1 { margin: 0; font-size: 1.4rem; flex: 1; letter-spacing: .02em; }
        .bar a, .bar button { font: inherit; font-weight: 700; color: #fff; background: #2a2a2a; border: 2px solid #555; border-radius: 10px; padding: 10px 16px; cursor: pointer; text-decoration: none; min-height: 48px; }
        .bar button.on { background: #166534; border-color: #22c55e; }
        .conn { display: none; background: #b91c1c; color: #fff; text-align: center; font-weight: 800; padding: 12px; font-size: 1.2rem; }
        .conn.show { display: block; }
        .empty { text-align: center; color: #9ca3af; margin-top: 18vh; font-size: 1.8rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 14px; padding: 14px; align-items: start; }
        .card { background: #151515; border: 4px solid #444; border-radius: 14px; overflow: hidden; }
        .card.pendiente { border-color: #f59e0b; }
        .card.en_preparacion { border-color: #3b82f6; }
        .card.listo { border-color: #22c55e; }
        .card.late .timer { background: #b91c1c; color: #fff; }
        .card.fresh { animation: flash 1s ease-in-out 8; }
        @keyframes flash { 0%, 100% { box-shadow: 0 0 0 0 rgba(245,158,11,0); } 50% { box-shadow: 0 0 0 10px rgba(245,158,11,.7); } }
        .head { display: flex; justify-content: space-between; gap: 8px; padding: 12px 14px; background: #222; }
        .mode { font-size: 1.5rem; font-weight: 800; line-height: 1.15; word-break: break-word; }
        .mode small { display: block; font-size: .9rem; color: #d1d5db; font-weight: 600; }
        .timer { font-variant-numeric: tabular-nums; font-size: 1.8rem; font-weight: 800; background: #374151; border-radius: 8px; padding: 4px 10px; height: fit-content; white-space: nowrap; }
        .tag { display: inline-block; font-size: .85rem; font-weight: 800; padding: 2px 8px; border-radius: 6px; margin-top: 4px; }
        .tag.extra { background: #f59e0b; color: #000; }
        .tag.t-mesa { background: #2563eb; }
        .tag.t-domicilio { background: #9333ea; }
        .tag.t-llevar { background: #0d9488; }
        ul { list-style: none; margin: 0; padding: 8px 14px; }
        li { padding: 8px 0; border-bottom: 1px solid #333; font-size: 1.5rem; font-weight: 700; }
        li:last-child { border-bottom: 0; }
        li .q { color: #fbbf24; margin-right: 8px; }
        li .n { display: block; font-size: 1.05rem; font-weight: 600; color: #fde68a; margin-top: 2px; }
        li.x { text-decoration: line-through; color: #f87171; }
        .acts { display: flex; gap: 8px; padding: 12px 14px; }
        .acts button { flex: 1; font: inherit; font-size: 1.4rem; font-weight: 800; min-height: 64px; border: 0; border-radius: 12px; cursor: pointer; color: #000; background: #fbbf24; }
        .acts button.go-en_preparacion { background: #60a5fa; }
        .acts button.go-listo { background: #4ade80; }
        .acts button.go-entregado { background: #e5e7eb; }
        .acts button.cancel { flex: 0 0 auto; min-width: 64px; background: #3f3f46; color: #fff; font-size: 1rem; }
        .acts button[disabled] { opacity: .5; }
        .readonly { padding: 12px 14px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="conn" id="conn">Sin conexión — reintentando automáticamente…</div>
    <div class="bar">
        <h1>Cocina <span id="count" style="color:#9ca3af;font-weight:600"></span></h1>
        <button type="button" id="sound">🔇 Activar sonido</button>
        <button type="button" id="full">⛶ Pantalla completa</button>
        <form method="POST" action="{{ route('web.logout') }}" style="margin:0">@csrf<button type="submit">Salir</button></form>
    </div>
    <div id="app" class="grid"></div>
    <div id="empty" class="empty" style="display:none">Sin comandas pendientes</div>

<script>
(function () {
    'use strict';
    var CAN_UPDATE = @json($canUpdate);
    var FEED = @json(route('web.kitchen.feed'));
    var STATUS_URL = @json(url('/app/kitchen/tickets'));
    var CSRF = document.querySelector('meta[name="csrf-token"]').content;
    var LATE_MINUTES = 15;
    var version = '', known = {}, freshAt = {}, firstLoad = true, offset = 0, failures = 0, timer = null, audioCtx = null, tickets = [];
    var app = document.getElementById('app'), emptyEl = document.getElementById('empty'), conn = document.getElementById('conn');

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function fmt(sec) { sec = Math.max(0, sec); var m = Math.floor(sec / 60), s = sec % 60; return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s; }
    function nowSec() { return Math.floor(Date.now() / 1000) + offset; }
    var TYPES = { mesa: 'MESA', domicilio: 'DOMICILIO', llevar: 'PARA LLEVAR' };

    function beep() {
        if (!audioCtx) { return; }
        try {
            [0, 0.25, 0.5].forEach(function (t) {
                var o = audioCtx.createOscillator(), g = audioCtx.createGain();
                o.type = 'square'; o.frequency.value = 880; g.gain.value = 0.15;
                o.connect(g); g.connect(audioCtx.destination);
                o.start(audioCtx.currentTime + t); o.stop(audioCtx.currentTime + t + 0.18);
            });
        } catch (e) { /* sin audio */ }
    }

    function render() {
        emptyEl.style.display = tickets.length ? 'none' : 'block';
        document.getElementById('count').textContent = tickets.length ? '(' + tickets.length + ')' : '';
        app.innerHTML = tickets.map(function (t) {
            var items = t.items.map(function (i) {
                return '<li class="' + (i.cancelled ? 'x' : '') + '"><span class="q">' + i.qty + '×</span>' + esc(i.name) +
                    (i.cancelled ? ' (CANCELADO)' : '') + (i.note ? '<span class="n">⚠ ' + esc(i.note) + '</span>' : '') + '</li>';
            }).join('');
            var act = '';
            if (CAN_UPDATE && t.next) {
                act = '<div class="acts"><button type="button" class="go-' + t.next.value + '" data-id="' + t.id + '" data-to="' + t.next.value + '">' + esc(t.next.label) + '</button>' +
                    '<button type="button" class="cancel" data-id="' + t.id + '" data-to="cancelado">✕</button></div>';
            } else if (!CAN_UPDATE) { act = '<div class="readonly">Solo lectura</div>'; }
            var parts = t.label.split(' · ');
            return '<article class="card ' + t.status + (Date.now() - (freshAt[t.id] || 0) < 8000 ? ' fresh' : '') + '" data-id="' + t.id + '" data-sent="' + t.sent_at + '">' +
                '<div class="head"><div class="mode">' + esc(parts[0]) + (parts[1] ? '<small>' + esc(parts[1]) + '</small>' : '') +
                '<span class="tag t-' + t.type + '">' + TYPES[t.type] + '</span> ' +
                (t.is_additional ? '<span class="tag extra">ADICIONAL #' + t.sequence + '</span> ' : '') +
                '<small>Pedido #' + t.order_id + ' · ' + esc(t.status_label) + '</small></div>' +
                '<div class="timer" data-timer>--:--</div></div><ul>' + items + '</ul>' + act + '</article>';
        }).join('');
        tick();
    }

    function tick() {
        var n = nowSec();
        Array.prototype.forEach.call(app.querySelectorAll('.card'), function (c) {
            var el = n - Number(c.getAttribute('data-sent'));
            c.querySelector('[data-timer]').textContent = fmt(el);
            c.classList.toggle('late', el > LATE_MINUTES * 60 && !c.classList.contains('listo'));
        });
    }

    function setOnline(ok) {
        failures = ok ? 0 : failures + 1;
        conn.classList.toggle('show', !ok);
    }

    function poll() {
        clearTimeout(timer);
        var hidden = document.hidden;
        fetch(FEED + '?v=' + encodeURIComponent(version), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) {
                if (r.status === 401 || r.status === 419) { conn.textContent = 'Sesión expirada — recarga la página para ingresar de nuevo.'; conn.classList.add('show'); throw new Error('auth'); }
                if (!r.ok) { throw new Error('http'); }
                return r.json();
            })
            .then(function (d) {
                conn.textContent = 'Sin conexión — reintentando automáticamente…';
                setOnline(true);
                offset = d.now - Math.floor(Date.now() / 1000);
                if (!d.changed) { return; }
                version = d.version;
                var fresh = false, seen = {};
                d.tickets.forEach(function (t) {
                    seen[t.id] = true;
                    if (!known[t.id] && !firstLoad) { freshAt[t.id] = Date.now(); fresh = true; }
                });
                known = seen; firstLoad = false; tickets = d.tickets;
                render();
                if (fresh) { beep(); }
            })
            .catch(function (e) { if (e.message !== 'auth') { setOnline(false); } })
            .then(function () {
                // Backoff suave si hay fallas; mas lento con la pestana oculta.
                var wait = hidden ? 15000 : Math.min(5000 + failures * 2500, 20000);
                timer = setTimeout(poll, wait);
            });
    }

    app.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-id]');
        if (!b || b.disabled) { return; }
        if (b.getAttribute('data-to') === 'cancelado' && !window.confirm('¿Cancelar esta comanda?')) { return; }
        b.disabled = true;
        fetch(STATUS_URL + '/' + b.getAttribute('data-id') + '/status', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ status: b.getAttribute('data-to') })
        }).then(function (r) {
            if (!r.ok) { return r.json().then(function (j) { window.alert(j.message || 'No se pudo actualizar.'); }); }
        }).catch(function () { setOnline(false); }).then(function () { version = ''; poll(); });
    });

    document.getElementById('sound').addEventListener('click', function () {
        var btn = this;
        if (!audioCtx) {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) { window.alert('Este navegador no soporta sonido.'); return; }
            audioCtx = new AC();
            btn.textContent = '🔊 Sonido activado'; btn.className = 'on'; beep();
        } else { audioCtx.close(); audioCtx = null; btn.textContent = '🔇 Activar sonido'; btn.className = ''; }
    });

    document.getElementById('full').addEventListener('click', function () {
        var el = document.documentElement;
        var req = el.requestFullscreen || el.webkitRequestFullscreen;
        var exit = document.exitFullscreen || document.webkitExitFullscreen;
        if (document.fullscreenElement || document.webkitFullscreenElement) { exit && exit.call(document); } else { req && req.call(el); }
    });

    document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });
    window.addEventListener('online', poll);
    window.addEventListener('offline', function () { setOnline(false); });
    setInterval(tick, 1000);
    poll();
})();
</script>
</body>
</html>
