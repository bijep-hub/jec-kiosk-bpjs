<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics</title>
    <style>
        :root {
            --jec-navy: #064d77;                         /* biru huruf "JEC" pada logo (diukur dari logo) */
            --jec-blue: #2080c8;                         /* biru muda pada logo JEC */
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
            background: var(--jec-navy);
        }
        .side::after {                                   /* cincin halus: satu-satunya hiasan */
            content: ""; position: absolute; left: -140px; bottom: -140px; width: 440px; height: 440px;
            border-radius: 50%; pointer-events: none;
            background: repeating-radial-gradient(circle, transparent 0 22px, rgba(255,255,255,.09) 22px 24px);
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
        .side .sub { margin: 10px 0 0; color: #b9d6ea; font-size: .95rem; }

        .steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 6px; counter-reset: s; }
        .steps li {
            display: grid; grid-template-columns: 38px 1fr; gap: 14px; align-items: center;
            padding: 12px 14px; border-radius: 14px; color: #a9cbe3;
            transition: background .2s, color .2s;
        }
        .steps li::before {
            counter-increment: s; content: counter(s);
            width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center;
            font-family: var(--display); font-size: 1.1rem; border: 2px solid #4f8bb0;
        }
        .steps li.active { background: rgba(255,255,255,.1); color: #fff; }
        .steps li.active::before { background: var(--amber); border-color: var(--amber); color: var(--ink); font-weight: 700; }
        .steps li.done { color: #dcecf7; }
        .steps li.done::before { content: "\2713"; background: var(--ok); border-color: var(--ok); color: #fff; font-weight: 700; }
        .steps b { display: block; font-weight: 600; }
        .steps span { font-size: .85rem; opacity: .85; }
        .help { margin-top: auto; font-size: .9rem; color: #b9d6ea; }
        .ver { margin-top: 10px; font-size: .7rem; color: #8fb5d0; opacity: .8; letter-spacing: .02em; }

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

        #sepframe { position: fixed; inset: 0; z-index: 20; display: none; flex-direction: column; background: var(--mist); }
        #sepframe .bar2 { display: flex; align-items: center; gap: 16px; padding: 10px 18px; background: var(--ink); color: #fff; }
        #sepframe .bar2 strong { font-family: var(--display); font-weight: 600; font-size: 1.2rem; }
        #sepframe .left { margin-left: auto; font-variant-numeric: tabular-nums; color: #cfe3e9; }
        #sepframe .left.warn { color: var(--amber); font-weight: 700; }
        #sepdone { min-width: 150px; height: 52px; border-radius: 14px; border: 0; background: var(--ok); color: #fff; font-weight: 700; font-size: 1.1rem; cursor: pointer; }
        #sepdone:hover { filter: brightness(1.1); }
        #sepframe iframe { flex: 1; width: 100%; border: 0; background: #fff; }
        .topbar { display: flex; justify-content: flex-end; align-items: center; gap: 14px; margin-bottom: -6px; }
        .lang { display: flex; border: 1.5px solid var(--line); border-radius: 12px; overflow: hidden; background: var(--paper); }
        .lang button { min-width: 64px; height: 46px; border: 0; background: transparent; font-weight: 600; cursor: pointer; color: var(--muted); }
        .lang button[aria-pressed="true"] { background: var(--ink); color: #fff; }
        .badge-test { margin-right: auto; padding: 8px 14px; border-radius: 10px; background: #fff3cd; border: 1px solid var(--amber); color: #6b4e00; font-weight: 600; font-size: .9rem; }
        .badge-test[hidden] { display: none; }
        .err-code { display: block; margin-top: 6px; font-size: .85rem; opacity: .8; }
        .rightcol { display: grid; gap: 22px; align-content: start; min-width: 0; }
        .umum {
            display: grid; grid-template-columns: 52px 1fr; gap: 18px; align-items: center; text-align: left;
            width: 100%; padding: 16px 24px; border-radius: 20px; cursor: pointer;
            border: 2px solid #043a5a; background: var(--jec-navy); color: #fff;
            box-shadow: 0 6px 18px rgba(6,77,119,.35);
        }
        .umum[hidden] { display: none; }
        .umum svg { width: 48px; height: 48px; color: #fff; }
        .umum > span { display: grid; gap: 2px; }
        .umum strong { display: block; font-family: var(--display); font-weight: 800; font-size: 1.35rem; line-height: 1.2; letter-spacing: .01em; }
        .umum small { font-size: .95rem; font-weight: 600; line-height: 1.3; color: rgba(255,255,255,.95); }
        .umum:hover:not(:disabled) { background: #0a5f94; }
        .umum:active:not(:disabled) { transform: scale(.985); }
        .umum:disabled { opacity: .4; cursor: not-allowed; box-shadow: none; }
        #donebtn {
            display: none; margin-top: 14px; width: 100%; height: 64px; border-radius: 16px; cursor: pointer;
            border: 2px solid var(--ok); background: var(--ok); color: #fff; font-weight: 700; font-size: 1.2rem;
        }
        #donebtn:hover:not(:disabled) { filter: brightness(1.08); }
        #donebtn:disabled { opacity: .45; cursor: not-allowed; }
        #sep {
            display: none; margin-top: 14px; width: 100%; height: 60px; border-radius: 16px; cursor: pointer;
            border: 2px solid var(--ink); background: var(--ink); color: #fff; font-weight: 600; font-size: 1.1rem;
        }
        #sep:hover { background: var(--teal); }
        #again.secondary { background: transparent; color: var(--ok); }
        #idlebar {
            position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%); z-index: 10; display: none;
            max-width: min(92vw, 640px); padding: 14px 22px; border-radius: 14px;
            background: var(--amber); color: var(--ink); font-weight: 600; text-align: center;
            box-shadow: 0 8px 28px rgba(12,45,58,.28);
        }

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
            <h1 data-t="title">Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics</h1>
            <p class="sub" data-t="sub">Verifikasi peserta BPJS Kesehatan</p>
        </div>

        <ol class="steps" id="steps" data-t-aria="steps_aria" aria-label="Langkah pendaftaran">
            <li class="active" data-step="1"><div><b data-t="s1t">Masukkan nomor</b><span data-t="s1d">Nomor kartu BPJS 13 digit</span></div></li>
            <li data-step="2"><div><b data-t="s2t">Pilih verifikasi</b><span data-t="s2d">Wajah atau sidik jari</span></div></li>
            <li data-step="3"><div><b data-t="s3t">Lakukan verifikasi</b><span data-t="s3d">Ikuti petunjuk di layar</span></div></li>
        </ol>

        <p class="help" data-t="help">Butuh bantuan? Hubungi petugas pendaftaran.</p>
        <p class="ver">web v{{ config('services.anjungan.version') }} &middot; <span id="exever">exe &ndash;</span></p>
    </aside>

    <main class="main">
        <div class="topbar">
            <span class="badge-test" id="badge-test" data-t="fake" hidden></span>
            <div class="lang" role="group" aria-label="Bahasa / Language">
                <button type="button" data-lang="id" aria-pressed="true">ID</button>
                <button type="button" data-lang="en" aria-pressed="false">EN</button>
            </div>
        </div>
        <div class="panels">

            <section class="panel" aria-labelledby="h-nomor">
                <h2 id="h-nomor" data-t="h_nomor">Nomor kartu BPJS</h2>
                <p class="hint" data-t="hint_nomor">Nomor tertera di kartu BPJS atau aplikasi Mobile JKN.</p>

                <div class="display">
                    <input id="noka" type="text" inputmode="none" maxlength="13" autocomplete="off"
                           placeholder="Ketuk angka di bawah" data-t-ph="ph" data-t-aria="noka_aria" aria-label="Nomor kartu BPJS, 13 digit">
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
                    <button type="button" class="key fn" data-key="clear" data-t="clear">Hapus semua</button>
                    <button type="button" class="key" data-key="0">0</button>
                    <button type="button" class="key fn" data-key="back" data-t-aria="back_aria" aria-label="Hapus satu angka"><span aria-hidden="true">&#9003;</span> <span data-t="back">Hapus</span></button>
                </div>
            </section>

            <div class="rightcol">
            <section class="panel" aria-labelledby="h-metode">
                <h2 id="h-metode" data-t="h_metode">Cara verifikasi</h2>
                <p class="hint" data-t="hint_metode">Pilih satu setelah nomor lengkap.</p>

                <div class="methods">
                    <button type="button" class="method face" data-action="frista">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 16V9a3 3 0 0 1 3-3h7M32 6h7a3 3 0 0 1 3 3v7M42 32v7a3 3 0 0 1-3 3h-7M16 42H9a3 3 0 0 1-3-3v-7"/>
                            <path d="M18 20v3M30 20v3M24 20v7h-2.5M17.5 32c1.8 2 4 3 6.5 3s4.7-1 6.5-3"/>
                        </svg>
                        <span><strong data-t="face">Verifikasi wajah</strong><small data-t="face_d">Hadapkan wajah ke kamera</small></span>
                    </button>
                    <button type="button" class="method finger" data-action="finger">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M24 7C14.6 7 8 14 8 23v5"/>
                            <path d="M24 13c-6 0-10 4.6-10 10v7M24 19c-2.8 0-4.5 2.2-4.5 4.5V33"/>
                            <path d="M24 7c9.4 0 16 7 16 16v4c0 5-1.4 9-3.4 12"/>
                            <path d="M32 23c0-4.4-3.6-8-8-8M32 23v6c0 3-.8 5.6-2 8M26.5 24v8c0 2-.4 4-1.2 6"/>
                        </svg>
                        <span><strong data-t="finger">Verifikasi sidik jari</strong><small data-t="finger_d">Letakkan jari di alat pemindai</small></span>
                    </button>
                </div>

                <div id="loading" role="status" aria-live="polite">
                    <div class="top"><div class="spin"></div><div id="loading-text"></div></div>
                    <div class="bar"><i id="loading-bar"></i></div>
                </div>

                <div id="status" role="status" aria-live="polite"></div>
                <button type="button" id="donebtn" data-t="done_btn">Saya sudah selesai</button>
                <button type="button" id="sep" data-t="sep">Lanjut ke pendaftaran</button>
                <button type="button" id="again" data-t="again">Pasien berikutnya</button>
            </section>
            <button type="button" class="umum" id="umum" hidden>
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="24" cy="16" r="7"/><path d="M10 40c0-8 6-13 14-13s14 5 14 13"/>
                </svg>
                <span><strong data-t="umum_t">Pasien umum atau asuransi</strong><small data-t="umum_d">Tanpa nomor BPJS</small></span>
            </button>
            </div>
        </div>


        <div class="staff">
            <span class="lbl" data-t="staff">Petugas:</span>
            <button type="button" class="ghost" data-action="stop-frista" data-t="a_stop_frista">Tutup Frista</button>
            <button type="button" class="ghost" data-action="stop-finger" data-t="a_stop_finger">Tutup Fingerprint</button>
        </div>
    </main>
</div>
<div id="sepframe" role="dialog" aria-modal="true" aria-labelledby="sepframe-title">
    <div class="bar2">
        <strong id="sepframe-title" data-t="frame_title">Pendaftaran Mandiri</strong>
        <span class="left" id="sepleft"></span>
        <button type="button" id="sepdone" data-t="frame_done">Selesai</button>
    </div>
    <iframe id="sepiframe" title="Pendaftaran Mandiri" src="about:blank"></iframe>
</div>
<div id="idlebar" role="alert"></div>

<script>
(() => {
    const BIO = @json(rtrim($bioUrl, '/'));

    // Versi program JEC Biometrik (exe), dibaca dari /health; "exe -" bila program belum berjalan.
    async function showExeVersion() {
        const el = document.getElementById('exever');
        try {
            const r = await fetch(BIO + '/health', {cache: 'no-store'});
            const j = await r.json();
            el.textContent = 'exe v' + (j.version || '?');
        } catch (e) {
            el.textContent = 'exe \u2013';
        }
    }
    showExeVersion();
    setInterval(showExeVersion, 30000);
    const STATUS_URL = @json(url('/biometrik/status'));
    const CFG = @json($cfg);                         // idle, done, sepUrl, sepAuto, lang, fake

    // ---------------------------------------------------------------- Teks (ID / EN)
    const I18N = {
        id: {
            title: 'Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics',
            sub: 'Verifikasi peserta BPJS Kesehatan',
            s1t: 'Masukkan nomor', s1d: 'Nomor kartu BPJS 13 digit',
            s2t: 'Pilih verifikasi', s2d: 'Wajah atau sidik jari',
            s3t: 'Lakukan verifikasi', s3d: 'Ikuti petunjuk di layar',
            help: 'Butuh bantuan? Hubungi petugas pendaftaran.',
            steps_aria: 'Langkah pendaftaran',
            fake: 'MODE UJI: hasil ini bukan data BPJS',
            h_nomor: 'Nomor kartu BPJS',
            hint_nomor: 'Ketik nomor di kartu BPJS atau aplikasi Mobile JKN, atau pindai barcode/QR kartu dengan alat pemindai.',
            ph: 'Ketuk angka di bawah',
            noka_aria: 'Nomor kartu BPJS, 13 digit',
            clear: 'Hapus semua', back: 'Hapus', back_aria: 'Hapus satu angka',
            count_hint: 'Isi 13 digit angka', count_full: 'Nomor lengkap',
            h_metode: 'Cara verifikasi', hint_metode: 'Pilih satu setelah nomor lengkap.',
            face: 'Verifikasi wajah', face_d: 'Hadapkan wajah ke kamera',
            finger: 'Verifikasi sidik jari', finger_d: 'Letakkan jari di alat pemindai',
            again: 'Pasien berikutnya', sep: 'Lanjut ke pendaftaran',
            staff: 'Petugas:', a_stop_frista: 'Tutup Frista', a_stop_finger: 'Tutup Fingerprint',
            a_frista: 'Verifikasi wajah', a_finger: 'Verifikasi sidik jari',
            code: 'Kode',
            done_btn: 'Lanjut ke pendaftaran',
            after_start_manual: 'Setelah siap, ikuti petunjuk verifikasi di layar. Tekan "Lanjut ke pendaftaran" setelah verifikasi selesai.',
            ready_manual: 'Siap. Lakukan verifikasi sekarang, lalu tekan "Lanjut ke pendaftaran".',
            umum_t: 'Pasien umum atau asuransi', umum_d: 'Tanpa nomor BPJS',
            frame_title: 'Pendaftaran Mandiri', frame_done: 'Selesai',
            frame_left: 'Sisa waktu {m}:{s}',
            frame_warn: 'Sesi berakhir dalam {n} detik. Tekan Selesai bila sudah selesai.',
            running: 'Menjalankan {label}...',
            load_prep: '{label} {state} ({s} dtk). Mohon tunggu, jangan sentuh layar atau keyboard.',
            load_almost: '{label} hampir siap. Mohon tunggu sebentar.',
            st_starting: 'sedang dibuka', st_login: 'sedang login otomatis', st_default: 'sedang disiapkan',
            after_start: 'Setelah siap, ikuti petunjuk verifikasi di layar. Aplikasi ditutup otomatis setelah verifikasi berhasil.',
            ready: 'Siap. Silakan lakukan verifikasi sekarang. Aplikasi ditutup otomatis setelah verifikasi berhasil.',
            scanned: 'Kartu terbaca. Pilih cara verifikasi.',
            ok_loket: 'Verifikasi selesai. Aplikasi sudah ditutup otomatis. Silakan lanjut ke loket pendaftaran.',
            ok_sep: 'Verifikasi selesai. Anda akan diarahkan ke pendaftaran dalam {n} detik.',
            ok_sep_manual: 'Verifikasi selesai. Tekan tombol di bawah untuk lanjut ke pendaftaran.',
            stop_done: '{label}: aplikasi sudah ditutup.',
            stop_none: '{label}: aplikasi sudah tertutup atau tidak sedang berjalan.',
            idle_warn: 'Layar akan kembali ke awal dalam {n} detik. Sentuh layar untuk melanjutkan.',
            idle_warn_done: 'Layar akan kembali ke awal dalam {n} detik.',
            // Pesan error untuk pasien (rincian teknis hanya di konsol browser petugas)
            e01: 'Alat verifikasi di komputer ini belum siap. Mohon hubungi petugas.',
            e02: 'Komputer ini belum diizinkan memakai alat verifikasi. Mohon hubungi petugas.',
            e03: 'Alat verifikasi sedang dipakai. Tunggu sebentar, lalu coba lagi.',
            e04: 'Nomor kartu tidak valid. Periksa kembali 13 digit angkanya.',
            e05: 'Aplikasi verifikasi gagal dibuka. Silakan coba lagi. Bila tetap gagal, hubungi petugas.',
            e06: 'Waktu verifikasi habis (3 menit). Silakan mulai lagi atau hubungi petugas.',
            e07: 'Layanan BPJS sedang tidak dapat dihubungi. Mohon hubungi petugas.',
            e08: 'Layanan verifikasi belum disiapkan. Mohon hubungi petugas.',
            e10: 'Kode kartu tidak dikenali. Pindai ulang kartu, atau ketik nomornya.',
            e99: 'Terjadi gangguan. Mohon hubungi petugas.',
        },
        en: {
            title: 'JEC Eye Hospital and Clinics Self-Registration Kiosk',
            sub: 'BPJS Kesehatan member verification',
            s1t: 'Enter number', s1d: '13-digit BPJS card number',
            s2t: 'Choose verification', s2d: 'Face or fingerprint',
            s3t: 'Verify', s3d: 'Follow the on-screen guide',
            help: 'Need help? Please ask the registration staff.',
            steps_aria: 'Registration steps',
            fake: 'TEST MODE: this result is not BPJS data',
            h_nomor: 'BPJS card number',
            hint_nomor: 'Type the number on your BPJS card or Mobile JKN app, or scan the card barcode/QR with the scanner.',
            ph: 'Tap the digits below',
            noka_aria: 'BPJS card number, 13 digits',
            clear: 'Clear all', back: 'Delete', back_aria: 'Delete one digit',
            count_hint: 'Enter 13 digits', count_full: 'Number complete',
            h_metode: 'Verification method', hint_metode: 'Choose one after the number is complete.',
            face: 'Face verification', face_d: 'Face the camera',
            finger: 'Fingerprint verification', finger_d: 'Place your finger on the scanner',
            again: 'Next patient', sep: 'Continue to registration',
            staff: 'Staff:', a_stop_frista: 'Close Frista', a_stop_finger: 'Close Fingerprint',
            a_frista: 'Face verification', a_finger: 'Fingerprint verification',
            code: 'Code',
            done_btn: 'Continue to registration',
            after_start_manual: 'When it is ready, follow the on-screen instructions. Press "Continue to registration" when verification is done.',
            ready_manual: 'Ready. Please verify now, then press "Continue to registration".',
            umum_t: 'Private or insurance patient', umum_d: 'No BPJS number needed',
            frame_title: 'Self Registration', frame_done: 'Done',
            frame_left: 'Time left {m}:{s}',
            frame_warn: 'The session ends in {n} seconds. Press Done when you have finished.',
            running: 'Starting {label}...',
            load_prep: '{label} {state} ({s} s). Please wait and do not touch the screen or keyboard.',
            load_almost: '{label} is almost ready. Please wait a moment.',
            st_starting: 'is opening', st_login: 'is signing in automatically', st_default: 'is getting ready',
            after_start: 'When it is ready, follow the on-screen instructions. The app closes automatically after successful verification.',
            ready: 'Ready. Please verify now. The app closes automatically after successful verification.',
            scanned: 'Card scanned. Choose a verification method.',
            ok_loket: 'Verification complete. The app was closed automatically. Please continue to the registration counter.',
            ok_sep: 'Verification complete. You will be taken to registration in {n} seconds.',
            ok_sep_manual: 'Verification complete. Press the button below to continue to registration.',
            stop_done: '{label}: the app was closed.',
            stop_none: '{label}: the app is already closed or not running.',
            idle_warn: 'The screen will return to the start in {n} seconds. Touch the screen to continue.',
            idle_warn_done: 'The screen will return to the start in {n} seconds.',
            e01: 'The verification tool on this computer is not ready. Please contact the staff.',
            e02: 'This computer is not allowed to use the verification tool. Please contact the staff.',
            e03: 'The verification tool is in use. Please wait a moment and try again.',
            e04: 'The card number is not valid. Please check the 13 digits.',
            e05: 'The verification app could not be opened. Please try again. If it keeps failing, contact the staff.',
            e06: 'Verification timed out (3 minutes). Please start again or contact the staff.',
            e07: 'The BPJS service cannot be reached right now. Please contact the staff.',
            e08: 'The verification service has not been set up. Please contact the staff.',
            e10: 'The card code was not recognised. Scan the card again, or type the number.',
            e99: 'Something went wrong. Please contact the staff.',
        },
    };
    let lang = CFG.lang;
    const t = (k, v = {}) => (I18N[lang][k] ?? I18N.id[k] ?? k).replace(/\{(\w+)\}/g, (_, n) => v[n] ?? '');

    // ---------------------------------------------------------------- Elemen
    const nokaEl = document.getElementById('noka');
    const statusEl = document.getElementById('status');
    const againEl = document.getElementById('again');
    const sepEl = document.getElementById('sep');
    const doneBtn = document.getElementById('donebtn');
    const umumBtn = document.getElementById('umum');
    const MANUAL = CFG.verifyMode !== 'vclaim';
    const idleEl = document.getElementById('idlebar');
    const countEl = document.getElementById('count');
    const countN = document.getElementById('count-n');
    const countHint = document.getElementById('count-hint');
    const keyBtns = [...document.querySelectorAll('.key')];
    const openBtns = [...document.querySelectorAll('[data-action="frista"],[data-action="finger"]')];
    const stopBtns = [...document.querySelectorAll('[data-action^="stop-"]')];
    const stepEls = [...document.querySelectorAll('#steps li')];
    const langBtns = [...document.querySelectorAll('[data-lang]')];

    // Aksi -> path di JEC Biometrik. needNoka = perlu nomor peserta.
    const actions = {
        'frista':      { path: '/run_exe',         needNoka: true,  labelKey: 'a_frista' },
        'finger':      { path: '/run_finger_exe',  needNoka: true,  labelKey: 'a_finger' },
        'stop-frista': { path: '/stop_exe',        needNoka: false, labelKey: 'a_stop_frista' },
        'stop-finger': { path: '/stop_finger_exe', needNoka: false, labelKey: 'a_stop_finger' },
    };
    const EST_SEC = { 'frista': 12, 'finger': 8 };   // perkiraan detik sampai aplikasi siap
    const POLL_MS = 5000, MAX_MS = 180000;           // berhenti menunggu verifikasi setelah 3 menit
    const MAX_FAILS = 3;                             // gagal cek vClaim berturut-turut sebelum menyerah

    let phase = 'input';                             // input | verify | done
    let busy = false, loader = null, watcher = null, lastNoka = '';
    let currentStop = null, manualTimer = null, verifiedTimer = null;
    let lastAct = Date.now();
    const touch = () => { lastAct = Date.now(); };

    const valid = () => /^\d{13}$/.test(nokaEl.value);

    // ---------------------------------------------------------------- Pesan status
    let st = null;                                   // {key, cls, vars, code}: disimpan agar ikut berganti bahasa
    function renderStatus() {
        if (!st) { statusEl.style.display = 'none'; return; }
        statusEl.textContent = t(st.key, st.vars);
        statusEl.className = st.cls || '';
        if (st.code) {
            const c = document.createElement('span');
            c.className = 'err-code';
            c.textContent = t('code') + ': ' + st.code;
            statusEl.appendChild(c);
        }
        statusEl.style.display = 'block';
    }
    function show(key, cls, vars, code) { st = { key, cls, vars, code }; renderStatus(); touch(); }
    // Error untuk pasien: pesan ramah + kode singkat. Rincian teknis hanya ke konsol (untuk petugas).
    function fail(code, detail) {
        if (detail) console.warn('[anjungan] ' + code + ':', detail);
        show(code.toLowerCase(), 'err', {}, code);
    }
    function hideStatus() { st = null; renderStatus(); }

    // ---------------------------------------------------------------- Bahasa
    function applyLang() {
        document.documentElement.lang = lang;
        document.querySelectorAll('[data-t]').forEach(el => el.textContent = t(el.dataset.t));
        document.querySelectorAll('[data-t-ph]').forEach(el => el.placeholder = t(el.dataset.tPh));
        document.querySelectorAll('[data-t-aria]').forEach(el => el.setAttribute('aria-label', t(el.dataset.tAria)));
        langBtns.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.lang === lang)));
        renderStatus();
        refresh();
    }
    langBtns.forEach(b => b.addEventListener('click', () => { lang = b.dataset.lang; touch(); applyLang(); }));

    // ---------------------------------------------------------------- Tampilan
    function refresh() {
        const n = nokaEl.value.length;
        const locked = busy || !!loader || phase !== 'input';

        countN.textContent = n + ' / 13';
        countEl.classList.toggle('full', n === 13);
        countHint.textContent = t(n === 13 ? 'count_full' : 'count_hint');

        nokaEl.readOnly = locked;
        keyBtns.forEach(k => k.disabled = locked);
        openBtns.forEach(b => b.disabled = !valid() || locked);
        stopBtns.forEach(b => b.disabled = busy);
        doneBtn.style.display = (MANUAL && phase === 'verify') ? 'block' : 'none';
        doneBtn.disabled = !!loader || busy;           // aktif setelah aplikasi siap
        umumBtn.disabled = locked;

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

    // ---------------------------------------------------------------- Keypad dan keyboard
    function typeKey(k) {
        if (nokaEl.readOnly) return;
        let v = nokaEl.value;
        if (k === 'clear') v = '';
        else if (k === 'back') v = v.slice(0, -1);
        else if (v.length < 13) v += k;
        nokaEl.value = v;
        hideStatus(); touch(); refresh();
    }
    keyBtns.forEach(k => k.addEventListener('click', () => typeKey(k.dataset.key)));
    nokaEl.addEventListener('input', () => {
        nokaEl.value = nokaEl.value.replace(/\D/g, '').slice(0, 13);
        touch(); refresh();
    });

    // ---------------------------------------------------------------- Pemindai barcode/QR
    // Pemindai USB bertindak sebagai keyboard: mengetik sangat cepat lalu menekan Enter.
    // Rentetan cepat (>= 3 karakter berjarak <= 40 md) diperlakukan sebagai hasil pindai, bukan ketikan orang.
    let sb = '', sLast = 0, sFast = 0;
    function handleScan(raw) {
        const m = raw.match(/(?<!\d)\d{13}(?!\d)/);              // QR boleh berisi teks lain di sekitar nomor
        const noka = m ? m[0] : (raw.replace(/\D/g, '').length === 13 ? raw.replace(/\D/g, '') : null);
        if (!noka) { fail('E10', 'isi pindaian: ' + raw.slice(0, 40)); return; }
        nokaEl.value = noka;
        show('scanned', 'ok');
        refresh();
    }
    document.addEventListener('keydown', e => {
        if (phase !== 'input' || busy || loader) return;
        if (e.ctrlKey || e.altKey || e.metaKey) return;
        const now = performance.now();
        if (e.key === 'Enter') {
            const isScan = sFast >= 3 && sb.length >= 8;
            if (isScan) { e.preventDefault(); e.stopPropagation(); handleScan(sb); }
            sb = ''; sFast = 0;
            return;
        }
        if (e.key.length !== 1) return;
        const gap = now - sLast; sLast = now;
        if (sb && gap > 100) { sb = ''; sFast = 0; }
        if (sb && gap <= 40) sFast++;
        sb += e.key;
        if (sFast >= 3) e.preventDefault();                      // jangan bocor ke tombol/kolom yang sedang fokus
    }, true);

    // ---------------------------------------------------------------- Indikator tunggu
    const loadingEl = document.getElementById('loading');
    const loadingText = document.getElementById('loading-text');
    const loadingBar = document.getElementById('loading-bar');
    let readyTimer = null, realSignal = false, stateKey = null;

    function stopReadyPoll() {
        if (readyTimer) { clearInterval(readyTimer); readyTimer = null; }
        realSignal = false; stateKey = null;
    }
    function pollReady() {
        stopReadyPoll();
        let inFlight = false;
        const timer = setInterval(async () => {
            if (inFlight || readyTimer !== timer) return;
            inFlight = true;
            try {
                const r = await fetch(BIO + '/status');
                if (!r.ok) { stopReadyPoll(); return; }           // program lama: tanpa /status
                const d = await r.json();
                if (readyTimer !== timer) return;
                realSignal = true;
                if (d.state === 'starting') stateKey = 'st_starting';
                else if (d.state === 'logging_in') stateKey = 'st_login';
                else if (d.state === 'ready') {
                    stopReadyPoll(); stopLoading();
                    show(MANUAL ? 'ready_manual' : 'ready', 'ok');
                } else if (d.state === 'error') {
                    stopReadyPoll(); stopWatch(); stopLoading();
                    phase = 'input'; refresh();
                    fail('E05', d.message);
                }
            } catch (e) {
                stopReadyPoll();                                  // tidak terjangkau: pakai perkiraan waktu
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
    function startLoading(labelKey, estSec) {
        stopLoading();
        const t0 = Date.now();
        loadingEl.style.display = 'block';
        const tick = () => {
            const s = (Date.now() - t0) / 1000;
            const label = t(labelKey);
            loadingBar.style.width = Math.min(95, (s / estSec) * 95) + '%';
            loadingText.textContent = (stateKey || s < estSec)
                ? t('load_prep', { label, state: t(stateKey || 'st_default'), s: Math.floor(s) })
                : t('load_almost', { label });
            if (!realSignal && s > estSec + 20) stopLoading();
        };
        loader = setInterval(tick, 250);
        tick();
        refresh();
    }

    // ---------------------------------------------------------------- Setelah verifikasi berhasil
    let sepTimer = null;
    function clearSep() { if (sepTimer) { clearInterval(sepTimer); sepTimer = null; } sepEl.style.display = 'none'; }
    const frameEl = document.getElementById('sepframe');
    const iframeEl = document.getElementById('sepiframe');
    const leftEl = document.getElementById('sepleft');
    let frameTimer = null;

    function closeFrame() {
        if (frameTimer) { clearInterval(frameTimer); frameTimer = null; }
        frameEl.style.display = 'none';
        iframeEl.src = 'about:blank';                              // kosongkan sesi pasien di dalam bingkai
        resetAll();
    }
    function openFrame(url) {
        phase = 'frame'; refresh(); hideIdle();
        iframeEl.src = url;
        frameEl.style.display = 'flex';
        const end = Date.now() + CFG.sepMax * 1000;
        const tick = () => {
            const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
            leftEl.textContent = left <= 30
                ? t('frame_warn', { n: left })
                : t('frame_left', { m: Math.floor(left / 60), s: String(left % 60).padStart(2, '0') });
            leftEl.classList.toggle('warn', left <= 30);
            if (left <= 0) closeFrame();
        };
        frameTimer = setInterval(tick, 1000);
        tick();
        document.getElementById('sepdone').focus();
    }
    document.getElementById('sepdone').addEventListener('click', closeFrame);

    function goSep() {
        clearSep();
        const url = CFG.sepUrl.split('{noka}').join(encodeURIComponent(lastNoka));
        if (CFG.sepMode === 'redirect') location.href = url; else openFrame(url);
    }
    function finishOk() {
        phase = 'done'; refresh(); touch();
        againEl.style.display = 'block';
        if (!CFG.sepUrl) { show('ok_loket', 'ok'); return; }
        sepEl.style.display = 'block';
        if (CFG.sepAuto <= 0) { show('ok_sep_manual', 'ok'); return; }
        let n = CFG.sepAuto;
        show('ok_sep', 'ok', { n });
        sepTimer = setInterval(() => {
            n--;
            if (n <= 0) { goSep(); return; }
            show('ok_sep', 'ok', { n });
        }, 1000);
    }
    sepEl.addEventListener('click', goSep);

    // Verifikasi terdeteksi otomatis: pasien melihat hasil di aplikasi selama sepAuto detik (bawaan 2),
    // lalu aplikasi ditutup dan pendaftaran terbuka. Total waktu = sepAuto detik, bukan ditambah jeda lain.
    function autoToRegistration(stopKey) {
        phase = 'done'; refresh(); touch();
        againEl.style.display = 'block';
        sepEl.style.display = 'block';
        let n = CFG.sepAuto;
        show('ok_sep', 'ok', { n });
        sepTimer = setInterval(async () => {
            n--;
            if (n > 0) { show('ok_sep', 'ok', { n }); return; }
            clearInterval(sepTimer); sepTimer = null;
            await fetch(BIO + actions[stopKey].path).catch(() => {});
            goSep();
        }, 1000);
    }

    // ---------------------------------------------------------------- Auto-close: cek vClaim via Laravel
    function stopWatch() {
        if (watcher) { clearInterval(watcher.timer); watcher = null; }
        if (manualTimer) { clearTimeout(manualTimer); manualTimer = null; }
        if (verifiedTimer) { clearInterval(verifiedTimer); verifiedTimer = null; }
    }

    // Penutupan otomatis: JEC Biometrik memantau jendela aplikasi dan menandai "verified" saat hasil muncul
    // (pola diatur di config.json komputer anjungan). Bila tidak diatur, tombol "Saya sudah selesai" tetap bisa dipakai.
    function startVerifiedPoll(stopKey) {
        if (verifiedTimer) clearInterval(verifiedTimer);
        let inFlight = false;
        const timer = setInterval(async () => {
            if (inFlight || verifiedTimer !== timer) return;
            inFlight = true;
            try {
                const r = await fetch(BIO + '/status');
                if (!r.ok) return;
                const d = await r.json();
                if (verifiedTimer !== timer || !d.verified) return;
                stopWatch(); stopLoading();
                if (CFG.sepUrl && CFG.sepAuto > 0) { autoToRegistration(stopKey); return; }
                await new Promise(res => setTimeout(res, 2000));   // beri pasien melihat hasil di aplikasi
                await fetch(BIO + actions[stopKey].path).catch(() => {});
                finishOk();
            } catch (e) { /* abaikan: coba lagi */ }
            finally { inFlight = false; }
        }, 1000);
        verifiedTimer = timer;
    }

    // Mode manual: pasien menekan "Saya sudah selesai". Bila tidak ditekan dalam 3 menit, aplikasi ditutup dan layar kembali.
    function startManual(stopKey) {
        stopWatch();
        currentStop = stopKey;
        manualTimer = setTimeout(async () => {
            manualTimer = null;
            stopLoading();
            await fetch(BIO + actions[stopKey].path).catch(() => {});
            phase = 'input'; refresh();
            fail('E06');
        }, MAX_MS);
    }
    doneBtn.addEventListener('click', async () => {
        if (doneBtn.disabled) return;
        const key = currentStop;
        stopWatch(); stopLoading();
        if (key) await fetch(BIO + actions[key].path).catch(() => {});
        if (CFG.sepUrl) goSep(); else finishOk();     // satu kali tekan: langsung ke pendaftaran
    });

    // Pasien umum/asuransi: tanpa nomor BPJS dan tanpa verifikasi, langsung ke web pendaftaran.
    if (CFG.umumUrl) umumBtn.hidden = false;
    umumBtn.addEventListener('click', () => {
        if (umumBtn.disabled) return;
        lastNoka = '';
        const url = CFG.umumUrl.split('{noka}').join('');
        if (CFG.sepMode === 'redirect') location.href = url; else openFrame(url);
    });
    function startWatch(noka, stopKey) {
        stopWatch();
        const started = Date.now();
        let inFlight = false, fails = 0;
        const w = { timer: null };
        watcher = w;
        w.timer = setInterval(async () => {
            if (inFlight) return;
            if (Date.now() - started > MAX_MS) {
                stopWatch(); stopLoading(); phase = 'input'; refresh();
                fail('E06');
                return;
            }
            inFlight = true;
            try {
                const r = await fetch(STATUS_URL + '/' + encodeURIComponent(noka), { headers: { 'Accept': 'application/json' } });
                const data = await r.json().catch(() => ({}));
                if (watcher !== w) return;                        // dibatalkan
                if (r.ok) {
                    fails = 0;
                    if (data.valid) {
                        stopWatch(); stopLoading();
                        await fetch(BIO + actions[stopKey].path).catch(() => {});
                        finishOk();
                    }
                } else if (r.status === 422) {
                    stopWatch(); stopLoading(); phase = 'input'; refresh();
                    fail('E04', data);
                } else if (data.code === 'not_configured') {      // pengaturan, bukan gangguan sesaat: langsung berhenti
                    stopWatch(); stopLoading(); phase = 'input'; refresh();
                    fail('E08', data);
                } else if (++fails >= MAX_FAILS) {
                    stopWatch(); stopLoading(); phase = 'input'; refresh();
                    fail(r.status >= 500 || data.code === 'unreachable' ? 'E07' : 'E99', 'HTTP ' + r.status);
                }
            } catch (e) {
                /* gangguan jaringan sesaat: coba lagi pada putaran berikutnya */
            } finally {
                inFlight = false;
            }
        }, POLL_MS);
    }

    // ---------------------------------------------------------------- Panggilan ke JEC Biometrik
    async function call(key) {
        const a = actions[key];
        let url = BIO + a.path;
        let nokaValue = null;

        if (!a.needNoka) { stopWatch(); stopLoading(); clearSep(); if (phase === 'verify') phase = 'input'; }

        if (a.needNoka) {
            if (!valid()) { fail('E04'); return; }
            nokaValue = nokaEl.value;
            lastNoka = nokaValue;
            url += '?no_peserta=' + encodeURIComponent(nokaValue);
            stopWatch();
        }

        busy = true; refresh();
        show('running', 'info', { label: t(a.labelKey) });
        try {
            let res;
            try {
                res = await fetch(url);
            } catch (e) {
                fail('E01', e);
                return;
            }
            const text = (await res.text()).trim();
            if (res.ok) {
                if (nokaValue) {
                    phase = 'verify';
                    const stopKey = key === 'frista' ? 'stop-frista' : 'stop-finger';
                    if (MANUAL) startManual(stopKey); else startWatch(nokaValue, stopKey);
                    startVerifiedPoll(stopKey);
                    startLoading(a.labelKey, EST_SEC[key]);
                    pollReady();
                    show(MANUAL ? 'after_start_manual' : 'after_start', 'info');
                } else {
                    show('stop_done', 'ok', { label: t(a.labelKey) });
                }
            } else if (!a.needNoka && res.status === 404) {
                show('stop_none', 'ok', { label: t(a.labelKey) });
            } else if (res.status === 403) fail('E02', text);
            else if (res.status === 409) fail('E03', text);
            else if (res.status === 400) fail('E04', text);
            else fail('E05', 'HTTP ' + res.status + ' ' + text);
        } finally {
            busy = false; refresh();
        }
    }
    [...openBtns, ...stopBtns].forEach(b => b.addEventListener('click', () => call(b.dataset.action)));

    // ---------------------------------------------------------------- Pasien berikutnya / kembali otomatis
    function resetAll() {
        stopWatch(); stopLoading(); clearSep();
        phase = 'input';
        nokaEl.value = '';
        againEl.style.display = 'none';
        lang = CFG.lang;                                          // bahasa kembali ke bawaan untuk pasien berikutnya
        st = null; sb = ''; sFast = 0;
        hideIdle(); touch(); applyLang();
    }
    againEl.addEventListener('click', resetAll);

    function showIdle(n) {
        idleEl.textContent = t(phase === 'done' ? 'idle_warn_done' : 'idle_warn', { n });
        idleEl.style.display = 'block';
    }
    function hideIdle() { idleEl.style.display = 'none'; }
    ['pointerdown', 'keydown', 'touchstart'].forEach(ev =>
        document.addEventListener(ev, () => { touch(); hideIdle(); }, true));

    setInterval(() => {
        // Tidak berjalan saat verifikasi berlangsung (pasien sedang menghadap kamera/alat).
        const limit = phase === 'done' ? CFG.done : (phase === 'input' ? CFG.idle : 0);
        const dirty = phase === 'done' || nokaEl.value.length > 0 || !!st || lang !== CFG.lang;
        if (!limit || !dirty || busy || loader) { hideIdle(); return; }
        const left = Math.ceil(limit - (Date.now() - lastAct) / 1000);
        if (left <= 0) { resetAll(); return; }
        if (left <= 10) showIdle(left); else hideIdle();
    }, 1000);

    document.getElementById('badge-test').hidden = !(CFG.fake && !MANUAL);
    applyLang();
})();
</script>
</body>
</html>
