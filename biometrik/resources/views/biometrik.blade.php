<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics</title>
    <style>
        /* =====================================================================
           SISTEM DESAIN JEC (satu sumber untuk semua halaman)
           1) token  2) dasar  3) komponen bersama  4) tampilan: menu, BPJS, NIK
           5) dialog dan layar hasil  6) responsif
           ===================================================================== */

        /* ---------- 1. Token ---------- */
        :root {
            --navy-900: #062a57;                         /* judul, teks utama */
            --navy: #0b3c7d;                             /* biru tua JEC */
            --blue: #0a63c9;                             /* biru korporat */
            --blue-500: #1b86e6;
            --cyan: #19b4e6;
            --turq: #1ec3b4;
            --ice: #eaf5ff;
            --ice-2: #d9ebfa;
            --green: #38b048;                            /* titik hijau pada logo */
            --ink: #0c2d4a;
            --muted: #50697f;
            --line: #cfe0ef;
            --paper: #ffffff;
            --amber: #f4b400;
            --ok: #1e8e5a; --ok-bg: #e3f5ec;
            --err: #b3261e; --err-bg: #fdebe9;
            --info-bg: #e4f1fc;

            --grad-primary: linear-gradient(100deg, var(--blue) 0%, var(--blue-500) 55%, var(--cyan) 100%);
            --grad-side: linear-gradient(180deg, #0a5db8 0%, #0a4a9f 55%, #0a3f8c 100%);
            --grad-ok: linear-gradient(100deg, #1e8e5a, #2fb877);
            --glass: rgba(255, 255, 255, .74);
            --glass-line: rgba(255, 255, 255, .95);

            --r-sm: 16px; --r-md: 22px; --r-lg: 30px; --r-pill: 999px;
            --sh-soft: 0 18px 38px -22px rgba(8, 52, 110, .45);
            --sh-key: 0 8px 14px -10px rgba(10, 99, 201, .55);
            --sh-glow: 0 0 0 4px rgba(27, 134, 230, .22), 0 16px 30px -14px rgba(10, 99, 201, .6);
            --ease: cubic-bezier(.22, 1, .36, 1);

            --display: "Bahnschrift", "Segoe UI Variable Display", "Segoe UI", system-ui, sans-serif;
            --text: "Segoe UI Variable Text", "Segoe UI", system-ui, sans-serif;

            --side-w: clamp(340px, 21vw, 430px);
            --key-h: clamp(74px, 8.2vh, 96px);
        }

        /* ---------- 2. Dasar ---------- */
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0; color: var(--ink); font-family: var(--text); line-height: 1.45;
            font-size: clamp(17px, .92vw, 21px);
            background: linear-gradient(160deg, #f0f8ff 0%, #e2f1fc 55%, #dcedf9 100%);
        }
        body::before {                                   /* pendar lembut dan gelombang di dasar halaman */
            content: ""; position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background:
                radial-gradient(46vw 34vh at 100% 100%, rgba(30, 195, 180, .22), transparent 70%),
                radial-gradient(40vw 30vh at 70% 108%, rgba(27, 134, 230, .18), transparent 70%),
                radial-gradient(50vw 40vh at 100% 0%, rgba(25, 180, 230, .12), transparent 70%);
        }
        button { font: inherit; color: inherit; }
        :focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }
        .app { position: relative; z-index: 1; min-height: 100%; display: grid; grid-template-columns: var(--side-w) 1fr; }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes viewIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        #home, #nikview, .panels { animation: viewIn .45s var(--ease) both; }

        /* ---------- 3. Komponen bersama ---------- */
        /* Panel kaca */
        .panel, .glass {
            background: var(--glass); border: 1.5px solid var(--glass-line); border-radius: var(--r-lg);
            box-shadow: var(--sh-soft); -webkit-backdrop-filter: blur(14px) saturate(140%); backdrop-filter: blur(14px) saturate(140%);
        }
        .panel { padding: clamp(24px, 2vw, 36px); }
        .panel h2 { margin: 0 0 4px; font-family: var(--display); font-weight: 700; font-size: clamp(1.4rem, 1.5vw, 1.8rem); color: var(--navy-900); }
        .panel .hint { margin: 0 0 18px; color: var(--muted); font-size: .98rem; }

        /* Tombol: utama (gradasi biru), sekunder (kaca berbingkai), sukses (hijau) */
        .btn, #sep, #donebtn, #again, #helpbtn, #ffretry, #nikgo, #nikcancel, #pincancel, .back {
            display: inline-flex; align-items: center; justify-content: center; gap: 10px; cursor: pointer;
            min-height: 60px; padding: 0 30px; border-radius: var(--r-pill); font-weight: 700; font-size: 1.12rem; letter-spacing: .005em;
            border: 2px solid transparent; transition: transform .18s var(--ease), box-shadow .2s, filter .2s, background .2s;
        }
        #sep, #helpbtn, #ffretry, #nikgo { color: #fff; background: var(--grad-primary); box-shadow: 0 14px 26px -14px rgba(10, 99, 201, .8); }
        #donebtn { color: #fff; background: var(--grad-ok); box-shadow: 0 14px 26px -14px rgba(30, 142, 90, .8); }
        #again, #nikcancel, #pincancel, .back { color: var(--navy); background: rgba(255, 255, 255, .85); border-color: #9cc6ec; box-shadow: 0 8px 16px -12px rgba(10, 99, 201, .5); }
        #again { color: var(--ok); border-color: #8fd1ae; }
        #sep:hover:not(:disabled), #helpbtn:hover:not(:disabled), #ffretry:hover, #nikgo:hover:not(:disabled), #donebtn:hover:not(:disabled) { transform: translateY(-2px) scale(1.01); filter: brightness(1.06); box-shadow: var(--sh-glow); }
        #again:hover, #nikcancel:hover, #pincancel:hover, .back:hover:not(:disabled) { background: #fff; border-color: var(--blue-500); box-shadow: var(--sh-glow); transform: translateY(-1px); }
        #sep:active, #helpbtn:active, #ffretry:active, #nikgo:active, #donebtn:active, #again:active, #nikcancel:active, #pincancel:active, .back:active:not(:disabled) { transform: scale(.97); }
        #sep:disabled, #donebtn:disabled, #helpbtn:disabled, #nikgo:disabled, .back:disabled { opacity: .42; cursor: not-allowed; box-shadow: none; transform: none; }
        #sep, #donebtn, #again { display: none; width: 100%; margin-top: 14px; }       /* ditampilkan oleh skrip */
        .back { align-self: flex-start; min-height: 52px; padding: 0 24px; margin: 0 0 18px; font-size: 1.02rem; }
        #again.secondary { background: transparent; }

        /* Kolom nomor */
        .display { position: relative; }
        #noka, #nik {
            width: 100%; height: clamp(76px, 8vh, 92px); padding: 0 18px; border-radius: var(--r-md);
            border: 2px solid #9cc6ec; background: #fff; color: var(--navy-900);
            font-family: var(--display); font-size: clamp(2.1rem, 2.4vw, 2.7rem); font-weight: 600; letter-spacing: .1em; text-align: center;
            font-variant-numeric: tabular-nums; box-shadow: inset 0 2px 6px rgba(10, 99, 201, .08);
            transition: border-color .2s, box-shadow .2s;
        }
        #noka.long { font-size: clamp(1.6rem, 1.9vw, 2.1rem); letter-spacing: .04em; }
        #noka::placeholder, #nik::placeholder { color: #8aa3b8; font-family: var(--text); font-size: 1.1rem; font-weight: 400; letter-spacing: 0; }
        #noka:focus-visible, #nik:focus-visible, #nik { border-color: var(--blue-500); box-shadow: var(--sh-glow); outline: none; }
        #noka:read-only { color: var(--navy-900); }
        .count { margin: 10px 4px 20px; display: flex; justify-content: space-between; font-size: .95rem; color: var(--muted); }
        .count strong { font-variant-numeric: tabular-nums; color: var(--navy-900); }
        .count.full strong { color: var(--ok); }

        /* Keypad angka */
        .keypad { display: grid; grid-template-columns: repeat(3, 1fr); gap: clamp(10px, 1.1vh, 14px); }
        .key, .nkey {
            height: var(--key-h); border-radius: var(--r-md); cursor: pointer;
            border: 1.5px solid #d4e5f5; background: linear-gradient(180deg, #ffffff 0%, #eef6ff 100%);
            font-family: var(--display); font-weight: 600; font-size: clamp(1.9rem, 2vw, 2.4rem); color: var(--navy-900);
            box-shadow: var(--sh-key), inset 0 1px 0 #fff; transition: transform .12s var(--ease), box-shadow .15s, border-color .15s, background .15s;
        }
        .key:hover, .nkey:hover { border-color: var(--blue-500); box-shadow: var(--sh-glow); }
        .key:active, .nkey:active { transform: scale(.94); background: var(--ice-2); }
        .key.fn, .nkey.fn { background: linear-gradient(180deg, #e3f1fd, #d3e8fa); font-size: 1.05rem; font-family: var(--text); font-weight: 700; color: var(--navy); }
        .key:disabled, .nkey:disabled { opacity: .4; cursor: not-allowed; transform: none; box-shadow: none; }

        /* Kartu pilihan (cara verifikasi) */
        .methods { display: grid; gap: 16px; }
        .method {
            position: relative; overflow: hidden; isolation: isolate; text-align: left; cursor: pointer;
            display: grid; grid-template-columns: auto 1fr auto; gap: 22px; align-items: center;
            min-height: clamp(112px, 12vh, 140px); padding: 18px 26px; border-radius: var(--r-lg);
            border: 1.5px solid #cfe2f4; transition: transform .2s var(--ease), box-shadow .25s, filter .2s;
        }
        .method::after {                                 /* kilap lembut yang menyapu saat disorot */
            content: ""; position: absolute; top: -30%; bottom: -30%; left: -40%; width: 30%; z-index: -1; pointer-events: none;
            background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .45), transparent); transform: skewX(-20deg);
        }
        .method:hover:not(:disabled)::after { left: 125%; transition: left .9s var(--ease); }
        .method > svg { width: clamp(64px, 6.4vh, 80px); height: clamp(64px, 6.4vh, 80px); padding: 12px; border-radius: 20px; }
        .method strong { display: block; font-family: var(--display); font-weight: 700; font-size: clamp(1.45rem, 1.6vw, 1.9rem); }
        .method small { font-size: 1.02rem; opacity: .92; }
        .method .go { width: 50px; height: 50px; border-radius: 50%; display: grid; place-items: center; background: #fff; color: var(--blue); box-shadow: 0 8px 16px -8px rgba(0, 0, 0, .35); transition: transform .25s var(--ease); }
        .method .go svg { width: 22px; height: 22px; padding: 0; border-radius: 0; background: none; fill: none; stroke: currentColor; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .method.face { color: #fff; background: linear-gradient(105deg, #0a5fc4 0%, #1b86e6 58%, #19b4e6 100%); border-color: rgba(255, 255, 255, .7); box-shadow: 0 22px 36px -22px rgba(10, 99, 201, .9), inset 0 1px 0 rgba(255, 255, 255, .45); }
        .method.face > svg { background: rgba(255, 255, 255, .18); border: 1.5px solid rgba(255, 255, 255, .35); }
        .method.finger .go { background: #e3f1fd; }
        .method.finger { color: var(--navy-900); background: linear-gradient(180deg, #ffffff, #f1f8ff); box-shadow: var(--sh-soft); }
        .method.finger > svg { color: var(--blue); background: linear-gradient(180deg, #fff, #e6f2fd); border: 1.5px solid #d4e5f5; }
        .method:hover:not(:disabled) { transform: translateY(-3px) scale(1.005); box-shadow: var(--sh-glow); }
        .method:hover:not(:disabled) .go { transform: translateX(5px); }
        .method:active:not(:disabled) { transform: scale(.985); }
        .method:disabled { opacity: .45; cursor: not-allowed; filter: grayscale(.35); }

        /* Bahasa ID / EN */
        .lang { display: flex; padding: 4px; border-radius: var(--r-pill); background: rgba(255, 255, 255, .9); border: 1.5px solid #d4e5f5; box-shadow: 0 10px 22px -14px rgba(8, 52, 110, .5); }
        .lang button { min-width: 72px; height: 46px; border: 0; border-radius: var(--r-pill); background: transparent; font-weight: 700; cursor: pointer; color: var(--muted); transition: background .2s, color .2s, box-shadow .2s; }
        .lang button[aria-pressed="true"] { background: var(--grad-primary); color: #fff; box-shadow: 0 8px 16px -8px rgba(10, 99, 201, .8); }

        /* Indikator proses, status, petunjuk */
        #loading { display: none; margin-top: 18px; padding: 18px 20px; border-radius: var(--r-md); background: var(--info-bg); border: 1.5px solid #c2defa; color: var(--navy); }
        #loading .top { display: flex; gap: 14px; align-items: center; font-weight: 600; }
        .spin { width: 26px; height: 26px; flex: none; border-radius: 50%; border: 3.5px solid #b9d9f6; border-top-color: var(--blue); animation: spin .9s linear infinite; }
        .bar { height: 9px; margin-top: 14px; background: #c4dff6; border-radius: 99px; overflow: hidden; }
        .bar > i { display: block; width: 0; height: 100%; background: var(--grad-primary); border-radius: 99px; transition: width .25s linear; }
        #status { display: none; margin-top: 18px; padding: 18px 20px; border-radius: var(--r-md); background: var(--info-bg); border: 1.5px solid #c2defa; color: var(--navy); white-space: pre-wrap; }
        #status.ok  { background: var(--ok-bg);  border-color: #a9dcc2; color: #12653f; }
        #status.err { background: var(--err-bg); border-color: #efb4af; color: var(--err); }
        .err-code { display: block; margin-top: 6px; font-size: .85rem; opacity: .8; }
        #hintbox { display: none; margin-top: 16px; padding: 20px 22px; border-radius: var(--r-md); background: #fff7e0; border: 2px solid #f0c75a; color: #5c4300; }
        #hintbox.urgent { background: var(--err-bg); border-color: #e58c85; color: #7a1a14; }
        #hintbox strong { display: block; font-family: var(--display); font-size: 1.25rem; margin-bottom: 8px; }
        #hintbox ul { margin: 0 0 16px; padding-left: 1.2em; display: grid; gap: 4px; }
        #helpmsg { margin: 12px 0 0; font-weight: 600; }
        #helpbtn { min-height: 56px; }
        #nikmsg { display: none; margin-top: 18px; padding: 18px 20px; border-radius: var(--r-md); background: var(--info-bg); border: 1.5px solid #c2defa; color: var(--navy); }
        #nikmsg.err { background: var(--err-bg); border-color: #efb4af; color: var(--err); }

        /* Kartu BPJS hijau */
        .card.c1 { --g1: #14803a; --g2: #4cc35f; }

        /* Jeda login otomatis: hitung mundur besar */
        .hold { display: none; margin-top: 16px; padding: 16px 12px 6px; text-align: center; border-top: 1.5px dashed #b4d4f1; }
        .hold.on { display: block; }
        .hold .num { font-family: var(--display); font-weight: 800; font-size: clamp(3.2rem, 9vh, 5.6rem); line-height: 1; color: var(--blue); font-variant-numeric: tabular-nums; }
        .hold .unit { display: block; margin-top: 2px; font-weight: 700; color: var(--muted); }
        .hold p { margin: 10px 0 0; padding: 10px 14px; border-radius: var(--r-md); background: #fff3cd; border: 1.5px solid #f0c75a; color: #5c4300; font-weight: 700; font-size: 1.05rem; }

        /* Petunjuk bergambar saat verifikasi */
        #guide { display: none; margin-top: 16px; padding: 16px 18px; border-radius: var(--r-md); background: #fff; border: 1.5px solid #c2defa; text-align: center; color: var(--navy); }
        #guide svg { display: none; width: 150px; height: auto; flex: none; }
        #guide[data-kind="face"] .g-face, #guide[data-kind="finger"] .g-finger { display: block; }
        #guide p { margin: 0; font-weight: 700; font-size: 1.08rem; text-align: left; }
        #guide .gwrap { display: flex; align-items: center; gap: 18px; justify-content: center; }
        .verifying .methods, .verifying #h-metode + .hint { display: none; }          /* saat verifikasi: sisakan ruang untuk hitung mundur dan petunjuk */
        .g-frame { animation: gframe 1.8s ease-in-out infinite; transform-origin: center; transform-box: fill-box; }
        .g-head { animation: ghead 3.2s ease-in-out infinite; transform-origin: center; transform-box: fill-box; }
        .g-pad { animation: gpress 2s ease-in-out infinite; }
        .g-ring { animation: gring 2s ease-in-out infinite; transform-origin: center; transform-box: fill-box; }
        @keyframes gframe { 0%, 100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.04); opacity: .6; } }
        @keyframes ghead { 0%, 100% { transform: translateX(-4px); } 50% { transform: translateX(4px); } }
        @keyframes gpress { 0%, 35% { transform: translateY(-16px); } 55%, 80% { transform: translateY(0); } 100% { transform: translateY(-16px); } }
        @keyframes gring { 0%, 45% { opacity: 0; transform: scale(.8); } 70% { opacity: 1; transform: scale(1); } 100% { opacity: 0; transform: scale(1.25); } }

        /* Aksi saat verifikasi gagal */
        #failact { display: none; margin-top: 14px; gap: 12px; }
        #failact.open { display: grid; }
        .btn.pri { color: #fff; background: var(--grad-primary); box-shadow: 0 14px 26px -14px rgba(10, 99, 201, .8); }
        .btn.sec { color: var(--navy); background: rgba(255, 255, 255, .85); border-color: #9cc6ec; }
        .btn:disabled { opacity: .55; cursor: default; }
        #failcount, #ffcount { margin: 2px 0 0; text-align: center; color: var(--muted); font-weight: 600; }
        #failhelpmsg, #ffhelpmsg { margin: 0; text-align: center; font-weight: 700; color: var(--ok); }
        #framefail .ff .btn { width: 100%; margin-top: 12px; }

        /* Pita internet terputus (menu depan) */
        #netbar { display: none; align-items: center; gap: 12px; padding: 14px 20px; border-radius: var(--r-md); background: #fff3cd; border: 2px solid #f0c75a; color: #5c4300; font-weight: 700; font-size: clamp(1rem, 2vh, 1.2rem); }
        #netbar.on { display: flex; }
        #netbar svg { width: 28px; height: 28px; flex: none; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        /* Petugas (tersembunyi) */
        .staff { display: none; flex-wrap: wrap; align-items: center; gap: 10px; color: var(--muted); font-size: .9rem; }
        .staff .lbl { margin-right: 4px; }
        .ghost { padding: 9px 16px; border-radius: var(--r-pill); border: 1.5px solid var(--line); background: rgba(255, 255, 255, .6); color: var(--muted); cursor: pointer; }
        .ghost:hover:not(:disabled) { background: #fff; color: var(--ink); }
        .ghost:disabled { opacity: .5; cursor: not-allowed; }
        .view-bpjs.staff-on .staff { display: flex; }
        .badge-test { margin-right: auto; padding: 8px 16px; border-radius: var(--r-pill); background: #fff3cd; border: 1px solid var(--amber); color: #6b4e00; font-weight: 700; font-size: .9rem; }
        .badge-test[hidden] { display: none; }

        /* ---------- 4a. Panel kiri (BPJS dan NIK): biru bergradasi, lengkung putih, gedung JEC ---------- */
        .side {
            position: relative; overflow: hidden; color: #fff; display: flex; flex-direction: column; gap: 30px;
            padding: clamp(150px, 20vh, 200px) clamp(24px, 1.8vw, 36px) clamp(250px, 30vh, 330px);
            background: var(--grad-side);
        }
        .side::before {                                  /* lengkung putih di bagian atas, tempat logo */
            content: ""; position: absolute; left: -20%; right: -35%; top: 0; height: clamp(150px, 19vh, 190px); z-index: 0;
            background: linear-gradient(180deg, #ffffff, #eaf5ff); border-radius: 0 0 55% 45% / 0 0 100% 70%;
            box-shadow: 0 18px 30px -18px rgba(3, 30, 80, .5);
        }
        .side::after {                                   /* gedung JEC di dasar panel, memudar ke atas */
            content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: clamp(230px, 28vh, 320px); z-index: 0; pointer-events: none;
            background: url("{{ asset('images/gedung-sisi.jpg') }}") center bottom / cover no-repeat;
            -webkit-mask-image: linear-gradient(to top, #000 60%, transparent); mask-image: linear-gradient(to top, #000 60%, transparent);
        }
        .side > * { position: relative; z-index: 1; }
        .side > div:first-child { display: contents; }
        .logo { position: absolute; left: clamp(22px, 1.8vw, 34px); top: clamp(22px, 3vh, 34px); width: clamp(170px, 11vw, 220px); }
        .logo img { display: block; width: 100%; height: auto; }
        .side h1 { margin: 0; font-family: var(--display); font-weight: 700; font-size: clamp(1.7rem, 1.7vw, 2.1rem); line-height: 1.15; }
        .side .sub { margin: 10px 0 0; color: #cfe6fb; font-size: 1rem; }
        .steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; counter-reset: s; }
        .steps li {
            display: grid; grid-template-columns: 44px 1fr; gap: 14px; align-items: center; padding: 12px 16px; border-radius: var(--r-md);
            color: #cfe6fb; border: 1.5px solid transparent; transition: background .25s, color .25s, border-color .25s, box-shadow .25s;
        }
        .steps li::before {
            counter-increment: s; content: counter(s); width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center;
            font-family: var(--display); font-size: 1.15rem; font-weight: 700; border: 2px solid rgba(255, 255, 255, .55);
        }
        .steps li.active { background: linear-gradient(100deg, rgba(255, 255, 255, .22), rgba(255, 255, 255, .1)); border-color: rgba(255, 255, 255, .4); color: #fff; box-shadow: 0 12px 24px -14px rgba(0, 20, 70, .7); }
        .steps li.active::before { background: var(--amber); border-color: var(--amber); color: var(--ink); }
        .steps li.done { color: #e4f1fc; }
        .steps li.done::before { content: "\2713"; background: var(--ok); border-color: var(--ok); color: #fff; }
        .steps b { display: block; font-weight: 700; }
        .steps span { font-size: .88rem; opacity: .9; }
        .help { margin-top: auto; font-size: .95rem; color: #d4e8fb; }
        .ver { margin: 10px 0 0; font-size: .72rem; color: #cfe6fb; opacity: .85; letter-spacing: .02em; }

        /* ---------- 4b. Area utama ---------- */
        .main { padding: clamp(28px, 3.4vh, 44px) clamp(28px, 2.6vw, 56px); display: flex; flex-direction: column; gap: 24px; min-width: 0; }
        .topbar { display: flex; justify-content: flex-end; align-items: center; gap: 16px; margin-bottom: -6px; }
        .panels { display: grid; grid-template-columns: minmax(320px, clamp(400px, 25vw, 500px)) minmax(0, 1fr); gap: clamp(22px, 2vw, 34px); align-items: start; }
        .rightcol { display: grid; gap: 22px; align-content: start; min-width: 0; }

        /* ---------- 4c. Menu depan ---------- */
        .view-home .panels, .view-home .staff, .view-home .steps, .view-home .side .sub,
        .view-nik .panels, .view-nik .staff, .view-nik .steps, .view-nik .side .sub,
        .view-bpjs #home, .view-bpjs #nikview, .view-home #nikview, .view-nik #home { display: none; }
        body.view-home::after {                          /* gedung JEC di kanan atas, memudar ke tepi */
            content: ""; position: fixed; top: 0; right: 0; width: min(48vw, 940px); height: min(42vh, 440px); z-index: 0; pointer-events: none;
            background: url("{{ asset('images/gedung-jec.jpg') }}") right top / cover no-repeat; opacity: .9;
            -webkit-mask-image: linear-gradient(to bottom, #000 58%, transparent), linear-gradient(to right, transparent, #000 45%);
            -webkit-mask-composite: source-in; mask-image: linear-gradient(to bottom, #000 58%, transparent), linear-gradient(to right, transparent, #000 45%); mask-composite: intersect;
        }
        .view-home .app { grid-template-columns: 1fr; }
        .view-home .side { display: none; }
        .view-home .main { padding: clamp(20px, 3.4vh, 42px) clamp(28px, 4.5vw, 84px) clamp(16px, 2.4vh, 28px); gap: clamp(10px, 2vh, 26px); min-height: 100vh; }
        .tb-logo, .tb-clock { display: none; }
        .view-home .tb-logo { display: block; margin-right: auto; }
        .tb-logo img { display: block; height: clamp(40px, 6vh, 66px); width: auto; }
        .view-home .tb-clock { display: grid; grid-template-columns: auto auto; column-gap: 14px; align-items: center; padding-left: 20px; border-left: 2px solid #c3d8ea; line-height: 1.1; }
        .tb-clock::before {
            content: ""; grid-row: 1 / 3; grid-column: 1; width: 44px; height: 44px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230a63c9' stroke-width='1.7' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3.5' y='5' width='17' height='15.500' rx='3'/%3E%3Cpath d='M3.500 10h17M8 3v4M16 3v4M8 14h2M12 14h2M16 14h.01M8 17.500h2M12 17.500h2'/%3E%3C/svg%3E") center / contain no-repeat;
        }
        .tb-clock .d { grid-row: 1; grid-column: 2; text-align: right; font-size: clamp(.95rem, 1.8vh, 1.15rem); color: var(--muted); font-weight: 600; }
        .tb-clock .t { grid-row: 2; grid-column: 2; text-align: right; font-family: var(--display); font-weight: 700; font-size: clamp(1.8rem, 4vh, 2.6rem); color: var(--navy-900); font-variant-numeric: tabular-nums; }

        #home { flex: 1; display: flex; flex-direction: column; gap: clamp(14px, 2.6vh, 32px); min-height: 0; }
        .menu-title { margin: clamp(6px, 3vh, 40px) 0 0; font-family: var(--display); font-weight: 800; color: var(--navy-900); line-height: 1.1; letter-spacing: -.01em; }
        .menu-title span { display: block; }
        .menu-title span:first-child { font-size: clamp(2.4rem, 6.4vh, 4.2rem); }
        .menu-title span + span { font-size: clamp(1.5rem, 3.6vh, 2.5rem); font-weight: 600; color: var(--navy); margin-top: 4px; }
        .menu-bar { width: 84px; height: 6px; border-radius: 6px; background: linear-gradient(90deg, var(--green), #7fcf55); margin: clamp(10px, 1.8vh, 20px) 0 0; }
        .menu-lead { margin: clamp(8px, 1.4vh, 16px) 0 0; color: var(--muted); font-size: clamp(1.1rem, 2.4vh, 1.5rem); }
        .view-nik .menu-title { margin-top: 0; }
        .view-nik .menu-title span:first-child { font-size: clamp(2.2rem, 3.4vw, 3rem); font-weight: 700; }
        .view-nik .menu-lead { font-size: 1.15rem; margin-top: 4px; }

        .home-grid { flex: 1; min-height: 360px; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; gap: clamp(16px, 2.6vh, 32px); }
        .card {
            --g1: #0c8f93; --g2: #3cc2b4;
            position: relative; overflow: hidden; isolation: isolate; text-align: left; cursor: pointer; color: #fff;
            display: grid; grid-template-columns: auto 2px minmax(0, 1fr) auto; align-items: center; gap: clamp(16px, 2.4vw, 36px);
            padding: 0 clamp(24px, 2.6vw, 44px); border-radius: var(--r-lg); min-height: 150px;
            background: linear-gradient(135deg, var(--g1), var(--g2)); border: 2px solid rgba(255, 255, 255, .65);
            box-shadow: 0 24px 40px -22px color-mix(in srgb, var(--g1) 85%, #000), 0 2px 0 rgba(255, 255, 255, .4) inset;
            transition: transform .25s var(--ease), box-shadow .25s;
        }
        .card.c2 { --g1: #0a5fc4; --g2: #2c93ee; }
        .card.c3 { --g1: #5b3fd6; --g2: #8d72f2; }
        .card.c4 { --g1: #e0700f; --g2: #f6a13e; }
        .card.soon { filter: grayscale(.45) brightness(.9); }
        .card.soon .go { opacity: .5; }
        .card.soon:hover, .card.soon:focus-visible { transform: none; box-shadow: none; }
        .card.soon:hover .wave, .card.soon:focus-visible .wave { transform: translateX(-5%); }
        .card.soon:hover .ico svg, .card.soon:focus-visible .ico svg { animation: none; }
        .card .soon-badge {
            position: absolute; top: 14px; right: 14px; z-index: 2; padding: 5px 14px; border-radius: 999px;
            background: rgba(10, 22, 40, .72); color: #fff; font-family: var(--text); font-weight: 700;
            font-size: .82rem; letter-spacing: .02em; box-shadow: 0 6px 14px -6px rgba(0, 0, 0, .5);
        }
        .card::before { content: ""; position: absolute; inset: 0; z-index: -1; pointer-events: none; background: linear-gradient(180deg, rgba(255, 255, 255, .28), rgba(255, 255, 255, 0) 48%); }
        .card::after {
            content: ""; position: absolute; top: -25%; bottom: -25%; left: -45%; width: 34%; z-index: 1; pointer-events: none;
            background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .5), transparent); transform: skewX(-20deg); transition: left 0s;
        }
        .card .wave { position: absolute; left: -10%; right: -10%; bottom: -46%; height: 80%; z-index: -1; pointer-events: none; border-radius: 50%; background: rgba(255, 255, 255, .15); transform: translateX(-5%); transition: transform 1.1s var(--ease); }
        .card:hover, .card:focus-visible { transform: translateY(-5px) scale(1.005); box-shadow: 0 32px 48px -22px color-mix(in srgb, var(--g1) 90%, #000), 0 0 0 4px rgba(255, 255, 255, .55), 0 2px 0 rgba(255, 255, 255, .45) inset; }
        .card:hover::after, .card:focus-visible::after { left: 125%; transition: left .95s var(--ease); }
        .card:hover .wave, .card:focus-visible .wave { transform: translateX(7%); }
        .card:active { transform: scale(.985); }
        .card:focus-visible { outline: 4px solid var(--amber); outline-offset: 4px; }
        .card .ico svg { display: block; width: clamp(80px, 12vh, 124px); height: clamp(80px, 12vh, 124px); filter: drop-shadow(0 10px 10px rgba(0, 0, 0, .22)); }
        .card:hover .ico svg, .card:focus-visible .ico svg { animation: bob 1.5s ease-in-out infinite; }
        @keyframes bob { 0%, 100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-8px) rotate(-3deg) scale(1.05); } }
        .card .sep { width: 2px; height: 58%; background: rgba(255, 255, 255, .45); border-radius: 2px; }
        .card strong { display: block; font-family: var(--display); font-weight: 800; font-size: clamp(1.8rem, 4.6vh, 3rem); line-height: 1.08; text-shadow: 0 2px 8px rgba(0, 0, 0, .16); }
        .card small { display: block; margin-top: clamp(4px, 1vh, 10px); font-size: clamp(1.02rem, 2.3vh, 1.45rem); line-height: 1.35; font-weight: 500; color: rgba(255, 255, 255, .96); }
        .card .go { width: clamp(48px, 6.6vh, 66px); height: clamp(48px, 6.6vh, 66px); border-radius: 50%; background: #fff; color: var(--g1); display: grid; place-items: center; box-shadow: 0 8px 16px -8px rgba(0, 0, 0, .4); transition: transform .3s var(--ease); }
        .card .go svg { width: 46%; height: 46%; fill: none; stroke: currentColor; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .card:hover .go, .card:focus-visible .go { transform: translateX(6px) scale(1.08); }

        .home-foot {
            display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
            padding: clamp(12px, 1.8vh, 18px) clamp(20px, 2.4vw, 38px); border-radius: var(--r-pill);
            background: var(--glass); border: 1.5px solid var(--glass-line); color: var(--navy); font-size: clamp(1rem, 2vh, 1.25rem);
            box-shadow: var(--sh-soft); -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px);
        }
        .home-foot .l, .home-foot .r { display: flex; align-items: center; gap: 12px; }
        .home-foot svg { width: 32px; height: 32px; flex: none; fill: none; stroke: var(--blue); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .home-foot b { font-weight: 700; }
        .home-foot .bar { width: 1.5px; height: 26px; margin: 0; background: #b9cfe2; border-radius: 0; }
        .ver-home { margin: 0; font-size: .74rem; color: #6f879b; }
        .view-bpjs .ver-home, .view-nik .ver-home { display: none; }

        /* ---------- 4d. Pasien baru (NIK) ---------- */
        #nikview .menu-title, #nikview .menu-lead { max-width: 1180px; }
        .nik-grid {
            display: grid; grid-template-columns: minmax(0, 1fr) minmax(280px, 400px); gap: clamp(24px, 2.4vw, 48px); align-items: start;
            max-width: 1180px; padding: clamp(24px, 2.4vw, 40px); border-radius: var(--r-lg);
            background: var(--glass); border: 1.5px solid var(--glass-line); box-shadow: var(--sh-soft); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px);
        }
        .nik-act { margin-top: 22px; display: flex; gap: 14px; flex-wrap: wrap; }
        #nik { letter-spacing: .08em; }

        /* ---------- 5. Dialog dan layar hasil ---------- */
        #sepframe { position: fixed; inset: 0; z-index: 20; display: none; flex-direction: column; background: var(--ice); }
        #sepframe .bar2 { display: flex; align-items: center; gap: 16px; padding: 12px 22px; background: linear-gradient(100deg, var(--navy) 0%, var(--blue) 100%); color: #fff; box-shadow: 0 10px 24px -14px rgba(3, 30, 80, .7); }
        #sepframe .bar2 strong { font-family: var(--display); font-weight: 700; font-size: 1.3rem; }
        #sepframe .left { margin-left: auto; font-variant-numeric: tabular-nums; color: #d8eafa; }
        #sepframe .left.warn { color: var(--amber); font-weight: 700; }
        #sepdone {
            min-width: 210px; height: 54px; padding: 0 28px; border-radius: var(--r-pill); border: 0; cursor: pointer;
            background: linear-gradient(90deg, #9dc23d 0%, #3f9bd2 100%); color: #fff; font-weight: 700; font-size: 1.12rem;
            text-shadow: 0 1px 2px rgba(0, 0, 0, .25); box-shadow: 0 10px 20px -10px rgba(0, 0, 0, .6); transition: transform .18s var(--ease), filter .2s;
        }
        #sepdone:hover { filter: brightness(1.08); transform: translateY(-1px); }
        #sepdone:active { transform: scale(.97); }
        #sepframe iframe { flex: 1; width: 100%; border: 0; background: #fff; }
        #framefail { flex: 1; display: none; place-items: center; padding: 24px; background: linear-gradient(160deg, #f0f8ff, #dcedf9); }
        #framefail .ff { max-width: 560px; text-align: center; padding: 38px 36px; border-radius: var(--r-lg); background: var(--glass); border: 1.5px solid var(--glass-line); box-shadow: var(--sh-soft); }
        #framefail h3 { margin: 0 0 10px; font-family: var(--display); font-size: 1.8rem; color: var(--err); }
        #framefail p { margin: 0 0 24px; color: var(--muted); font-size: 1.12rem; }
        #pindlg { position: fixed; inset: 0; z-index: 40; display: none; align-items: center; justify-content: center; background: rgba(6, 42, 87, .6); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); }
        #pindlg.open { display: flex; }
        #pindlg .pinbox { width: min(380px, 92vw); padding: 28px; border-radius: var(--r-lg); background: #fff; border: 1.5px solid var(--glass-line); box-shadow: 0 34px 64px -24px rgba(0, 0, 0, .55); }
        #pindlg h3 { margin: 0 0 12px; font-family: var(--display); font-size: 1.45rem; color: var(--navy-900); }
        #pin { width: 100%; height: 66px; border-radius: var(--r-md); border: 2px solid #9cc6ec; background: #fff; text-align: center; font-size: 2rem; letter-spacing: .4em; }
        #pinmsg { min-height: 1.5em; margin: 8px 0; color: var(--err); font-weight: 600; text-align: center; }
        #pindlg .keypad { gap: 8px; }
        #pindlg .nkey { height: 62px; font-size: 1.6rem; }
        #pincancel { width: 100%; margin-top: 12px; min-height: 52px; }
        #idlebar {
            position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); z-index: 10; display: none;
            max-width: min(92vw, 720px); padding: 18px 30px; font-size: 1.2rem; border-radius: var(--r-pill);
            background: var(--amber); color: var(--ink); font-weight: 700; text-align: center; box-shadow: 0 12px 30px -10px rgba(12, 45, 74, .45);
        }

        /* ---------- 6. Responsif ---------- */
        @media (max-width: 1180px) { .nik-grid { grid-template-columns: 1fr; } }
        @media (orientation: portrait), (max-width: 900px) {                  /* layar potret atau sempit */
            .home-grid { grid-template-columns: 1fr; grid-template-rows: repeat(4, minmax(130px, 1fr)); min-height: 0; }
            .card strong { font-size: clamp(1.6rem, 4.6vw, 2.6rem); }
            .card small { font-size: clamp(1rem, 2.6vw, 1.35rem); }
            .card .ico svg { width: clamp(72px, 14vw, 120px); height: clamp(72px, 14vw, 120px); }
            .menu-title span:first-child { font-size: clamp(2.2rem, 7vw, 3.6rem); }
            .menu-title span + span { font-size: clamp(1.2rem, 3.6vw, 2rem); }
            .tb-logo img { height: clamp(36px, 5vw, 56px); }
            .home-foot { border-radius: 28px; }
            /* menu depan: pas satu layar, tanpa gulir */
            .view-home, .view-home body { overflow: hidden; }
            .view-home .main { height: 100vh; height: 100dvh; min-height: 0; overflow: hidden; padding-top: clamp(10px, 2vh, 28px); padding-bottom: clamp(10px, 2vh, 24px); gap: clamp(6px, 1.2vh, 18px); }
            .view-home #home { gap: clamp(8px, 1.6vh, 22px); }
            .view-home .menu-title { margin-top: 0; }
            .view-home .menu-title span:first-child { font-size: clamp(1.7rem, min(7vw, 4.6vh), 3.6rem); }
            .view-home .menu-title span + span { font-size: clamp(1.05rem, min(3.6vw, 2.6vh), 2rem); }
            .view-home .menu-bar { margin-top: clamp(6px, 1vh, 14px); }
            .view-home .menu-lead { margin-top: clamp(4px, .8vh, 10px); font-size: clamp(.95rem, min(3.2vw, 2.1vh), 1.4rem); }
            .view-home .home-grid { flex: 1 1 0; min-height: 0; grid-template-rows: repeat(4, minmax(0, 1fr)); gap: clamp(8px, 1.5vh, 20px); }
            .view-home .card { min-height: 0; padding-top: 0; padding-bottom: 0; }
            .view-home .card .ico svg { width: clamp(48px, min(14vw, 9vh), 110px); height: clamp(48px, min(14vw, 9vh), 110px); }
            .view-home .card strong { font-size: clamp(1.25rem, min(4.6vw, 3.4vh), 2.6rem); }
            .view-home .card small { font-size: clamp(.85rem, min(2.6vw, 1.9vh), 1.3rem); margin-top: 2px; }
            .view-home .home-foot { flex: none; padding: clamp(6px, 1.1vh, 14px) 18px; font-size: clamp(.85rem, 1.7vh, 1.1rem); }
            .view-home .home-foot svg { width: 24px; height: 24px; }
            .view-home .ver-home { display: none; }
            .view-home .tb-clock .t { font-size: clamp(1.4rem, 3.4vh, 2.4rem); }
        }
        @media (max-width: 1040px) {
            .app { grid-template-columns: 1fr; }
            .side { padding: 24px; gap: 18px; }
            .side::before, .side::after { display: none; }
            .logo { position: static; width: 190px; padding: 8px 14px; border-radius: 14px; background: #fff; }
            .steps { grid-template-columns: repeat(3, 1fr); }
            .steps li { grid-template-columns: 1fr; justify-items: start; gap: 8px; }
            .steps span, .help { display: none; }
            .main { padding: 24px; }
            .panels { grid-template-columns: 1fr; }
        }
        @media (max-width: 520px) {
            .view-home .tb-clock { display: none; }
            .card { gap: 14px; padding: 0 18px; }
            .card .go { display: none; }
            .side h1 { font-size: 1.5rem; }
            #noka { font-size: 1.6rem; height: 64px; }
            .key { height: 64px; }
            .method { grid-template-columns: auto 1fr; min-height: 92px; padding: 14px 16px; }
            .method .go { display: none; }
            body.view-home::after { opacity: .5; }
        }
        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation-duration: 2s !important; }
            #home, #nikview, .panels { animation: none; }
        }
    </style>
</head>
<body class="view-home">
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
            <div class="tb-logo"><img src="{{ asset('images/jec-logo.png') }}" width="1200" height="342" alt="Logo JEC Eye Hospital and Clinics"></div>
            <span class="badge-test" id="badge-test" data-t="fake" hidden></span>
            <div class="lang" role="group" aria-label="Bahasa / Language">
                <button type="button" data-lang="id" aria-pressed="true">ID</button>
                <button type="button" data-lang="en" aria-pressed="false">EN</button>
            </div>
            <div class="tb-clock" aria-live="off"><span class="t" id="clk-t">--:--</span><span class="d" id="clk-d"></span></div>
        </div>

        <!-- MENU DEPAN -->
        <section id="home" aria-labelledby="home-h">
            <div>
                <h2 class="menu-title" id="home-h"><span data-t="home_h">Selamat Datang</span> <span data-t="home_h2">di Anjungan Pendaftaran Mandiri JEC</span></h2>
                <div class="menu-bar" aria-hidden="true"></div>
                <p class="menu-lead" data-t="home_lead">Silakan pilih layanan yang Anda butuhkan</p>
            </div>
            <div id="netbar" role="status" aria-live="polite"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 8.800a15 15 0 0 1 20 0M5 12.500a10 10 0 0 1 14 0M8.500 16.200a5 5 0 0 1 7 0M12 20h.01M3 3l18 18"/></svg><span data-t="net_off">Koneksi internet terputus.</span></div>
            <div class="home-grid">
                <button type="button" class="card c1" data-go="bpjs">
                    <span class="wave"></span>
                    <span class="ico"><svg viewBox="0 0 120 120" aria-hidden="true"><g transform="rotate(-12 60 60)"><rect x="14" y="28" width="92" height="62" rx="9" fill="#fff"/><circle cx="33" cy="46" r="7.5" fill="#2080c8"/><rect x="45" y="42" width="48" height="7" rx="3.5" fill="#2080c8"/><rect x="22" y="62" width="76" height="7" rx="3.5" fill="#cfe1f5"/><rect x="22" y="75" width="40" height="6" rx="3" fill="#cfe1f5"/></g><path d="M12 94C44 108 82 98 110 70" fill="none" stroke="#d6f8b4" stroke-width="9" stroke-linecap="round"/></svg></span>
                    <span class="sep"></span>
                    <span><strong data-t="c1t">BPJS</strong><small data-t="c1d">Pendaftaran pasien dengan jaminan BPJS</small></span>
                    <span class="go"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></span>
                </button>
                <button type="button" class="card c2" data-go="umum">
                    <span class="wave"></span>
                    <span class="ico"><svg viewBox="0 0 120 120" aria-hidden="true"><rect x="46" y="14" width="58" height="74" rx="8" fill="#fff" transform="rotate(8 75 51)"/><circle cx="66" cy="38" r="7.5" fill="#12a39a"/><rect x="78" y="34" width="20" height="6" rx="3" fill="#bfe6e2" transform="rotate(8 88 37)"/><rect x="60" y="56" width="38" height="6" rx="3" fill="#bfe6e2" transform="rotate(8 79 59)"/><rect x="58" y="68" width="30" height="6" rx="3" fill="#bfe6e2" transform="rotate(8 73 71)"/><path d="M30 48l26 10v24c0 15-12 23-26 29C16 105 4 97 4 82V58z" fill="#38b048" stroke="#fff" stroke-width="5" stroke-linejoin="round"/><path d="M30 68v26M17 81h26" stroke="#fff" stroke-width="7" stroke-linecap="round"/></svg></span>
                    <span class="sep"></span>
                    <span><strong data-t="c2t">Umum / Asuransi</strong><small data-t="c2d">Pendaftaran pasien umum atau menggunakan asuransi</small></span>
                    <span class="go"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></span>
                </button>
                <button type="button" class="card c3" data-go="janji">
                    <span class="wave"></span>
                    <span class="ico"><svg viewBox="0 0 120 120" aria-hidden="true"><rect x="10" y="24" width="86" height="78" rx="10" fill="#fff"/><path d="M10 34a10 10 0 0 1 10-10h66a10 10 0 0 1 10 10v10H10z" fill="#cfc4f7"/><rect x="29" y="12" width="8" height="24" rx="4" fill="#fff" stroke="#8f7cf0" stroke-width="2.5"/><rect x="54" y="12" width="8" height="24" rx="4" fill="#fff" stroke="#8f7cf0" stroke-width="2.5"/><rect x="79" y="12" width="8" height="24" rx="4" fill="#fff" stroke="#8f7cf0" stroke-width="2.5"/><g fill="#d9d1fa"><rect x="22" y="54" width="17" height="14" rx="3"/><rect x="45" y="54" width="17" height="14" rx="3"/><rect x="68" y="54" width="17" height="14" rx="3"/><rect x="22" y="76" width="17" height="14" rx="3"/><rect x="45" y="76" width="17" height="14" rx="3"/></g><circle cx="88" cy="90" r="22" fill="#38b048" stroke="#fff" stroke-width="5"/><path d="M78 90l8 8 14-16" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span class="sep"></span>
                    <span><strong data-t="c3t">Janji Temu</strong><small data-t="c3d">Konfirmasi dan pendaftaran sesuai jadwal kunjungan Anda</small></span>
                    <span class="go"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></span>
                </button>
                <button type="button" class="card c4 @if(!($cfg['nikAktif'] ?? false)) soon @endif" data-go="nik">
                    @unless($cfg['nikAktif'] ?? false)
                        <span class="soon-badge" data-t="soon_badge">Segera Hadir</span>
                    @endunless
                    <span class="wave"></span>
                    <span class="ico"><svg viewBox="0 0 120 120" aria-hidden="true"><g transform="rotate(-8 56 56)"><rect x="8" y="28" width="88" height="62" rx="9" fill="#fff"/><circle cx="33" cy="50" r="8.5" fill="#2080c8"/><path d="M18 78c2-11 8-15 15-15s13 4 15 15z" fill="#2080c8"/><rect x="58" y="44" width="30" height="7" rx="3.5" fill="#7fb4ea"/><rect x="58" y="58" width="22" height="7" rx="3.5" fill="#cfe1f5"/></g><circle cx="90" cy="90" r="22" fill="#38b048" stroke="#fff" stroke-width="5"/><path d="M90 78v24M78 90h24" stroke="#fff" stroke-width="7" stroke-linecap="round"/></svg></span>
                    <span class="sep"></span>
                    <span><strong data-t="c4t">Pasien Baru</strong><small data-t="c4d">Pendaftaran pertama kali di JEC</small></span>
                    <span class="go"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></span>
                </button>
            </div>
            <div class="home-foot">
                <span class="l"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M9.5 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.400-1 .9-1 1.700M12 17h.01"/></svg><b data-t="foot_b">Butuh Bantuan?</b><i class="bar"></i><span data-t="foot_t">Silakan hubungi petugas JEC di area ini.</span></span>
                <span class="r"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11V5.500a1.500 1.500 0 0 1 3 0V11m0-1.500a1.500 1.500 0 0 1 3 0V11m0-.5a1.500 1.500 0 0 1 3 0V15a6 6 0 0 1-6 6h-1a6 6 0 0 1-5-2.700L4 14.500a1.500 1.500 0 0 1 2.400-1.700L9 15"/></svg><span data-t="foot_touch">Sentuh layar untuk memilih layanan</span></span>
            </div>
            <p class="ver-home">web v{{ config('services.anjungan.version') }} &middot; <span id="exever2">exe &ndash;</span></p>
        </section>

        <!-- PASIEN BARU: cari data lewat NIK KTP -->
        <section id="nikview" aria-labelledby="nik-h">
            <button type="button" class="back" data-go="home" data-t="back_menu">&larr; Kembali ke menu</button>
            <h2 class="menu-title" id="nik-h" data-t="nik_h">Pasien baru</h2>
            <p class="menu-lead" data-t="nik_lead">Masukkan 16 digit NIK pada KTP Anda.</p>
            <div class="nik-grid" style="margin-top:22px">
                <div>
                    <input id="nik" type="text" inputmode="none" maxlength="16" autocomplete="off" data-t-ph="nik_ph" placeholder="NIK KTP" data-t-aria="nik_aria" aria-label="NIK KTP, 16 digit">
                    <div class="count" id="nikcount"><span data-t="nik_hint">Data Anda dicari di sistem JEC.</span><strong id="nikn">0 / 16</strong></div>
                    <div id="nikmsg" role="status" aria-live="polite"></div>
                    <div class="nik-act">
                        <button type="button" id="nikgo" data-t="nik_go" disabled>Cari data saya</button>
                        <button type="button" id="nikcancel" data-go="home" data-t="cancel">Batal</button>
                    </div>
                </div>
                <div class="keypad" id="nikpad">
                    <button type="button" class="nkey" data-k="1">1</button>
                    <button type="button" class="nkey" data-k="2">2</button>
                    <button type="button" class="nkey" data-k="3">3</button>
                    <button type="button" class="nkey" data-k="4">4</button>
                    <button type="button" class="nkey" data-k="5">5</button>
                    <button type="button" class="nkey" data-k="6">6</button>
                    <button type="button" class="nkey" data-k="7">7</button>
                    <button type="button" class="nkey" data-k="8">8</button>
                    <button type="button" class="nkey" data-k="9">9</button>
                    <button type="button" class="nkey fn" data-k="clear" data-t="clear">Hapus semua</button>
                    <button type="button" class="nkey" data-k="0">0</button>
                    <button type="button" class="nkey fn" data-k="back" data-t="back">Hapus</button>
                </div>
            </div>
        </section>

        <div class="panels">

            <section class="panel" aria-labelledby="h-nomor">
                <button type="button" class="back" data-go="home" data-t="back_menu">&larr; Kembali ke menu</button>
                <h2 id="h-nomor" data-t="h_nomor">Nomor kartu BPJS</h2>
                <p class="hint" data-t="hint_nomor">Nomor tertera di kartu BPJS atau aplikasi Mobile JKN.</p>

                <div class="display">
                    <input id="noka" type="text" inputmode="none" maxlength="16" autocomplete="off"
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
                        <span class="go" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></span>
                    </button>
                    <button type="button" class="method finger" data-action="finger">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M24 7C14.6 7 8 14 8 23v5"/>
                            <path d="M24 13c-6 0-10 4.6-10 10v7M24 19c-2.8 0-4.5 2.2-4.5 4.5V33"/>
                            <path d="M24 7c9.4 0 16 7 16 16v4c0 5-1.4 9-3.4 12"/>
                            <path d="M32 23c0-4.4-3.6-8-8-8M32 23v6c0 3-.8 5.6-2 8M26.5 24v8c0 2-.4 4-1.2 6"/>
                        </svg>
                        <span><strong data-t="finger">Verifikasi sidik jari</strong><small data-t="finger_d">Letakkan jari di alat pemindai</small></span>
                        <span class="go" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></span>
                    </button>
                </div>

                <div id="loading" role="status" aria-live="polite">
                    <div class="top"><div class="spin"></div><div id="loading-text"></div></div>
                    <div class="bar"><i id="loading-bar"></i></div>
                    <div class="hold" id="hold"><div class="num" id="holdnum">0</div><span class="unit" id="holdunit"></span><p data-t="hold_t">Mohon tunggu. Jangan sentuh layar, mouse, atau keyboard sampai muncul tulisan "Siap".</p></div>
                </div>

                <div id="guide" data-kind="face" aria-live="off">
                    <div class="gwrap"><svg class="g-face" viewBox="0 0 220 170" aria-hidden="true">
                        <g class="g-frame" fill="none" stroke="#0a63c9" stroke-width="7" stroke-linecap="round"><path d="M22 52V30a8 8 0 0 1 8-8h22M168 22h22a8 8 0 0 1 8 8v22M198 118v22a8 8 0 0 1-8 8h-22M52 148H30a8 8 0 0 1-8-8v-22"/></g>
                        <g class="g-head"><ellipse cx="110" cy="84" rx="38" ry="48" fill="#e6f2fd" stroke="#0b3c7d" stroke-width="5"/><circle cx="96" cy="76" r="4.500" fill="#0b3c7d"/><circle cx="124" cy="76" r="4.500" fill="#0b3c7d"/><path d="M96 102c8 8 20 8 28 0" fill="none" stroke="#0b3c7d" stroke-width="5" stroke-linecap="round"/></g>
                    </svg>
                    <svg class="g-finger" viewBox="0 0 220 170" aria-hidden="true">
                        <rect x="46" y="104" width="128" height="46" rx="12" fill="#0b3c7d"/><rect x="62" y="114" width="96" height="14" rx="7" fill="#19b4e6"/>
                        <ellipse class="g-ring" cx="110" cy="121" rx="44" ry="12" fill="none" stroke="#38b048" stroke-width="5"/>
                        <g class="g-pad"><path d="M92 22h36a10 10 0 0 1 10 10v54c0 10-8 18-18 18h-20c-10 0-18-8-18-18V32a10 10 0 0 1 10-10z" fill="#f3c9a8" stroke="#0b3c7d" stroke-width="5"/><path d="M98 78c0-8 24-8 24 0M98 88c0-12 24-12 24 0" fill="none" stroke="#b9805a" stroke-width="3.500" stroke-linecap="round"/></g>
                    </svg>
                    <p id="guide-t"></p></div>
                </div>

                <div id="status" role="status" aria-live="polite"></div>
                <div id="failact">
                    <button type="button" class="btn pri" id="failretry" data-t="fail_retry">Coba lagi</button>
                    <button type="button" class="btn pri" id="failhelp" data-t="fail_help">Panggil petugas</button>
                    <button type="button" class="btn sec" id="failhome" data-t="fail_home">Kembali ke menu</button>
                    <p id="failhelpmsg" role="status"></p>
                    <p id="failcount"></p>
                </div>
                <div id="hintbox" role="status" aria-live="polite">
                    <strong id="hint-t"></strong>
                    <ul id="hint-list"></ul>
                    <button type="button" id="helpbtn" data-t="help_btn">Minta bantuan petugas</button>
                    <p id="helpmsg"></p>
                </div>
                <button type="button" id="donebtn" data-t="done_btn">Saya sudah selesai</button>
                <button type="button" id="sep" data-t="sep">Lanjut ke pendaftaran</button>
                <button type="button" id="again" data-t="again">Pasien berikutnya</button>
            </section>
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
        <button type="button" id="sepdone" data-t="frame_done">Kembali ke Menu</button>
    </div>
    <iframe id="sepiframe" title="Pendaftaran Mandiri" src="about:blank"></iframe>
    <div id="framefail" role="alert">
        <div class="ff">
            <h3 data-t="ff_t">Halaman pendaftaran belum bisa dibuka</h3>
            <p data-t="ff_d">Koneksi ke layanan pendaftaran terputus. Silakan coba lagi, atau hubungi petugas pendaftaran.</p>
            <button type="button" id="ffretry" class="btn pri" data-t="ff_retry">Coba lagi</button>
            <button type="button" id="ffhelp" class="btn pri" data-t="fail_help">Panggil petugas</button>
            <button type="button" id="ffhome" class="btn sec" data-t="fail_home">Kembali ke menu</button>
            <p id="ffhelpmsg" role="status"></p>
            <p id="ffcount"></p>
        </div>
    </div>
</div>
<div id="pindlg" role="dialog" aria-modal="true" aria-labelledby="pin-h">
    <div class="pinbox">
        <h3 id="pin-h" data-t="pin_t">PIN petugas</h3>
        <input id="pin" type="password" inputmode="none" readonly autocomplete="off" aria-label="PIN petugas">
        <div id="pinmsg" role="alert"></div>
        <div class="keypad" id="pinpad">
            <button type="button" class="nkey" data-p="1">1</button><button type="button" class="nkey" data-p="2">2</button><button type="button" class="nkey" data-p="3">3</button>
            <button type="button" class="nkey" data-p="4">4</button><button type="button" class="nkey" data-p="5">5</button><button type="button" class="nkey" data-p="6">6</button>
            <button type="button" class="nkey" data-p="7">7</button><button type="button" class="nkey" data-p="8">8</button><button type="button" class="nkey" data-p="9">9</button>
            <button type="button" class="nkey fn" data-p="clear" data-t="clear">Hapus semua</button><button type="button" class="nkey" data-p="0">0</button><button type="button" class="nkey fn" data-p="back" data-t="back">Hapus</button>
        </div>
        <button type="button" id="pincancel" data-t="cancel">Batal</button>
    </div>
</div>
<div id="idlebar" role="alert"></div>

<script>
(() => {
    const BIO = @json(rtrim($bioUrl, '/'));

    // Versi program JEC Biometrik (exe), dibaca dari /health; "exe -" bila program belum berjalan.
    async function showExeVersion() {
        const els = [document.getElementById('exever'), document.getElementById('exever2')];
        let txt;
        try {
            const r = await fetch(BIO + '/health', {cache: 'no-store'});
            const j = await r.json();
            txt = 'exe v' + (j.version || '?');
        } catch (e) {
            txt = 'exe \u2013';
        }
        els.forEach(el => { if (el) el.textContent = txt; });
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
            s1t: 'Masukkan nomor', s1d: 'Nomor BPJS 13 digit atau NIK 16 digit',
            s2t: 'Pilih verifikasi', s2d: 'Wajah atau sidik jari',
            s3t: 'Lakukan verifikasi', s3d: 'Ikuti petunjuk di layar',
            help: 'Butuh bantuan? Hubungi petugas pendaftaran.',
            steps_aria: 'Langkah pendaftaran',
            fake: 'MODE UJI: hasil ini bukan data BPJS',
            h_nomor: 'Nomor BPJS atau NIK KTP',
            hint_nomor: 'Ketik 13 digit nomor kartu BPJS (kartu atau aplikasi Mobile JKN), atau 16 digit NIK pada KTP. Bisa juga pindai barcode/QR kartu.',
            ph: 'Ketuk angka di bawah',
            noka_aria: 'Nomor BPJS 13 digit atau NIK 16 digit',
            clear: 'Hapus semua', back: 'Hapus', back_aria: 'Hapus satu angka',
            count_hint: 'Isi 13 digit (BPJS) atau 16 digit (NIK)', count_full: 'Nomor BPJS lengkap', count_full_nik: 'NIK lengkap',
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
            home_h: 'Selamat Datang', home_h2: 'di Anjungan Pendaftaran Mandiri JEC', home_lead: 'Silakan pilih layanan yang Anda butuhkan',
            c1t: 'BPJS', c1d: 'Pendaftaran pasien dengan jaminan BPJS',
            c2t: 'Umum / Asuransi', c2d: 'Pendaftaran pasien umum atau menggunakan asuransi',
            c3t: 'Janji Temu', c3d: 'Konfirmasi dan pendaftaran sesuai jadwal kunjungan Anda',
            c4t: 'Pasien Baru', c4d: 'Pendaftaran pertama kali di JEC', soon_badge: 'Segera Hadir',
            foot_b: 'Butuh Bantuan?', foot_t: 'Silakan hubungi petugas JEC di area ini.', foot_touch: 'Sentuh layar untuk memilih layanan',
            back_menu: '← Kembali ke menu', cancel: 'Batal',
            pin_t: 'PIN petugas', pin_salah: 'PIN salah. Coba lagi.',
            ff_t: 'Halaman pendaftaran belum bisa dibuka', ff_d: 'Koneksi ke layanan pendaftaran terputus. Silakan coba lagi, atau hubungi petugas pendaftaran.', ff_retry: 'Coba lagi',
            help_btn: 'Minta bantuan petugas', help_ok: 'Permintaan bantuan sudah dicatat. Silakan hubungi petugas pendaftaran di area ini.',
            hint_face0: 'Belum berhasil? Coba tips berikut:', hint_face1: 'Wajah belum dikenali. Coba lagi dengan tips berikut:',
            hint_finger0: 'Belum berhasil? Coba tips berikut:', hint_finger1: 'Sidik jari belum terbaca. Coba lagi dengan tips berikut:',
            hint_urgent: 'Belum juga berhasil? Petugas siap membantu Anda.',
            tip_face1: 'Lepas masker, topi, dan kacamata gelap.', tip_face2: 'Hadap lurus ke kamera, berjarak sekitar satu lengan.',
            tip_face3: 'Pastikan wajah terkena cahaya dan tidak membelakangi lampu.', tip_face4: 'Posisikan wajah di dalam bingkai, lalu diam sejenak.',
            tip_finger1: 'Bersihkan dan keringkan jari Anda.', tip_finger2: 'Tempelkan seluruh ujung jari pada pemindai dan jangan bergeser.',
            tip_finger3: 'Bila belum terbaca, coba jari yang lain.',
            nik_h: 'Pasien baru', nik_lead: 'Masukkan 16 digit NIK pada KTP Anda.',
            nik_ph: 'NIK KTP', nik_aria: 'NIK KTP, 16 digit',
            nik_hint: 'Data Anda dicari di sistem JEC.', nik_go: 'Cari data saya',
            nik_belum: 'Pencarian data pasien belum tersedia di anjungan ini. Mohon hubungi petugas pendaftaran.',
            url_kosong: 'Tujuan pendaftaran belum diatur. Mohon hubungi petugas.',
            frame_title: 'Pendaftaran Mandiri', frame_done: 'Kembali ke Menu',
            frame_left: 'Sisa waktu {m}:{s}',
            frame_warn: 'Sesi berakhir dalam {n} detik. Tekan Kembali ke Menu bila sudah selesai.',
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
            hold_t: 'Mohon tunggu. Jangan sentuh layar, mouse, atau keyboard sampai muncul tulisan "Siap".', hold_sec: 'detik lagi',
            guide_face: 'Setelah "Siap": hadap lurus ke kamera, wajah di dalam bingkai, lalu diam sejenak.',
            guide_finger: 'Setelah "Siap": tempelkan ujung jari di pemindai dan jangan digeser.',
            fail_retry: 'Coba lagi', fail_help: 'Panggil petugas', fail_home: 'Kembali ke menu',
            fail_count: 'Kembali ke menu otomatis dalam {n} detik', fail_help_ok: 'Petugas sudah diberi tahu. Mohon tunggu di tempat Anda.',
            net_off: 'Koneksi internet terputus. Pendaftaran online belum bisa dibuka. Silakan menuju loket pendaftaran.',
            ff_help_ok: 'Petugas sudah diberi tahu. Mohon tunggu di tempat Anda.',
            idle_warn: 'Layar akan kembali ke awal dalam {n} detik. Sentuh layar untuk melanjutkan.',
            idle_warn_done: 'Layar akan kembali ke awal dalam {n} detik.',
            // Pesan error untuk pasien (rincian teknis hanya di konsol browser petugas)
            e01: 'Alat verifikasi di komputer ini belum siap. Mohon hubungi petugas.',
            e02: 'Komputer ini belum diizinkan memakai alat verifikasi. Mohon hubungi petugas.',
            e03: 'Alat verifikasi sedang dipakai. Tunggu sebentar, lalu coba lagi.',
            e04: 'Nomor tidak valid. Periksa kembali: 13 digit untuk BPJS atau 16 digit untuk NIK.',
            e05: 'Aplikasi verifikasi gagal dibuka. Silakan coba lagi. Bila tetap gagal, hubungi petugas.',
            e06: 'Waktu verifikasi habis (3 menit). Silakan mulai lagi atau hubungi petugas.',
            e07: 'Layanan BPJS sedang tidak dapat dihubungi. Mohon hubungi petugas.',
            e08: 'Layanan verifikasi belum disiapkan. Mohon hubungi petugas.',
            e10: 'Kode kartu tidak dikenali. Pindai ulang kartu, atau ketik nomornya.',
            e11: 'Program verifikasi di komputer ini belum mendukung NIK. Mohon hubungi petugas, atau gunakan nomor BPJS.',
            e99: 'Terjadi gangguan. Mohon hubungi petugas.',
        },
        en: {
            title: 'JEC Eye Hospital and Clinics Self-Registration Kiosk',
            sub: 'BPJS Kesehatan member verification',
            s1t: 'Enter number', s1d: '13-digit BPJS or 16-digit NIK',
            s2t: 'Choose verification', s2d: 'Face or fingerprint',
            s3t: 'Verify', s3d: 'Follow the on-screen guide',
            help: 'Need help? Please ask the registration staff.',
            steps_aria: 'Registration steps',
            fake: 'TEST MODE: this result is not BPJS data',
            h_nomor: 'BPJS number or NIK (ID card)',
            hint_nomor: 'Type the 13-digit BPJS card number (card or Mobile JKN app) or the 16-digit NIK on your ID card. You can also scan the card barcode/QR.',
            ph: 'Tap the digits below',
            noka_aria: 'BPJS number 13 digits or NIK 16 digits',
            clear: 'Clear all', back: 'Delete', back_aria: 'Delete one digit',
            count_hint: 'Enter 13 digits (BPJS) or 16 digits (NIK)', count_full: 'BPJS number complete', count_full_nik: 'NIK complete',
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
            home_h: 'Welcome', home_h2: 'to the JEC Self-Registration Kiosk', home_lead: 'Please choose the service you need',
            c1t: 'BPJS', c1d: 'Registration for patients with BPJS coverage',
            c2t: 'Private / Insurance', c2d: 'Registration for private-pay or insured patients',
            c3t: 'Appointment', c3d: 'Confirm and register for your scheduled visit',
            c4t: 'New Patient', c4d: 'First-time registration at JEC', soon_badge: 'Coming Soon',
            foot_b: 'Need help?', foot_t: 'Please ask the JEC staff in this area.', foot_touch: 'Touch the screen to choose a service',
            back_menu: '← Back to menu', cancel: 'Cancel',
            pin_t: 'Staff PIN', pin_salah: 'Wrong PIN. Try again.',
            ff_t: 'The registration page cannot be opened', ff_d: 'The connection to the registration service is down. Please try again, or ask the registration staff.', ff_retry: 'Try again',
            help_btn: 'Ask staff for help', help_ok: 'Your request for help has been noted. Please ask the registration staff in this area.',
            hint_face0: 'Not working yet? Try these tips:', hint_face1: 'Your face was not recognised. Try again with these tips:',
            hint_finger0: 'Not working yet? Try these tips:', hint_finger1: 'Your fingerprint was not read. Try again with these tips:',
            hint_urgent: 'Still not working? Our staff are ready to help.',
            tip_face1: 'Remove your mask, cap, and sunglasses.', tip_face2: 'Face the camera straight on, about an arm\'s length away.',
            tip_face3: 'Make sure your face is lit and you are not standing against a light.', tip_face4: 'Place your face inside the frame and hold still for a moment.',
            tip_finger1: 'Clean and dry your finger.', tip_finger2: 'Press your whole fingertip on the scanner and do not slide it.',
            tip_finger3: 'If it still fails, try a different finger.',
            nik_h: 'New patient', nik_lead: 'Enter the 16 digits of the NIK on your ID card.',
            nik_ph: 'NIK (ID card)', nik_aria: 'NIK, 16 digits',
            nik_hint: 'Your data is looked up in the JEC system.', nik_go: 'Find my data',
            nik_belum: 'Patient lookup is not available on this kiosk yet. Please ask the registration staff.',
            url_kosong: 'The registration destination is not set. Please contact the staff.',
            frame_title: 'Self Registration', frame_done: 'Back to Menu',
            frame_left: 'Time left {m}:{s}',
            frame_warn: 'The session ends in {n} seconds. Press Back to Menu when you have finished.',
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
            hold_t: 'Please wait. Do not touch the screen, mouse, or keyboard until "Ready" appears.', hold_sec: 'seconds left',
            guide_face: 'When "Ready": face the camera straight on, keep your face inside the frame, and hold still.',
            guide_finger: 'When "Ready": press your fingertip on the scanner and do not slide it.',
            fail_retry: 'Try again', fail_help: 'Call staff', fail_home: 'Back to menu',
            fail_count: 'Returning to the menu in {n} seconds', fail_help_ok: 'Staff have been notified. Please wait where you are.',
            net_off: 'No internet connection. Online registration cannot be opened. Please go to the registration counter.',
            ff_help_ok: 'Staff have been notified. Please wait where you are.',
            idle_warn: 'The screen will return to the start in {n} seconds. Touch the screen to continue.',
            idle_warn_done: 'The screen will return to the start in {n} seconds.',
            e01: 'The verification tool on this computer is not ready. Please contact the staff.',
            e02: 'This computer is not allowed to use the verification tool. Please contact the staff.',
            e03: 'The verification tool is in use. Please wait a moment and try again.',
            e04: 'The number is not valid. Check it: 13 digits for BPJS or 16 digits for NIK.',
            e05: 'The verification app could not be opened. Please try again. If it keeps failing, contact the staff.',
            e06: 'Verification timed out (3 minutes). Please start again or contact the staff.',
            e07: 'The BPJS service cannot be reached right now. Please contact the staff.',
            e08: 'The verification service has not been set up. Please contact the staff.',
            e10: 'The card code was not recognised. Scan the card again, or type the number.',
            e11: 'The verification program on this computer does not support NIK yet. Please contact the staff, or use the BPJS number.',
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
    const MANUAL = CFG.verifyMode !== 'vclaim';
    const idleEl = document.getElementById('idlebar');
    const countEl = document.getElementById('count');
    const countN = document.getElementById('count-n');
    const countHint = document.getElementById('count-hint');
    const keyBtns = [...document.querySelectorAll('.key')];
    const openBtns = [...document.querySelectorAll('[data-action="frista"],[data-action="finger"]')];
    const stopBtns = [...document.querySelectorAll('[data-action^="stop-"]')];
    const stepEls = [...document.querySelectorAll('#steps li')];
    const guideEl = document.getElementById('guide');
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
    let lastAct = Date.now(), verifyStart = 0;
    const touch = () => { lastAct = Date.now(); if (failTimer) failLeft = FAIL_BACK_SEC; if (ffTimer) ffLeft = FAIL_BACK_SEC; };

    // Kirim permintaan bantuan ke petugas (dicatat di log server, tanpa data pribadi).
    async function postHelp(metode, gagal, kode) {
        const tok = document.querySelector('meta[name="csrf-token"]');
        try {
            await fetch(@json(url('/biometrik/bantuan')), { method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok ? tok.content : '' },
                body: JSON.stringify({ metode, gagal: gagal || 0, kode: kode || '' }) });
        } catch (e) { /* pasien tetap diberi tahu untuk menemui petugas */ }
    }

    // Saat verifikasi gagal: Coba lagi / Panggil petugas / Kembali ke menu, dan kembali otomatis ke menu.
    const FAIL_BACK_SEC = 30;
    const failAct = document.getElementById('failact');
    const failCountEl = document.getElementById('failcount');
    const failRetryBtn = document.getElementById('failretry');
    const failHelpBtn = document.getElementById('failhelp');
    const failHelpMsg = document.getElementById('failhelpmsg');
    const FAIL_ACT_CODES = ['E01', 'E02', 'E03', 'E05', 'E06', 'E07', 'E08', 'E11', 'E99'];
    let failTimer = null, failLeft = 0, failCode = '', lastAction = null;
    function renderFailCount() { failCountEl.textContent = failTimer ? t('fail_count', { n: failLeft }) : ''; }
    function hideFailAct() {
        if (failTimer) { clearInterval(failTimer); failTimer = null; }
        failAct.classList.remove('open'); failHelpMsg.textContent = ''; failHelpBtn.disabled = false;
    }
    function showFailAct(code) {
        hideFailAct();
        failCode = code;
        failRetryBtn.style.display = (lastAction && valid()) ? '' : 'none';
        failAct.classList.add('open');
        failLeft = FAIL_BACK_SEC; renderFailCount();
        failTimer = setInterval(() => {
            if (--failLeft <= 0) { resetAll(); return; }
            renderFailCount();
        }, 1000);
    }
    failRetryBtn.addEventListener('click', () => { const a = lastAction; hideFailAct(); hideStatus(); if (a && valid()) call(a); });
    failHelpBtn.addEventListener('click', async () => {
        failHelpBtn.disabled = true;
        await postHelp(lastAction === 'finger' ? 'sidik jari' : 'wajah', lastFails, failCode);
        failHelpMsg.textContent = t('fail_help_ok');
    });
    document.getElementById('failhome').addEventListener('click', () => resetAll());

    // 13 digit = nomor kartu BPJS, 16 digit = NIK KTP
    const valid = () => /^(\d{13}|\d{16})$/.test(nokaEl.value);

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
        if (FAIL_ACT_CODES.includes(code) && view === 'bpjs') showFailAct(code); else hideFailAct();
    }
    function hideStatus() { st = null; renderStatus(); hideFailAct(); }

    // ---------------------------------------------------------------- Bahasa
    function applyLang() {
        document.documentElement.lang = lang;
        document.querySelectorAll('[data-t]').forEach(el => el.textContent = t(el.dataset.t));
        document.querySelectorAll('[data-t-ph]').forEach(el => el.placeholder = t(el.dataset.tPh));
        document.querySelectorAll('[data-t-aria]').forEach(el => el.setAttribute('aria-label', t(el.dataset.tAria)));
        langBtns.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.lang === lang)));
        renderStatus(); renderFailCount();
        refresh();
    }
    langBtns.forEach(b => b.addEventListener('click', () => { lang = b.dataset.lang; touch(); applyLang(); }));

    // ---------------------------------------------------------------- Tampilan
    function refresh() {
        const n = nokaEl.value.length;
        const locked = busy || !!loader || phase !== 'input';

        nokaEl.classList.toggle('long', n > 13);
        countN.textContent = n + ' / ' + (n > 13 ? 16 : 13);
        countEl.classList.toggle('full', n === 13 || n === 16);
        countHint.textContent = t(n === 13 ? 'count_full' : (n === 16 ? 'count_full_nik' : 'count_hint'));

        nokaEl.readOnly = locked;
        keyBtns.forEach(k => k.disabled = locked);
        openBtns.forEach(b => b.disabled = !valid() || locked);
        stopBtns.forEach(b => b.disabled = busy);
        document.querySelectorAll('.panel .back').forEach(b => b.disabled = locked);
        doneBtn.style.display = (MANUAL && phase === 'verify') ? 'block' : 'none';
        doneBtn.disabled = !!loader || busy;           // aktif setelah aplikasi siap
        const kind = currentStop === 'stop-finger' ? 'finger' : 'face';
        guideEl.dataset.kind = kind;
        guideEl.style.display = phase === 'verify' ? 'block' : 'none';
        document.body.classList.toggle('verifying', phase === 'verify');
        document.getElementById('guide-t').textContent = t('guide_' + kind);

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
        else if (v.length < 16) v += k;
        nokaEl.value = v;
        hideStatus(); touch(); refresh();
    }
    keyBtns.forEach(k => k.addEventListener('click', () => typeKey(k.dataset.key)));
    nokaEl.addEventListener('input', () => {
        nokaEl.value = nokaEl.value.replace(/\D/g, '').slice(0, 16);
        touch(); refresh();
    });

    // ---------------------------------------------------------------- Pemindai barcode/QR
    // Pemindai USB bertindak sebagai keyboard: mengetik sangat cepat lalu menekan Enter.
    // Rentetan cepat (>= 3 karakter berjarak <= 40 md) diperlakukan sebagai hasil pindai, bukan ketikan orang.
    let sb = '', sLast = 0, sFast = 0;
    function handleScan(raw) {
        const m = raw.match(/(?<!\d)(?:\d{16}|\d{13})(?!\d)/);              // QR boleh berisi teks lain di sekitar nomor
        const digits = raw.replace(/\D/g, '');
        const noka = m ? m[0] : ((digits.length === 13 || digits.length === 16) ? digits : null);
        if (!noka) { fail('E10', 'isi pindaian: ' + raw.slice(0, 40)); return; }
        nokaEl.value = noka;
        show('scanned', 'ok');
        refresh();
    }
    document.addEventListener('keydown', e => {
        if (view !== 'bpjs' || phase !== 'input' || busy || loader) return;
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
    const holdEl = document.getElementById('hold'), holdNum = document.getElementById('holdnum'), holdUnit = document.getElementById('holdunit');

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
        holdEl.classList.remove('on');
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
            const sisa = Math.ceil(estSec - s);
            holdNum.textContent = sisa > 0 ? sisa : '\u2026';
            holdUnit.textContent = sisa > 0 ? t('hold_sec') : '';
            holdEl.classList.add('on');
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
    let frameTimer = null, frameUrl = '';
    const failEl = document.getElementById('framefail');
    // Cek dulu apakah layanan pendaftaran terjangkau; bila tidak, tampilkan pesan, bukan layar putih.
    async function reachable(url) {
        const c = new AbortController(), to = setTimeout(() => c.abort(), 8000);
        try { await fetch(url, { mode: 'no-cors', cache: 'no-store', signal: c.signal }); return true; }
        catch (e) { return false; }
        finally { clearTimeout(to); }
    }
    async function loadFrame(url) {
        failEl.style.display = 'none'; iframeEl.style.display = 'block'; iframeEl.src = 'about:blank';
        const ok = await reachable(url);
        if (frameUrl !== url || frameEl.style.display !== 'flex') return;       // sudah ditutup atau berganti
        if (ok) iframeEl.src = url;
        else { iframeEl.style.display = 'none'; failEl.style.display = 'grid'; ffStart(); }
    }
    // Layanan pendaftaran tidak terjangkau: Coba lagi / Panggil petugas / Kembali, dan kembali otomatis.
    let ffTimer = null, ffLeft = 0;
    const ffCount = document.getElementById('ffcount'), ffHelpMsg = document.getElementById('ffhelpmsg'), ffHelpBtn = document.getElementById('ffhelp');
    function ffRender() { ffCount.textContent = ffTimer ? t('fail_count', { n: ffLeft }) : ''; }
    function ffStop() { if (ffTimer) { clearInterval(ffTimer); ffTimer = null; } ffRender(); ffHelpMsg.textContent = ''; ffHelpBtn.disabled = false; }
    function ffStart() {
        ffStop(); ffLeft = FAIL_BACK_SEC; ffRender();
        ffTimer = setInterval(() => { if (--ffLeft <= 0) { closeFrame(); return; } ffRender(); }, 1000);
    }
    document.getElementById('ffretry').addEventListener('click', () => { ffStop(); if (frameUrl) loadFrame(frameUrl); });
    ffHelpBtn.addEventListener('click', async () => { ffHelpBtn.disabled = true; await postHelp('pendaftaran', 0, 'NET'); ffHelpMsg.textContent = t('ff_help_ok'); });
    document.getElementById('ffhome').addEventListener('click', () => closeFrame());

    function closeFrame() {
        ffStop();
        if (frameTimer) { clearInterval(frameTimer); frameTimer = null; }
        frameEl.style.display = 'none';
        frameUrl = ''; failEl.style.display = 'none'; iframeEl.style.display = 'block';
        iframeEl.src = 'about:blank';                              // kosongkan sesi pasien di dalam bingkai
        resetAll();
    }
    function openFrame(url) {
        phase = 'frame'; refresh(); hideIdle();
        frameUrl = url;
        frameEl.style.display = 'flex';
        loadFrame(url);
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
    // Petunjuk saat verifikasi belum berhasil: muncul setelah ada penolakan (fails) atau 45 detik tanpa hasil.
    const hintBox = document.getElementById('hintbox');
    let readyAt = 0, helpSent = false, lastFails = 0;
    function hideHint() { hintBox.style.display = 'none'; hintBox.classList.remove('urgent'); readyAt = 0; helpSent = false; document.getElementById('helpmsg').textContent = ''; document.getElementById('helpbtn').disabled = false; }
    function hintTick(d) {
        if (phase !== 'verify' || d.state !== 'ready') { hintBox.style.display = 'none'; return; }
        if (!readyAt) readyAt = Date.now();
        const fails = d.fails || 0, waited = (Date.now() - readyAt) / 1000;
        lastFails = fails;
        if (!fails && waited < 45) { hintBox.style.display = 'none'; return; }
        const face = currentStop ? currentStop === 'stop-frista' : true;
        const kind = face ? 'face' : 'finger';
        const tips = face ? ['tip_face1', 'tip_face2', 'tip_face3', 'tip_face4'] : ['tip_finger1', 'tip_finger2', 'tip_finger3'];
        const urgent = fails >= 3 || waited >= 100;
        document.getElementById('hint-t').textContent = t(urgent ? 'hint_urgent' : 'hint_' + kind + (fails ? '1' : '0'));
        const ul = document.getElementById('hint-list');
        ul.innerHTML = '';
        tips.forEach(k => { const li = document.createElement('li'); li.textContent = t(k); ul.appendChild(li); });
        hintBox.classList.toggle('urgent', urgent);
        hintBox.style.display = 'block';
    }
    document.getElementById('helpbtn').addEventListener('click', async () => {
        if (helpSent) return;
        helpSent = true; document.getElementById('helpbtn').disabled = true;
        const tok = document.querySelector('meta[name="csrf-token"]');
        try {
            await fetch(@json(url('/biometrik/bantuan')), { method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok ? tok.content : '' },
                body: JSON.stringify({ metode: currentStop === 'stop-finger' ? 'sidik jari' : 'wajah', gagal: lastFails }) });
        } catch (e) { /* tetap beri tahu pasien untuk menemui petugas */ }
        document.getElementById('helpmsg').textContent = t('help_ok');
    });

    function stopWatch() {
        hideHint();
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
                if (verifiedTimer !== timer) return;
                hintTick(d);
                if (!d.verified) return;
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

    // ---------------------------------------------------------------- Menu depan
    // Tiga layar: home (4 kartu), bpjs (alur nomor + verifikasi), nik (pasien baru).
    let view = 'home';
    const nikEl = document.getElementById('nik');
    const nikGo = document.getElementById('nikgo');
    const nikMsg = document.getElementById('nikmsg');
    function setView(v) {
        view = v;
        document.body.classList.remove('view-home', 'view-bpjs', 'view-nik', 'staff-on');
        document.body.classList.add('view-' + v);
        nikEl.value = ''; nikMsg.style.display = CFG.nikAktif ? 'none' : 'block'; nikRefresh();
        touch();
    }
    // Umum/Asuransi dan Janji temu: langsung ke web pendaftaran, tanpa nomor BPJS dan tanpa verifikasi.
    function openDirect(url) {
        if (!url) { show('url_kosong', 'err'); setView('bpjs'); return; }
        lastNoka = '';
        const u = url.split('{noka}').join('');
        if (CFG.sepMode === 'redirect') location.href = u; else openFrame(u);
    }
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-go]');
        if (!b) return;
        const go = b.dataset.go;
        if (go === 'umum') openDirect(CFG.umumUrl);
        else if (go === 'janji') openDirect(CFG.janjiUrl);
        else if (go === 'home') { if (phase !== 'input' || busy || loader) return; nokaEl.value = ''; hideStatus(); setView('home'); refresh(); }
        else { hideStatus(); setView(go === 'nik' ? 'nik' : 'bpjs'); }
    });

    // Tombol petugas disembunyikan: tekan lama logo di panel kiri (3 detik), lalu PIN bila diatur.
    const pinDlg = document.getElementById('pindlg'), pinEl = document.getElementById('pin'), pinMsg = document.getElementById('pinmsg');
    let staffTimer = null;
    function unlockStaff() {
        pinDlg.classList.remove('open');
        document.body.classList.add('staff-on');
        clearTimeout(staffTimer);
        staffTimer = setTimeout(() => document.body.classList.remove('staff-on'), 120000);
    }
    function askStaff() {
        if (view !== 'bpjs') return;
        if (!CFG.staffPin) { unlockStaff(); return; }
        pinEl.value = ''; pinMsg.textContent = ''; pinDlg.classList.add('open');
    }
    document.querySelectorAll('.side .logo, .side .ver').forEach(el => {
        let tm = null;
        el.addEventListener('pointerdown', () => { tm = setTimeout(askStaff, 3000); });
        ['pointerup', 'pointerleave', 'pointercancel'].forEach(ev => el.addEventListener(ev, () => clearTimeout(tm)));
    });
    document.getElementById('pinpad').addEventListener('click', e => {
        const b = e.target.closest('[data-p]'); if (!b) return;
        const k = b.dataset.p;
        if (k === 'clear') pinEl.value = ''; else if (k === 'back') pinEl.value = pinEl.value.slice(0, -1); else if (pinEl.value.length < 12) pinEl.value += k;
        pinMsg.textContent = '';
        if (CFG.staffPin && pinEl.value.length === CFG.staffPin.length) {
            if (pinEl.value === CFG.staffPin) unlockStaff();
            else { pinMsg.textContent = t('pin_salah'); pinEl.value = ''; }
        }
    });
    document.getElementById('pincancel').addEventListener('click', () => pinDlg.classList.remove('open'));

    // Pasien baru: pencarian NIK KTP. Sambungkan ke API internal JEC di fungsi cariNik() bila sudah tersedia.
    function nikRefresh() {
        const n = nikEl.value.length;
        document.getElementById('nikn').textContent = n + ' / 16';
        nikGo.disabled = !CFG.nikAktif || n !== 16;
    }
    async function cariNik(nik) {
        // TODO: panggil API pencarian pasien (mis. via route Laravel yang meneruskan ke sistem internal JEC).
        return { tersedia: false };
    }
    // Fitur belum tersambung ke SIMRS (ANJUNGAN_NIK_AKTIF=false secara bawaan): kunci layar, tampilkan info tetap.
    if (!CFG.nikAktif) {
        nikEl.disabled = true;
        nikGo.disabled = true;
        document.querySelectorAll('#nikpad .nkey').forEach(k => k.disabled = true);
        const soon = document.createElement('span');
        soon.dataset.t = 'nik_belum';
        nikMsg.className = 'err'; nikMsg.style.display = 'block'; nikMsg.appendChild(soon);
    }
    nikGo.addEventListener('click', async () => {
        if (nikEl.value.length !== 16) return;
        const r = await cariNik(nikEl.value);
        nikMsg.className = 'err'; nikMsg.style.display = 'block';
        if (!r.tersedia) nikMsg.textContent = t('nik_belum');
    });
    nikEl.addEventListener('input', () => { nikEl.value = nikEl.value.replace(/\D/g, '').slice(0, 16); nikMsg.style.display = 'none'; touch(); nikRefresh(); });
    document.querySelectorAll('.nkey').forEach(k => k.addEventListener('click', () => {
        let v = nikEl.value;
        if (k.dataset.k === 'clear') v = '';
        else if (k.dataset.k === 'back') v = v.slice(0, -1);
        else if (v.length < 16) v += k.dataset.k;
        nikEl.value = v; nikMsg.style.display = 'none'; touch(); nikRefresh();
    }));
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

        hideFailAct();
        if (a.needNoka) lastAction = key;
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
                    phase = 'verify'; verifyStart = Date.now();
                    const stopKey = key === 'frista' ? 'stop-frista' : 'stop-finger';
                    currentStop = stopKey;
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
            else if (res.status === 400) fail(nokaValue && nokaValue.length === 16 ? 'E11' : 'E04', text);   // E11: program lama menolak NIK
            else fail('E05', 'HTTP ' + res.status + ' ' + text);
        } finally {
            busy = false; refresh();
        }
    }
    [...openBtns, ...stopBtns].forEach(b => b.addEventListener('click', () => call(b.dataset.action)));

    // ---------------------------------------------------------------- Pasien berikutnya / kembali otomatis
    function resetAll() {
        stopWatch(); stopLoading(); clearSep(); hideFailAct(); ffStop();
        phase = 'input'; lastAction = null;
        nokaEl.value = '';
        againEl.style.display = 'none';
        lang = CFG.lang;                                          // bahasa kembali ke bawaan untuk pasien berikutnya
        st = null; sb = ''; sFast = 0;
        setView('home');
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
        const dirty = phase === 'done' || view !== 'home' || nokaEl.value.length > 0 || !!st || lang !== CFG.lang;
        if (!limit || !dirty || busy || loader) { hideIdle(); return; }
        const left = Math.ceil(limit - (Date.now() - lastAct) / 1000);
        if (left <= 0) { resetAll(); return; }
        if (left <= 15) showIdle(left); else hideIdle();
    }, 1000);
    // Penjaga: bila verifikasi menggantung lebih dari 4 menit (melebihi batas 3 menit), paksa kembali ke menu.
    setInterval(() => {
        if (phase === 'verify' && verifyStart && Date.now() - verifyStart > 240000) { verifyStart = 0; resetAll(); }
    }, 5000);

    // Pita peringatan di menu depan bila layanan pendaftaran online tidak terjangkau (internet putus).
    const netBar = document.getElementById('netbar');
    let netUrl = '';
    try { netUrl = new URL(CFG.sepUrl || CFG.umumUrl || CFG.janjiUrl || '', location.href).origin + '/'; } catch (e) { netUrl = ''; }
    async function netCheck() {
        if (!netUrl || netUrl === location.origin + '/') return;
        const ok = navigator.onLine !== false && await reachable(netUrl);
        netBar.classList.toggle('on', !ok);
    }
    netCheck(); setInterval(netCheck, 30000);
    window.addEventListener('online', netCheck); window.addEventListener('offline', netCheck);

    // Jam dan tanggal di menu depan (zona waktu Jakarta)
    function tickClock() {
        const now = new Date(), loc = lang === 'en' ? 'en-GB' : 'id-ID';
        const hm = new Intl.DateTimeFormat(loc, { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' }).format(now).replace('.', ':');
        document.getElementById('clk-t').textContent = hm + ' WIB';
        document.getElementById('clk-d').textContent = new Intl.DateTimeFormat(loc, { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(now);
    }
    tickClock(); setInterval(tickClock, 1000);
    document.getElementById('badge-test').hidden = !(CFG.fake && !MANUAL);
    applyLang();
})();
</script>
</body>
</html>
