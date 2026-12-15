<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics</title>
    <style>
        :root {
            --ink: #0c2d3a;
            --teal: #12475a;
            --teal-soft: #1f6a83;
            --mist: #e9eff1;
            --paper: #ffffff;
            --line: #cfdadf;
            --muted: #566d77;
            --amber: #f4b400;
            --ok: #1e8e5a;
            --ok-bg: #e3f4ea;
            --err: #b3261e;
            --err-bg: #fbe7e5;
            --info-bg: #e2f1f6;
            --display: "Bahnschrift", "Segoe UI Variable Display", "Segoe UI", system-ui, sans-serif;
            --text: "Segoe UI Variable Text", "Segoe UI", system-ui, sans-serif;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0; background: var(--mist); color: var(--ink);
            font-family: var(--text); font-size: 17px; line-height: 1.45;
        }
        button { font: inherit; color: inherit; }
        :focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }

        .app { min-height: 100%; display: grid; grid-template-columns: 340px 1fr; }

        /* ---------- Panel kiri ---------- */
        .side {
            position: relative; overflow: hidden; color: #fff; padding: 40px 32px 32px;
            display: flex; flex-direction: column; gap: 36px;
            background: var(--ink);
        }
        .side::after {                                   /* cincin halus: satu-satunya hiasan */
            content: ""; position: absolute; left: -140px; bottom: -140px; width: 440px; height: 440px;
            border-radius: 50%; pointer-events: none;
            background: repeating-radial-gradient(circle, transparent 0 22px, rgba(255,255,255,.07) 22px 24px);
        }
        .side > * { position: relative; z-index: 1; }
        .logo {                                          /* logo bertulisan biru tua: butuh alas putih di panel gelap */
            max-width: 276px; padding: 16px 22px; border-radius: 18px; background: #fff;
            display: flex; align-items: center; justify-content: center;
        }
        .logo img { display: block; width: 100%; height: auto; }
        .side h1 {
            margin: 24px 0 0; font-family: var(--display); font-weight: 600;
            font-size: 1.75rem; line-height: 1.15; letter-spacing: .005em;
        }
        .side .sub { margin: 10px 0 0; color: #a9c3cc; font-size: .95rem; }

        .steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 6px; counter-reset: s; }
        .steps li {
            display: grid; grid-template-columns: 38px 1fr; gap: 14px; align-items: center;
            padding: 12px 14px; border-radius: 14px; color: #8fb0bb;
            transition: background .2s, color .2s;
        }
        .steps li::before {
            counter-increment: s; content: counter(s);
            width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center;
            font-family: var(--display); font-size: 1.1rem; border: 2px solid #3f6574;
        }
        .steps li.active { background: rgba(255,255,255,.1); color: #fff; }
        .steps li.active::before { background: var(--amber); border-color: var(--amber); color: var(--ink); font-weight: 700; }
        .steps li.done { color: #cfe3e9; }
        .steps li.done::before { content: "\2713"; background: var(--ok); border-color: var(--ok); color: #fff; font-weight: 700; }
        .steps b { display: block; font-weight: 600; }
        .steps span { font-size: .85rem; opacity: .85; }
        .help { margin-top: auto; font-size: .9rem; color: #a9c3cc; }

        /* ---------- Area utama ---------- */
        .main { padding: 40px 44px; display: flex; flex-direction: column; gap: 22px; min-width: 0; }
        .panels { display: grid; grid-template-columns: minmax(300px, 390px) minmax(0, 1fr); gap: 28px; align-items: start; }
        .panel { background: var(--paper); border-radius: 24px; padding: 28px; border: 1px solid var(--line); }
        .panel h2 { margin: 0 0 4px; font-family: var(--display); font-weight: 600; font-size: 1.35rem; }
        .panel .hint { margin: 0 0 18px; color: var(--muted); font-size: .95rem; }

        .display { position: relative; }
        #noka {
            width: 100%; height: 76px; padding: 0 18px; border-radius: 14px;
            border: 2px solid var(--line); background: var(--mist);
            font-family: var(--display); font-size: 2.1rem; letter-spacing: .1em; text-align: center;
            font-variant-numeric: tabular-nums; color: var(--ink);
        }
        #noka::placeholder { color: #8da1a9; font-family: var(--text); font-size: 1.1rem; letter-spacing: 0; }
        #noka:focus-visible { outline: none; border-color: var(--teal-soft); background: #fff; box-shadow: 0 0 0 4px rgba(31,106,131,.18); }
        #noka:read-only { color: var(--muted); }
        .count { margin: 8px 2px 18px; display: flex; justify-content: space-between; font-size: .9rem; color: var(--muted); }
        .count strong { font-variant-numeric: tabular-nums; color: var(--ink); }
        .count.full strong { color: var(--ok); }

        .keypad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .key {
            height: 74px; border-radius: 16px; border: 1.5px solid var(--line); background: var(--paper);
            font-family: var(--display); font-size: 1.9rem; cursor: pointer;
            transition: transform .06s, background .12s;
        }
        .key:hover { background: #f3f7f8; }
        .key:active { transform: scale(.96); background: var(--mist); }
        .key.fn { background: var(--mist); font-size: 1rem; font-family: var(--text); font-weight: 600; color: var(--teal); }
        .key:disabled { opacity: .4; cursor: not-allowed; transform: none; }

        .methods { display: grid; gap: 14px; }
        .method {
            display: grid; grid-template-columns: 64px 1fr; gap: 18px; align-items: center; text-align: left;
            min-height: 108px; padding: 18px 22px; border-radius: 20px; cursor: pointer;
            border: 2px solid var(--ink); transition: transform .06s, background .15s, opacity .15s;
        }
        .method svg { width: 60px; height: 60px; }
        .method strong { display: block; font-family: var(--display); font-weight: 600; font-size: 1.4rem; }
        .method small { font-size: .92rem; opacity: .85; }
        .method.face { background: var(--ink); color: #fff; }
        .method.face:hover:not(:disabled) { background: var(--teal); }
        .method.finger { background: var(--paper); color: var(--ink); }
        .method.finger:hover:not(:disabled) { background: var(--mist); }
        .method:active:not(:disabled) { transform: scale(.985); }
        .method:disabled { opacity: .38; cursor: not-allowed; }

        #loading { display: none; margin-top: 18px; padding: 16px 18px; border-radius: 16px; background: var(--info-bg); color: var(--teal); }
        #loading .top { display: flex; gap: 14px; align-items: center; font-weight: 600; }
        .spin { width: 24px; height: 24px; flex: none; border-radius: 50%; border: 3px solid #b5d9e4; border-top-color: var(--teal-soft); animation: spin .9s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .bar { height: 8px; margin-top: 12px; background: #c4e0e9; border-radius: 99px; overflow: hidden; }
        .bar > i { display: block; width: 0; height: 100%; background: var(--teal-soft); border-radius: 99px; transition: width .25s linear; }

        #status { display: none; margin-top: 18px; padding: 16px 18px; border-radius: 16px; background: var(--info-bg); color: var(--teal); white-space: pre-wrap; }
        #status.ok  { background: var(--ok-bg);  color: #12653f; }
        #status.err { background: var(--err-bg); color: var(--err); }
        #again {
            display: none; margin-top: 14px; width: 100%; height: 60px; border-radius: 16px; cursor: pointer;
            border: 2px solid var(--ok); background: var(--ok); color: #fff; font-weight: 600; font-size: 1.1rem;
        }
        #again:hover { filter: brightness(1.08); }

        .staff { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; color: var(--muted); font-size: .9rem; }
        .staff .lbl { margin-right: 4px; }
        .ghost { padding: 8px 14px; border-radius: 10px; border: 1px solid var(--line); background: transparent; color: var(--muted); cursor: pointer; }
        .ghost:hover:not(:disabled) { background: var(--paper); color: var(--ink); }
        .ghost:disabled { opacity: .5; cursor: not-allowed; }

        /* ---------- Layar sempit ---------- */
        @media (max-width: 1040px) {
            .app { grid-template-columns: 1fr; }
            .side { padding: 24px; gap: 20px; }
            .side::after { display: none; }
            .steps { grid-template-columns: repeat(3, 1fr); }
            .steps li { grid-template-columns: 1fr; justify-items: start; gap: 8px; }
            .steps span { display: none; }
            .help { display: none; }
            .main { padding: 24px; }
            .panels { grid-template-columns: 1fr; }
        }
        @media (max-width: 520px) {
            .side h1 { font-size: 1.5rem; }
            #noka { font-size: 1.6rem; height: 64px; }
            .key { height: 64px; }
            .method { grid-template-columns: 48px 1fr; min-height: 92px; padding: 14px 16px; }
            .method svg { width: 46px; height: 46px; }
        }
        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation-duration: 2s !important; }
        }
    </style>
</head>
<body>
<div class="app">

    <aside class="side">
        <div>
            <div class="logo">
                <img src="{{ asset('images/jec-logo.png') }}" width="1200" height="342" alt="Logo JEC Eye Hospital and Clinics">
            </div>
            <h1>Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics</h1>
            <p class="sub">Verifikasi peserta BPJS Kesehatan</p>
        </div>

        <ol class="steps" id="steps" aria-label="Langkah pendaftaran">
            <li class="active" data-step="1"><div><b>Masukkan nomor</b><span>Nomor kartu BPJS 13 digit</span></div></li>
            <li data-step="2"><div><b>Pilih verifikasi</b><span>Wajah atau sidik jari</span></div></li>
            <li data-step="3"><div><b>Lakukan verifikasi</b><span>Ikuti petunjuk di layar</span></div></li>
        </ol>

        <p class="help">Butuh bantuan? Hubungi petugas pendaftaran.</p>
    </aside>

    <main class="main">
        <div class="panels">

            <section class="panel" aria-labelledby="h-nomor">
                <h2 id="h-nomor">Nomor kartu BPJS</h2>
                <p class="hint">Nomor tertera di kartu BPJS atau aplikasi Mobile JKN.</p>

                <div class="display">
                    <input id="noka" type="text" inputmode="none" maxlength="13" autocomplete="off"
                           placeholder="Ketuk angka di bawah" aria-label="Nomor kartu BPJS, 13 digit">
                </div>
                <div class="count" id="count"><span id="count-hint">Isi 13 digit angka</span><strong id="count-n">0 / 13</strong></div>

                <div class="keypad" id="keypad">
                    <button type="button" class="key" data-key="1">1</button>
                    <button type="button" class="key" data-key="2">2</button>
                    <button type="button" class="key" data-key="3">3</button>
                    <button type="button" class="key" data-key="4">4</button>
                    <button type="button" class="key" data-key="5">5</button>
                    <button type="button" class="key" data-key="6">6</button>
                    <button type="button" class="key" data-key="7">7</button>
                    <button type="button" class="key" data-key="8">8</button>
                    <button type="button" class="key" data-key="9">9</button>
                    <button type="button" class="key fn" data-key="clear">Hapus semua</button>
                    <button type="button" class="key" data-key="0">0</button>
                    <button type="button" class="key fn" data-key="back" aria-label="Hapus satu angka">&#9003; Hapus</button>
                </div>
            </section>

            <section class="panel" aria-labelledby="h-metode">
                <h2 id="h-metode">Cara verifikasi</h2>
                <p class="hint">Pilih satu setelah nomor lengkap.</p>

                <div class="methods">
                    <button type="button" class="method face" data-action="frista">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 16V9a3 3 0 0 1 3-3h7M32 6h7a3 3 0 0 1 3 3v7M42 32v7a3 3 0 0 1-3 3h-7M16 42H9a3 3 0 0 1-3-3v-7"/>
                            <path d="M18 20v3M30 20v3M24 20v7h-2.5M17.5 32c1.8 2 4 3 6.5 3s4.7-1 6.5-3"/>
                        </svg>
                        <span><strong>Verifikasi wajah</strong><small>Hadapkan wajah ke kamera</small></span>
                    </button>
                    <button type="button" class="method finger" data-action="finger">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M24 7C14.6 7 8 14 8 23v5"/>
                            <path d="M24 13c-6 0-10 4.6-10 10v7M24 19c-2.8 0-4.5 2.2-4.5 4.5V33"/>
                            <path d="M24 7c9.4 0 16 7 16 16v4c0 5-1.4 9-3.4 12"/>
                            <path d="M32 23c0-4.4-3.6-8-8-8M32 23v6c0 3-.8 5.6-2 8M26.5 24v8c0 2-.4 4-1.2 6"/>
                        </svg>
                        <span><strong>Verifikasi sidik jari</strong><small>Letakkan jari di alat pemindai</small></span>
                    </button>
                </div>

                <div id="loading" role="status" aria-live="polite">
                    <div class="top"><div class="spin"></div><div id="loading-text"></div></div>
                    <div class="bar"><i id="loading-bar"></i></div>
                </div>

                <div id="status" role="status" aria-live="polite"></div>
                <button type="button" id="again">Pasien berikutnya</button>
            </section>
        </div>

        <div class="staff">
            <span class="lbl">Petugas:</span>
            <button type="button" class="ghost" data-action="stop-frista">Tutup Frista</button>
            <button type="button" class="ghost" data-action="stop-finger">Tutup Fingerprint</button>
        </div>
    </main>
</div>

<script>
(() => {
    const BIO = @json(rtrim($bioUrl, '/'));
    const STATUS_URL = @json(url('/biometrik/status'));

    const nokaEl = document.getElementById('noka');
    const statusEl = document.getElementById('status');
    const againEl = document.getElementById('again');
    const countEl = document.getElementById('count');
    const countN = document.getElementById('count-n');
    const countHint = document.getElementById('count-hint');
    const keyBtns = [...document.querySelectorAll('.key')];
    const openBtns = [...document.querySelectorAll('[data-action="frista"],[data-action="finger"]')];
    const stopBtns = [...document.querySelectorAll('[data-action^="stop-"]')];
    const stepEls = [...document.querySelectorAll('#steps li')];

    // Aksi -> path di AutoBiometrik. needNoka = perlu nomor peserta.
    const actions = {
        'frista':      { path: '/run_exe',         needNoka: true,  label: 'Verifikasi wajah' },
        'finger':      { path: '/run_finger_exe',  needNoka: true,  label: 'Verifikasi sidik jari' },
        'stop-frista': { path: '/stop_exe',        needNoka: false, label: 'Tutup Frista' },
        'stop-finger': { path: '/stop_finger_exe', needNoka: false, label: 'Tutup Fingerprint' },
    };
    // Perkiraan detik sampai aplikasi siap; ubah sesuai hasil ukur di komputer loket.
    const EST_SEC = { 'frista': 12, 'finger': 8 };
    const POLL_MS = 5000, MAX_MS = 180000;          // berhenti menunggu verifikasi setelah 3 menit

    let phase = 'input';                            // input | verify | done
    let busy = false;
    let loader = null;
    let watcher = null;

    const valid = () => /^\d{13}$/.test(nokaEl.value);

    function show(msg, cls) {
        statusEl.textContent = msg;
        statusEl.className = cls || '';
        statusEl.style.display = 'block';
    }
    function hideStatus() { statusEl.style.display = 'none'; }

    // ---- Tampilan: langkah, penghitung digit, status tombol ----
    function refresh() {
        const n = nokaEl.value.length;
        const locked = busy || !!loader || phase !== 'input';

        countN.textContent = n + ' / 13';
        countEl.classList.toggle('full', n === 13);
        countHint.textContent = n === 13 ? 'Nomor lengkap' : 'Isi 13 digit angka';

        nokaEl.readOnly = locked;
        keyBtns.forEach(k => k.disabled = locked);
        openBtns.forEach(b => b.disabled = !valid() || locked);
        stopBtns.forEach(b => b.disabled = busy);

        let active = 1;
        if (phase === 'verify') active = 3;
        else if (phase === 'done') active = 4;
        else if (valid()) active = 2;
        stepEls.forEach(li => {
            const s = +li.dataset.step;
            li.classList.toggle('done', s < active);
            li.classList.toggle('active', s === active);
        });
    }

    // ---- Keypad ----
    function typeKey(k) {
        if (nokaEl.readOnly) return;
        let v = nokaEl.value;
        if (k === 'clear') v = '';
        else if (k === 'back') v = v.slice(0, -1);
        else if (v.length < 13) v += k;
        nokaEl.value = v;
        hideStatus();
        refresh();
    }
    keyBtns.forEach(k => k.addEventListener('click', () => typeKey(k.dataset.key)));
    nokaEl.addEventListener('input', () => {        // keyboard fisik: hanya angka
        nokaEl.value = nokaEl.value.replace(/\D/g, '').slice(0, 13);
        refresh();
    });

    // ---- Indikator tunggu: aplikasi butuh ±10 detik untuk terbuka & login otomatis ----
    const loadingEl = document.getElementById('loading');
    const loadingText = document.getElementById('loading-text');
    const loadingBar = document.getElementById('loading-bar');

    // Sinyal asli dari JEC Biometrik (/status). Bila tidak tersedia (program lama), pakai perkiraan waktu.
    let readyTimer = null, realSignal = false, stateText = null;

    function stopReadyPoll() {
        if (readyTimer) { clearInterval(readyTimer); readyTimer = null; }
        realSignal = false; stateText = null;
    }

    function pollReady() {
        stopReadyPoll();
        let inFlight = false;
        const timer = setInterval(async () => {
            if (inFlight || readyTimer !== timer) return;
            inFlight = true;
            try {
                const r = await fetch(BIO + '/status');
                if (!r.ok) { stopReadyPoll(); return; }        // program lama: tanpa /status
                const d = await r.json();
                if (readyTimer !== timer) return;
                realSignal = true;
                if (d.state === 'starting') stateText = 'sedang dibuka';
                else if (d.state === 'logging_in') stateText = 'sedang login otomatis';
                else if (d.state === 'ready') {
                    stopReadyPoll(); stopLoading();
                    show('Siap. Silakan lakukan verifikasi sekarang. '
                       + 'Aplikasi ditutup otomatis setelah verifikasi berhasil.', 'ok');
                } else if (d.state === 'error') {
                    stopReadyPoll(); stopWatch(); stopLoading();
                    phase = 'input'; refresh();
                    show('Verifikasi tidak dapat dibuka: ' + (d.message || 'terjadi kesalahan') + '\n'
                       + 'Silakan coba lagi atau hubungi petugas.', 'err');
                }
            } catch (e) {
                stopReadyPoll();                                // tidak terjangkau: pakai perkiraan waktu
            } finally {
                inFlight = false;
            }
        }, 500);
        readyTimer = timer;
    }

    function stopLoading() {
        stopReadyPoll();
        if (loader) { clearInterval(loader); loader = null; }
        loadingEl.style.display = 'none';
        loadingBar.style.width = '0';
        refresh();
    }
    function startLoading(label, estSec) {
        stopLoading();
        const t0 = Date.now();
        loadingEl.style.display = 'block';
        const tick = () => {
            const s = (Date.now() - t0) / 1000;
            loadingBar.style.width = Math.min(95, (s / estSec) * 95) + '%';
            loadingText.textContent = (stateText || s < estSec)
                ? label + ' ' + (stateText || 'sedang disiapkan') + ' (' + Math.floor(s) + ' dtk). Mohon tunggu, jangan sentuh layar atau keyboard.'
                : label + ' hampir siap. Mohon tunggu sebentar.';
            // Batas aman bila tidak ada sinyal asli; dengan sinyal asli, program punya batas waktunya sendiri.
            if (!realSignal && s > estSec + 20) stopLoading();
        };
        loader = setInterval(tick, 250);
        tick();
        refresh();
    }

    // ---- Auto-close: cek status ke Laravel (-> vClaim) tiap 5 detik ----
    function stopWatch() {
        if (watcher) { clearInterval(watcher.timer); watcher = null; }
    }
    function startWatch(noka, stopKey) {
        stopWatch();
        const started = Date.now();
        let inFlight = false;
        const w = { timer: null };
        watcher = w;
        w.timer = setInterval(async () => {
            if (inFlight) return;
            if (Date.now() - started > MAX_MS) {
                stopWatch(); stopLoading(); phase = 'input'; refresh();
                show('Waktu verifikasi habis (3 menit). Aplikasi tidak ditutup otomatis; '
                   + 'petugas dapat menutupnya dengan tombol Tutup.', 'err');
                return;
            }
            inFlight = true;
            try {
                const r = await fetch(STATUS_URL + '/' + encodeURIComponent(noka), { headers: { 'Accept': 'application/json' } });
                const data = await r.json();
                if (watcher !== w) return;                      // dibatalkan
                if (r.ok && data.valid) {
                    stopWatch(); stopLoading();
                    await fetch(BIO + actions[stopKey].path).catch(() => {});
                    phase = 'done'; refresh();
                    show('Verifikasi berhasil. Aplikasi sudah ditutup otomatis.', 'ok');
                    againEl.style.display = 'block';
                } else if (!r.ok) {
                    stopWatch(); stopLoading(); phase = 'input'; refresh();
                    show('Status verifikasi belum bisa dicek: ' + (data.message || ('HTTP ' + r.status))
                       + '\nAplikasi tidak ditutup otomatis; petugas dapat menutupnya dengan tombol Tutup.', 'err');
                }
            } catch (e) {
                /* gangguan jaringan sesaat: coba lagi pada putaran berikutnya */
            } finally {
                inFlight = false;
            }
        }, POLL_MS);
    }

    // ---- Panggilan ke AutoBiometrik ----
    async function call(key) {
        const a = actions[key];
        let url = BIO + a.path;
        let nokaValue = null;

        if (!a.needNoka) { stopWatch(); stopLoading(); if (phase === 'verify') phase = 'input'; }

        if (a.needNoka) {
            if (!valid()) {
                show('Nomor BPJS harus 13 digit angka.', 'err');
                return;
            }
            nokaValue = nokaEl.value;
            url += '?no_peserta=' + encodeURIComponent(nokaValue);
            stopWatch();
        }

        busy = true; refresh();
        show('Menjalankan ' + a.label.toLowerCase() + '...');
        try {
            let res;
            try {
                res = await fetch(url);
            } catch (e) {
                show('Tidak dapat menghubungi program verifikasi.\n'
                   + 'Minta petugas memastikan autobiometrik.exe berjalan di komputer ini.', 'err');
                return;
            }
            const text = (await res.text()).trim();
            if (res.ok) {
                if (nokaValue) {
                    phase = 'verify';
                    startWatch(nokaValue, key === 'frista' ? 'stop-frista' : 'stop-finger');
                    startLoading(a.label, EST_SEC[key]);
                    pollReady();
                    show('Setelah siap, ikuti petunjuk verifikasi di layar. '
                       + 'Aplikasi ditutup otomatis setelah verifikasi berhasil.', 'info');
                } else {
                    show(a.label + ': ' + text, 'ok');
                }
            } else if (!a.needNoka && res.status === 404) {
                show(a.label + ': aplikasi sudah tertutup atau tidak sedang berjalan.', 'ok');
            } else {
                show(a.label + ' gagal (HTTP ' + res.status + '): ' + text, 'err');
            }
        } finally {
            busy = false; refresh();
        }
    }
    [...openBtns, ...stopBtns].forEach(b => b.addEventListener('click', () => call(b.dataset.action)));

    // ---- Pasien berikutnya ----
    againEl.addEventListener('click', () => {
        phase = 'input';
        nokaEl.value = '';
        againEl.style.display = 'none';
        hideStatus();
        refresh();
    });

    refresh();
})();
</script>
</body>
</html>
