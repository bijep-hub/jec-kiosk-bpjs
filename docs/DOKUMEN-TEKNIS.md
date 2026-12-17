# Dokumen teknis: Anjungan Pendaftaran Mandiri JEC

Dokumen ini menjelaskan cara kerja sistem dari ujung ke ujung, supaya developer dapat memahami, memelihara,
dan membangunnya ulang. Panduan pemasangan dan pemakaian ada di [PANDUAN.md](PANDUAN.md).

- Versi yang dijelaskan: JEC Biometrik **1.5.11**, halaman web `biometrik` **1.7.1** (Laravel 12, PHP 8.2).
- Bahasa: Indonesia. Nama berkas dan kode ditulis apa adanya.

---

## 1. Tujuan dan ruang lingkup

**Masalah.** Pendaftaran pasien BPJS di klinik mewajibkan verifikasi biometrik (wajah lewat aplikasi **Frista**,
atau sidik jari lewat **Aplikasi Sidik Jari BPJS**). Dua aplikasi itu buatan BPJS, berbasis desktop Windows, tidak
punya API lokal, dan dioperasikan petugas. Tujuannya: pasien melakukannya sendiri di anjungan, tanpa petugas.

**Yang dibuat.**
1. Halaman web anjungan (layar sentuh): pasien memasukkan atau memindai nomor kartu BPJS (13 digit) atau NIK (16 digit), memilih wajah atau
   sidik jari, lalu dilanjutkan ke web pendaftaran.
2. Program Windows kecil, **JEC Biometrik** (`jec-biometrik.exe`), yang mengotomatiskan Frista dan aplikasi sidik
   jari: membuka, login, mengisi nomor peserta, dan mendeteksi kapan verifikasi selesai.

**Yang bukan bagian sistem ini.**
- Proses verifikasi itu sendiri (pencocokan wajah atau sidik jari ke server BPJS). Dilakukan penuh oleh aplikasi BPJS.
- Pendaftaran/SEP. Dilakukan web lain (`self-service`) yang hanya ditampilkan atau dituju.
- **Tidak ada pemanggilan API BPJS dari sistem ini** pada mode bawaan. (Ada mode `vclaim` opsional, lihat 6.9.)

**Prinsip rancangan.** Sistem ini adalah *robot yang menekan tombol* di aplikasi BPJS. Karena itu segala sesuatu
yang rapuh (judul jendela, nama kontrol, teks hasil) dijadikan konfigurasi, bukan nilai tetap di kode.

---

## 2. Arsitektur

```mermaid
flowchart LR
    subgraph PC["Komputer anjungan (Windows)"]
        direction TB
        BR["Browser<br/>halaman anjungan"]
        JB["JEC Biometrik<br/>Flask, 127.0.0.1:5000"]
        FR["Frista<br/>(Tk, frista.exe)"]
        FP["Aplikasi Sidik Jari<br/>(WPF, After.exe)"]
        BR -- "HTTP GET (fetch)" --> JB
        JB -- "AutoIt: ketik, klik, kunci input<br/>Win32/UIA: baca jendela" --> FR
        JB -- "AutoIt + UI Automation" --> FP
    end
    SRV["Server web anjungan<br/>Laravel/Apache, port 8000"]
    SEP["Web pendaftaran<br/>(self-service)"]
    BPJS["Server BPJS<br/>(Frista / sidik jari)"]
    BR -- "memuat halaman" --> SRV
    BR -- "iframe atau pindah halaman" --> SEP
    FR -- "verifikasi wajah" --> BPJS
    FP -- "verifikasi sidik jari" --> BPJS
```

| Komponen | Teknologi | Tempat berjalan | Tugas |
|---|---|---|---|
| Halaman anjungan | Laravel 12 (Blade), JavaScript murni, CSS | Server web (bisa komputer yang sama) | Antarmuka pasien, alur layar, pengatur waktu |
| JEC Biometrik | Python 3.11, Flask, flask-cors, pyautoit, PyInstaller | **Tiap komputer anjungan**, `127.0.0.1:5000` | Mengendalikan aplikasi BPJS dan mendeteksi selesai |
| Frista, Aplikasi Sidik Jari | Aplikasi BPJS | Tiap komputer anjungan | Verifikasi biometrik ke server BPJS |
| Web pendaftaran | Sistem lain | Di luar proyek ini | Pendaftaran/SEP |

**Fakta arsitektur yang menentukan banyak hal lain:**
1. Browser memanggil `http://127.0.0.1:5000` dari **sisi pengunjung** (JavaScript `fetch`), bukan dari server web.
   Maka tiap komputer anjungan wajib menjalankan JEC Biometrik, Frista, dan aplikasi sidik jari sendiri.
2. Server web boleh satu untuk semua anjungan. Server tidak pernah memanggil JEC Biometrik.
3. JEC Biometrik hanya mendengarkan `127.0.0.1`, jadi tidak terbuka ke jaringan.

---

## 3. Alur proses

### 3.1 Alur verifikasi BPJS (jalur utama)

```mermaid
sequenceDiagram
    autonumber
    actor P as Pasien
    participant B as Browser (anjungan)
    participant J as JEC Biometrik :5000
    participant A as Frista / Aplikasi Sidik Jari
    participant S as Web pendaftaran

    P->>B: Ketik 13 digit (BPJS) atau 16 digit (NIK), atau pindai barcode/QR kartu
    P->>B: Pilih "Verifikasi wajah" / "sidik jari"
    B->>J: GET /run_exe?no_peserta=NOKA  (atau /run_finger_exe)
    J-->>B: 200 {status: running}
    par Makro di JEC Biometrik
        J->>A: matikan instans lama, jalankan aplikasi
        J->>A: tunggu jendela login, kunci input
        J->>A: ketik username, password, tekan Login
        J->>A: tunggu jendela utama, ketik nomor peserta
        J->>J: state = ready, mulai pemantau jendela
    and Halaman menunggu
        loop tiap 500 ms
            B->>J: GET /status
            J-->>B: {state: starting | logging_in | ready | error}
        end
    end
    B-->>P: "Siap. Lakukan verifikasi"
    P->>A: Hadapkan wajah / tekan alat sidik jari
    A-->>P: hasil di jendela aplikasi (kotak pesan atau tombol)
    loop tiap 1 detik
        J->>A: baca judul, teks, UIA, dan keberadaan proses
        J->>J: cocokkan pola / cek aplikasi menutup sendiri
    end
    J->>J: verified = true
    B->>J: GET /status  ->  {verified: true}
    B-->>P: "Anda akan diarahkan ke pendaftaran dalam 2 detik"
    B->>J: GET /stop_exe (atau /stop_finger_exe)
    B->>S: tampilkan web pendaftaran (iframe layar penuh)
    P->>B: Tekan "Selesai" (atau batas waktu 10 menit)
    B->>B: kosongkan sesi, kembali ke layar awal
```

Cadangan manual: tombol **Lanjut ke pendaftaran** pada langkah verifikasi menutup aplikasi dan membuka web
pendaftaran saat itu juga (dipakai bila pola selesai belum cocok).

### 3.2 Alur pasien umum atau asuransi

Pasien menekan **Pasien umum atau asuransi**. Tidak ada nomor, tidak ada pemanggilan ke JEC Biometrik. Halaman
langsung menampilkan web pendaftaran (alamat `ANJUNGAN_UMUM_URL`, bila kosong memakai `ANJUNGAN_SEP_URL`).

### 3.3 Alur gagal dan batas waktu

| Situasi | Perilaku |
|---|---|
| JEC Biometrik tidak berjalan | `fetch` gagal, layar menampilkan **E01** |
| Origin tidak diizinkan | HTTP 403, **E02** |
| Makro lain sedang berjalan | HTTP 409, **E03** |
| Nomor bukan 13 atau 16 digit | HTTP 400 atau validasi di halaman, **E04**. Bila 16 digit ditolak program lama: **E11** |
| Aplikasi gagal dibuka atau login | state `error`, **E05** (pesan teknis hanya ke konsol browser) |
| Verifikasi tidak selesai 3 menit | aplikasi ditutup, layar kembali, **E06** |
| Wajah/sidik jari tidak dikenali | tidak ada pola cocok; aplikasi tetap terbuka, pasien coba lagi di aplikasi |
| Pasien meninggalkan layar | layar kembali ke awal, didahului peringatan 15 detik (lihat 6.3) |
| Verifikasi menggantung lebih dari 4 menit | penjaga halaman memaksa kembali ke menu (6.3) |

Pada kegagalan yang berkode (lihat 6.4) halaman menampilkan **aksi saat gagal**: *Coba lagi*, *Panggil petugas*, dan
*Kembali ke menu*, dengan kembali otomatis ke menu setelah 30 detik (6.3).

---

## 4. Kontrak antar komponen

### 4.1 API JEC Biometrik (semua `GET`)

| Endpoint | Parameter | Respons | Keterangan |
|---|---|---|---|
| `/run_exe` | `no_peserta` (13 digit BPJS atau 16 digit NIK) | `200 {status:"running"}`, `400`, `409` | Menjalankan makro Frista di latar belakang |
| `/run_finger_exe` | `no_peserta` | idem | Makro aplikasi sidik jari |
| `/stop_exe`, `/stop_finger_exe` | - | `200` atau `404 "<image> not found."` | Menutup aplikasi (`taskkill /F /T`), state kembali `idle`. `404` = sudah tertutup |
| `/status` | - | `{state, app, message, since, verified, busy}` | Dipoll halaman |
| `/health` | - | `{ok, app, version}` | Cek hidup |
| `/uji_login` | `app=frista\|finger` | `{ok, message}` | Uji login satu kali (lihat 5.9) |
| `/jendela` | `app=frista\|finger` | `{windows:[{title,text}], uia:[...]}` | Menyelidiki isi jendela |

Nama `run_exe`, `run_finger_exe`, `stop_exe`, `stop_finger_exe` dipertahankan dari program lama (`autobiometrik`)
agar halaman lama tetap kompatibel.

`state` ∈ `idle | starting | logging_in | ready | error`. `verified` bernilai `true` hanya saat `state=ready` dan
pemantau menemukan tanda selesai; direset setiap state berubah.

### 4.2 Endpoint server web (Laravel)

| Route | Fungsi |
|---|---|
| `GET /` | Alihkan ke `/biometrik` |
| `GET /biometrik` | Halaman anjungan. Menyuntikkan `bioUrl` dan objek `cfg` (lihat 6.2) |
| `POST /biometrik/bantuan` | Pasien menekan *Panggil petugas*. Body `{metode, gagal, kode}`; dicatat di log Laravel (`Log::warning`, tanpa nomor atau nama pasien) agar petugas dapat menelusuri. Dibatasi `throttle:6,1`. Dilindungi token CSRF |
| `GET /biometrik/status/{noka}` | **Hanya untuk mode `vclaim`.** `{valid}`; kesalahan `{code: bad_number \| not_configured \| unreachable}` dengan status 422/502 |

---

## 5. JEC Biometrik (`jec-biometrik/app.py`)

### 5.1 Struktur

Satu berkas Python. Bagian utama: konfigurasi, state, alat bantu Windows, makro Frista, makro sidik jari,
pemantau jendela, server Flask. Dibungkus PyInstaller `--onefile --collect-all autoit` menjadi `jec-biometrik.exe`.
`config.json` dibaca dari folder tempat exe berada (bukan folder kerja); bila belum ada dibuat dari templat.

### 5.2 Konfigurasi (`config.json`)

| Kunci | Bawaan | Arti |
|---|---|---|
| `frista_path`, `finger_path` | lokasi pemasangan umum | Path aplikasi BPJS |
| `username`, `password` | kosong | Akun BPJS untuk login otomatis. **Rahasia** |
| `host`, `port` | `127.0.0.1`, `5000` | Alamat dengar |
| `allowed_origins` | `[]` | Alamat web (selain localhost) yang boleh memanggil, mis. `http://192.168.12.180:8000` |
| `frista_login_title`, `frista_main_title`, `finger_title` | judul jendela | Dicocokkan sebagai **awalan** (regex) |
| `frista_noka_control` | `TkChild2` | Nama kontrol kolom nomor di Frista |
| `timeout_sec`, `key_delay_sec` | `30`, `0.15` | Batas tunggu jendela, jeda antar ketikan |
| `finger_login_wait_sec`, `finger_send_noka` | `3`, `true` | Jeda setelah login sidik jari sebelum mengetik nomor |
| `block_input` | `true` | Kunci keyboard dan mouse selama mengetik |
| `dry_run` | `false` | Buka aplikasi dan cari jendela, tanpa mengetik apa pun |
| `frista_success_patterns`, `finger_success_patterns` | `[]` | Regex tanda verifikasi selesai |
| `learn` | `false` | Catat perubahan jendela ke log (awalan `[belajar]`) |
| `verify_poll_sec` | `1.0` | Interval pemantau |
| `detect_app_closed` | `true` | Aplikasi menutup sendiri dianggap selesai |
| `finger_uia` | `true` | Baca teks aplikasi sidik jari lewat UI Automation |

### 5.3 State dan penguncian

```mermaid
stateDiagram-v2
    [*] --> idle
    idle --> starting: /run_* diterima (kunci makro diambil)
    starting --> logging_in: jendela login/aplikasi muncul
    logging_in --> ready: nomor peserta terisi
    logging_in --> error: jendela tak muncul / login gagal
    starting --> error: file aplikasi tak ditemukan / timeout
    ready --> idle: /stop_* atau pemantau selesai
    error --> idle: /stop_*
    ready --> ready: verified=true (pemantau)
```

- **Satu makro pada satu waktu.** `threading.Lock` (`_run_lock`); permintaan kedua mendapat `409`.
- Makro berjalan di thread latar; permintaan HTTP langsung kembali `200`. Kemajuan dibaca lewat `/status`.
- `finally` selalu melepas kunci input dan kunci makro.

### 5.4 Makro Frista (aplikasi Tk)

0. **Aplikasi baru dibuka saat pasien memilih metode** (v1.5.11). Frista tidak dipanaskan di latar belakang sebelumnya.
   Uji coba "buka Frista diam-diam" (v1.5.9/1.5.10) ditarik: Frista (Tk) menampilkan jendelanya sendiri sesaat
   setelah diminimalkan sehingga menutupi aplikasi sidik jari. Frista mengabaikan `SW_SHOWMINNOACTIVE`.
   Waktu buka dingin Frista 6 sampai 25 detik di PC anjungan; itu sebabnya halaman memberi hitung mundur (6.3).
1. `taskkill frista.exe` (buang instans lama), jalankan `frista_path`.
2. Tunggu jendela `^Login Frista` dan kontrol `TkChild4` (username) serta `TkChild3` (password).
3. `win_activate`, **BlockInput(true)** (dengan pengaman waktu, lihat 5.6).
4. `control_focus(TkChild4)`; ketik username (mode *raw*); `{TAB}`; ketik password ke `TkChild3`.
5. **`{TAB}` lalu `{SPACE}` ke `Button1`** (tombol Login).
6. Tunggu jendela utama `^Frista (Face Recognition BPJS Kesehatan)`. Cadangan bila belum: `control_click(Button1)`,
   lalu `{ENTER}` di kolom password.
7. Ketik nomor peserta ke `TkChild2` (mode raw). State `ready`, lalu pemantau dimulai.

8. **Klik otomatis sampai berhasil (v1.5.1).** Setelah `ready`, `auto_click_frista` berjalan di thread sendiri:
   - **Ambil Foto** hanya diklik bila kotak biru deteksi wajah Frista terlihat pada 2 pembacaan berturut-turut
     (`blue_box_present`: isi jendela dibaca lewat `PrintWindow`, lalu dihitung piksel biru murni 0,0,255 **per piksel**
     dengan `array('I')`; ambang `frista_blue_min_pixels`). Frista sendiri yang memutuskan wajah pas, program hanya
     menunggu tandanya.
   - **Verifikasi Wajah** diklik begitu tampil, lalu program menunggu hasil `frista_verif_wait_sec`.
   - **Gagal / tidak dikenali**: kotak pesan milik `frista.exe` yang bukan jendela utama dan tidak cocok pola sukses
     ditutup (BM_CLICK pada tombol kotak pesan standar). Bila Frista kembali sendiri ke ambil foto, siklus berulang; bila
     masih di layar verifikasi (dua tombol), tombol bawah ("Batal") diklik sekali untuk kembali. Ulangi sampai sukses
     atau `frista_auto_max_sec`.
   - Tombol dikenali dari teks (`ambil foto`, `verifikasi wajah`); bila teks tak terbaca dipakai susunan layar
     (satu tombol = Ambil Foto; dua tombol = atas Verifikasi Wajah, bawah Batal).
   - Tanda sukses (kotak pesan "berhasil verifikasi wajah") tetap ditangkap pemantau 5.7, yang menandai `verified`.

   **Pengenalan tombol (v1.5.2):** teks tombol Tk sering tak terbaca lewat `WM_GETTEXT`, jadi `button_kind` memakai teks
   bila ada, lalu **warna latar tombol** (biru = Ambil Foto, hijau = Verifikasi Wajah, merah = Batal; piksel dekat sudut
   dibaca lewat `PrintWindow`). Menebak dari jumlah tombol dihapus: layar isian nomor kosong hanya punya "Batal", dan
   tebakan lama bisa menganggapnya Ambil Foto lalu membatalkan sesi.
   **Sukses** = kotak pesan berpola sukses (tidak pernah ditutup program), ATAU Frista kembali ke layar isian nomor kosong
   (hanya tombol Batal, terbaca 2 kali) setelah "Verifikasi Wajah" diklik tanpa kegagalan. Sinyal kedua perlu karena
   Frista mereset dirinya setelah sukses dan popup bisa hilang sebelum sempat dibaca pemantau. Kotak pesan dianggap
   **gagal** hanya bila teksnya terbaca, sama 2 pembacaan berturut-turut, dan tidak mengandung "berhasil" (kotak pesan
   baru bisa terbaca kosong sesaat; menutupnya saat itu akan menutup popup sukses).

   **Pesan Frista yang dikenali (v1.5.3, dari log lapangan):**

   | Pesan | Arti | Tindakan program |
   |---|---|---|
   | "Anda berhasil verifikasi wajah" | Verifikasi baru berhasil | Sukses; popup dibiarkan |
   | "Peserta telah terdaftar hari ini." | Peserta sudah terverifikasi hari ini | **Sukses** (bukan gagal); popup dibiarkan |
   | "NIK Harus Angka" | Kolom nomor kosong (sesi hilang) | Tutup pesan lalu **berhenti** mengklik |
   | pesan lain berteks terbaca | Gagal / tidak dikenali | Tutup, kembali ke ambil foto, ulangi |

   Sebelum setiap klik, `noka_filled` memeriksa kolom nomor (kontrol `frista_noka_control`) dari tampilannya: tidak ada
   piksel gelap = kosong, klik dibatalkan dan alur berhenti. Frista mengosongkan kolom itu setelah "sudah terdaftar" atau
   sukses; tanpa pemeriksaan ini program terus menekan tombol di layar kosong dan memunculkan "NIK Harus Angka"
   berulang-ulang (bolak-balik). Warna tombol dibaca sebagai **warna paling dominan** (bukan satu piksel sudut yang
   bisa berupa tepi bevel). `autoit.control_get_handle` meminta **handle jendela (int)**, bukan spesifikasi judul, dan
   mengembalikan angka desimal.

   Dua jebakan yang ditemukan saat pengujian: **tombol Tk mengabaikan `BM_CLICK` dan `WM_LBUTTON*` yang dikirim ke
   jendela**, jadi dipakai klik mouse sungguhan (`autoit.mouse_click` setelah `SetForegroundWindow`, kursor
   dikembalikan); dan **mencari pola byte `FF 00 00` salah**, karena alfa 255 diikuti piksel hitam tampak sama, jadi
   penghitungan harus sejajar per piksel.

**Pelajaran penting (sumber bug nyata):**
- **Tk punya fokus sendiri**, terpisah dari fokus Windows. `control_focus` tidak memindahkan fokus Tk. Pindah antar
  kolom harus dengan `{TAB}`.
- **Spasi tanpa `{TAB}` sebelumnya masuk ke kolom password** (password menjadi salah satu karakter lebih panjang).
  Itu penyebab gagal login yang sempat dikira "akun salah". Sebelum `{SPACE}` ke tombol, fokus Tk harus sudah
  dipindah ke tombol dengan `{TAB}`.
- Ketik username/password dengan `control_send(..., mode=1)` (raw) agar karakter seperti `! + ^ { } # %` tidak
  ditafsirkan AutoIt sebagai perintah.
- Judul jendela diubah-ubah BPJS (nomor versi), jadi dicocokkan sebagai awalan, bukan sama persis.

### 5.5 Makro aplikasi sidik jari (WPF)

Nomor 13 digit memilih pilihan **BPJS**, nomor 16 digit memilih **NIK** (`pilih_jenis_nomor_finger`, pola
`finger_radio_bpjs` / `finger_radio_nik`). Pilihan radio harus lewat **klik mouse sungguhan**: `Select()` UI Automation
hanya mengubah tampilan dan tidak mengganti batas karakter kolom (13 atau 16).

WPF tidak punya jendela anak Win32, jadi **tidak ada nama kontrol** yang bisa dipakai. Makro hanya memakai keyboard
ke jendela `Aplikasi Registrasi Sidik Jari`: `username`, `{TAB}`, `password`, `{TAB}`, `{SPACE}` (login), tunggu
`finger_login_wait_sec`, lalu ketik nomor peserta. Setelah login, jendela yang sama dipakai untuk verifikasi.

### 5.6 Penguncian input (`BlockInput`)

Mencegah sentuhan pasien mengacaukan pengetikan otomatis. Risiko terbesar: input terkunci selamanya. Pengamannya:
(a) `finally` melepas kunci, (b) `threading.Timer` watchdog `timeout_sec + 5` detik melepas paksa,
(c) `/stop_*` juga melepas. `BlockInput` hanya efektif bila proses berjalan sebagai administrator, sehingga tugas
terjadwal dipasang dengan hak tertinggi.

### 5.7 Pemantau "verifikasi selesai" (`watch_verification`)

Dimulai tepat setelah state `ready`. Berjalan di thread, maksimal 600 detik, berhenti bila state berubah
(makro baru, atau `/stop_*` menjadikan `idle`). Tiga sumber sinyal, mana yang lebih dulu:

| Sinyal | Cara | Dipakai untuk |
|---|---|---|
| **Pola teks** | Tiap `verify_poll_sec`, kumpulkan baris jendela milik proses aplikasi. Baris yang **baru** sejak baseline dicocokkan dengan regex (tak peka huruf besar/kecil) | Frista dan sidik jari |
| **Aplikasi menutup sendiri** | `tasklist` tiap poll; proses hilang 2 poll berturut-turut setelah sebelumnya terlihat | Keduanya, bila `detect_app_closed` |
| **Tombol manual** | Pasien menekan "Lanjut ke pendaftaran" di halaman | Cadangan |

**Cara mengumpulkan baris:**
- Win32: `EnumWindows`, saring jendela terlihat milik proses (`QueryFullProcessImageNameW`), ambil judul
  (`GetWindowTextW`) dan teks setiap kontrol anak (`EnumChildWindows` + `SendMessageTimeoutW(WM_GETTEXT)`, batas
  200 ms). Ini cukup untuk **kotak pesan standar** (judul dan tulisannya terbaca).
- WPF (sidik jari): teks tidak terbaca lewat Win32, jadi dipakai **UI Automation** via PowerShell bawaan Windows
  (`System.Windows.Automation`): nama setiap elemen dan isi `ValuePattern`. Skrip dikirim dengan `-EncodedCommand`
  (mengirim lewat stdin pernah menghasilkan keluaran kosong). Satu pembacaan sekitar 0,4 detik.
- Baris diformat `judul | teks kata / dipisah / garis miring` sehingga pola frasa dipasangkan dengan `\W+`
  (mis. `berhasil\W+verifikasi\W+wajah`).

**Baseline.** Snapshot diambil saat `ready`. Baris yang sudah ada saat itu diabaikan, supaya teks tetap di layar
(label statis) tidak dianggap tanda selesai. Konsekuensinya, tanda selesai **harus muncul setelah** `ready`.

**Tanda selesai di lapangan (diamati, bukan dugaan):**

| Aplikasi | Tanda | Pola |
|---|---|---|
| Frista | Kotak pesan berjudul "Hasil Pengenalan Wajah", isi "Selamat Datang … Anda berhasil verifikasi wajah" | `berhasil\W+verifikasi\W+wajah` |
| Sidik jari | Tombol oranye "Sidik Jari Peserta Sudah Terdaftar" (muncul hanya setelah jari ditekan) | `sudah\W+terdaftar` |
| Sidik jari, gagal | Kotak pesan "Sidik jari tidak di kenal" | (tidak cocok pola, sengaja) |

**Mode belajar (`learn`).** Mencatat setiap baris yang muncul atau hilang ke `jec-biometrik.log` dengan awalan
`[belajar]`. Dipakai sekali untuk menemukan pola pada versi aplikasi BPJS yang baru. **Log dapat memuat nama
pasien**, jadi jangan dibagikan tanpa disamarkan.

### 5.8 Keamanan server lokal

- Bind `127.0.0.1` saja.
- **Origin guard**: permintaan dengan header `Origin` hanya diterima bila cocok `^https?://(localhost|127.0.0.1)(:port)?$`
  atau ada di `allowed_origins`; selain itu `403`. CORS saja tidak cukup karena permintaan `GET` tetap dieksekusi
  walau responsnya diblokir browser, jadi penjagaan dilakukan di `before_request`. Permintaan tanpa `Origin`
  (curl, skrip lokal) diterima.
- `no_peserta` divalidasi `\d{13}|\d{16}` sebelum dipakai.
- Kredensial hanya dibaca dari `config.json`; tidak dicatat di log dan tidak dikembalikan oleh API mana pun.

### 5.9 Uji akun (`/uji_login`, `uji-akun.bat`)

Menjalankan makro login **tanpa nomor peserta**, melaporkan berhasil bila jendela utama Frista muncul, lalu menutup
aplikasi. Hanya satu percobaan login. Ditolak bila `dry_run` menyala atau username/password kosong. Untuk sidik jari
(`?app=finger`) hasilnya tidak bisa diperiksa otomatis; jendela dibiarkan terbuka 10 detik.

### 5.10 Distribusi

`build.bat` membuat venv `.venv`, memasang `requirements.txt`, menjalankan PyInstaller, dan menyalin
`config.example.json`. `pasang-autostart.ps1` (minta UAC) menyalin exe ke `C:\JEC\biometrik` tanpa menimpa
`config.json`, lalu mendaftarkan tugas terjadwal **"JEC Biometrik"** dengan dua pemicu: **saat login** dan **setiap 5 menit** (penjaga: bila program
ditutup atau mati, pemeriksaan berikutnya menyalakannya lagi; `MultipleInstances=IgnoreNew` mencegah ganda). Hak tertinggi,
mulai ulang 3 kali bila gagal. Skrip ini aman dijalankan ulang untuk memperbarui (tidak menimpa `config.json`), mengambil
`git pull` lebih dulu bila folder adalah repositori git, dan memeriksa SHA256 exe di `rilis\`. Ia juga mendaftarkan tugas
**"JEC Web Anjungan"** (saat login; menjalankan `MULAI-ANJUNGAN.ps1 -TanpaBrowser -TanpaVerifikasi`) dan menunggu
`http://127.0.0.1:8000/biometrik` siap. Untuk berhenti sementara: `Disable-ScheduledTask -TaskName "JEC Biometrik"`.
`hapus-autostart` menghapus kedua tugas.

---

## 6. Halaman anjungan (`biometrik/resources/views/biometrik.blade.php`)

Satu berkas Blade berisi markup, CSS, dan JavaScript (tanpa framework dan tanpa langkah build). Konfigurasi
dari server diserahkan sebagai objek `CFG`.

### 6.1 Konfigurasi (`.env` Laravel)

| Kunci | Bawaan | Arti |
|---|---|---|
| `ANJUNGAN_VERIFY_MODE` | `manual` | `manual` = tombol dan deteksi dari JEC Biometrik, tanpa vClaim. `vclaim` = cek status ke vClaim |
| `ANJUNGAN_LANG` | `id` | Bahasa awal (`id`/`en`) |
| `ANJUNGAN_IDLE_SECONDS` | `60` | Layar kembali bila tak disentuh (0 = mati) |
| `ANJUNGAN_DONE_SECONDS` | `20` | Jeda layar "selesai" sebelum kembali |
| `ANJUNGAN_SEP_URL` | kosong | Alamat web pendaftaran; `{noka}` diganti nomor peserta |
| `ANJUNGAN_SEP_AUTO_SECONDS` | `2` | Detik dari "selesai terdeteksi" sampai pendaftaran terbuka (0 = hanya tombol) |
| `ANJUNGAN_SEP_MODE` | `embed` | `embed` = iframe layar penuh dengan tombol Selesai; `redirect` = pindah halaman |
| `ANJUNGAN_SEP_MAX_SECONDS` | `600` | Batas waktu mode `embed` |
| `ANJUNGAN_UMUM_URL` | `.../self-service/registration` | Alamat kartu Umum / Asuransi di menu depan |
| `ANJUNGAN_JANJI_URL` | `.../self-service/appointment` | Alamat kartu Janji temu di menu depan |
| `AUTOBIOMETRIK_URL` | `http://127.0.0.1:5000` | Alamat JEC Biometrik dari sisi browser |
| `VCLAIM_*` | kosong | Hanya untuk mode `vclaim` |

### 6.2 Fase layar

```mermaid
stateDiagram-v2
    [*] --> input
    input --> verify: pilih wajah/sidik jari (panggilan /run_* sukses)
    verify --> input: error (E05/E06) atau Tutup
    verify --> done: terdeteksi selesai (hitung mundur) atau tombol Lanjut
    done --> frame: web pendaftaran dibuka (embed)
    done --> input: Pasien berikutnya / waktu habis
    input --> frame: tombol Pasien umum
    frame --> input: Selesai / batas waktu (sesi dikosongkan)
```

Variabel `phase` ∈ `input | verify | done | frame` mengendalikan tombol aktif, langkah di panel kiri, dan
pengatur waktu mana yang berlaku.

### 6.3 Komponen logika

| Bagian | Cara kerja |
|---|---|
| **Keypad dan input** | 13 digit (BPJS) atau 16 digit (NIK), `inputmode="none"` (tanpa keyboard layar bawaan). Tombol verifikasi aktif hanya bila 13 atau 16 digit (`valid()`) |
| **Pemindai barcode/QR** | Pemindai USB berperilaku sebagai keyboard. Listener `keydown` (fase capture) mengumpulkan karakter; jarak ≤ 40 ms antar karakter dihitung "cepat". Enter dengan ≥ 3 karakter cepat dan panjang ≥ 8 dianggap hasil pindai; ambil `(?<!\d)\d{13}(?!\d)` pertama (QR boleh memuat teks lain). Karakter cepat di-`preventDefault` agar tak bocor ke tombol terfokus. Ketikan manusia tidak memenuhi syarat kecepatan. Kamera browser tidak dipakai karena butuh HTTPS |
| **Indikator tunggu** | Poll `/status` tiap 500 ms: `starting`, `logging_in`, `ready`, `error`. Bila `/status` tak tersedia (program lama) jatuh ke perkiraan waktu (`EST_SEC`: wajah 12 dtk, sidik jari 8 dtk) |
| **Poll `verified`** | Setelah makro dimulai, poll `/status` tiap 1 detik. `verified=true` memicu alur selesai |
| **Alur selesai otomatis** | Hentikan loading, tampilkan hitung mundur `sepAuto` detik, `GET /stop_*`, lalu buka web pendaftaran. Total waktu = `sepAuto` |
| **Tombol "Lanjut ke pendaftaran"** | Aktif setelah `ready`; satu tekan: stop aplikasi, buka pendaftaran |
| **Batas 3 menit** | Bila tak selesai: stop aplikasi, kembali ke input, **E06** |
| **Embed pendaftaran** | Overlay layar penuh dengan `<iframe>`, bilah atas berisi tombol **Selesai** dan sisa waktu. Menutup: `iframe.src = about:blank`, `resetAll()` |
| **Layar kembali otomatis** | Interval 1 detik. Batas = `idle` (fase input, bila ada isian/pesan) atau `done`. 10 detik terakhir tampil peringatan. Aktivitas (`pointerdown/keydown/touchstart`) mereset. Tidak berjalan saat `verify` dan `frame` |
| **Dua bahasa** | Kamus `I18N{id,en}`; elemen statis memakai `data-t`, pesan dinamis disimpan sebagai `{key, vars}` agar ikut berganti saat bahasa diganti. Bahasa kembali ke bawaan di `resetAll()` |
| **Pesan error** | Fungsi `fail(kode, detail)`: pesan ramah + `Kode: Exx`; rincian teknis ke `console.warn` |
| **Aksi saat gagal** (web 1.7.1) | Untuk kode `E01 E02 E03 E05 E06 E07 E08 E11 E99` panel `#failact` terbuka: *Coba lagi* (mengulang aksi terakhir bila nomor masih sah), *Panggil petugas* (`POST /biometrik/bantuan`, lalu pesan konfirmasi) dan *Kembali ke menu*. Hitung mundur `FAIL_BACK_SEC` = 30 detik lalu `resetAll()`; sentuhan mereset hitungan |
| **Hitung mundur login** (web 1.7.1) | Elemen `#hold` menampilkan angka turun dari `EST_SEC` (wajah 12, sidik jari 8) dengan pesan "Jangan sentuh layar, mouse, atau keyboard sampai muncul tulisan Siap". Tujuannya mencegah sentuhan pasien mengacaukan pengetikan otomatis. Bila perkiraan terlewat tetapi belum `ready`, hitungan kembali ke nilai awal |
| **Panduan bergambar** (web 1.7.1) | Elemen `#guide` (`data-kind="face"` atau `"finger"`) menampilkan animasi SVG wajah di dalam bingkai atau jari di atas alat. Saat `body.verifying` daftar metode disembunyikan agar muat di 1920 x 1080 |
| **Peringatan layar kembali** | 15 detik terakhir sebelum kembali otomatis muncul penghitung (`showIdle`); sentuhan membatalkannya |
| **Penjaga verifikasi menggantung** | Interval 5 detik: bila `phase=verify` lebih dari 4 menit (melebihi batas 3 menit), `resetAll()` |
| **Banner internet putus** (web 1.7.1) | `#netbar` menampilkan peringatan kuning di menu depan bila alamat web pendaftaran tak terjangkau. Dicek tiap 30 detik, dan saat peristiwa `online`/`offline`, lewat `reachable()` ke asal (origin) `ANJUNGAN_SEP_URL`/umum/janji. Layar `#framefail` (pendaftaran gagal dimuat dalam iframe) memberi *Coba lagi*, *Panggil petugas*, *Kembali ke menu* dengan kembali otomatis 30 detik (`ffStart`/`ffStop`) |
| **Layar menu depan potret** | Pada `@media (orientation: portrait), (max-width: 900px)` menu muat satu layar tanpa gulir (`100dvh`, ukuran `clamp`/`min`) |
| **Kartu BPJS** | Kartu `.card.c1` berwarna hijau (`--g1:#14803a`, `--g2:#4cc35f`) agar mudah dibedakan |

### 6.4 Kode error

| Kode | Arti | Penyebab umum |
|---|---|---|
| E01 | Alat verifikasi belum siap | JEC Biometrik tidak berjalan |
| E02 | Komputer belum diizinkan | Alamat web tidak ada di `allowed_origins` |
| E03 | Alat sedang dipakai | Makro lain berjalan (HTTP 409) |
| E04 | Nomor tidak valid | Bukan 13 atau 16 digit |
| E05 | Aplikasi gagal dibuka/login | Jendela tak muncul, akun salah, internet |
| E06 | Waktu verifikasi habis | 3 menit tanpa selesai |
| E07 | Layanan BPJS tak terjangkau | Hanya mode `vclaim` |
| E08 | Layanan belum disiapkan | Hanya mode `vclaim`, kredensial kosong |
| E10 | Kode kartu tak dikenali | Isi barcode tanpa 13 digit |
| E11 | NIK ditolak | 16 digit dikirim ke JEC Biometrik lama yang hanya menerima 13 digit (perbarui ke 1.5.11) |
| E99 | Gangguan lain | - |

### 6.5 Mode `vclaim` (opsional, tidak dipakai bawaan)

`VclaimService::biometrikValid($noka)` memanggil vClaim dengan tanda tangan HMAC-SHA256
(`X-cons-id`, `X-timestamp`, `X-signature`, `user_key`), mendekripsi respons (AES-256-CBC, kunci `consId+secret+timestamp`,
lalu dekompresi LZString), dan menganggap `kode == "1"` sebagai sudah tervalidasi. **Path dan format jawaban ini
belum diverifikasi dengan dokumentasi resmi BPJS.** `VCLAIM_FAKE=true` menyediakan mode uji (valid pada pemeriksaan
ketiga). Mode ini ada karena rancangan awal; pada praktiknya penyelesaian dideteksi dari aplikasi BPJS (5.7).

---

## 7. Skrip pendukung

| Berkas | Fungsi |
|---|---|
| `MULAI-ANJUNGAN.ps1/.bat` | Satu klik: nyalakan JEC Biometrik (tugas terjadwal atau exe), nyalakan `php artisan serve`, tunggu halaman siap, buka browser. Opsi `-Kiosk`, `-Lan`, `-Berhenti`, `-Port` |
| `MULAI-ANJUNGAN-LAYAR-PENUH.bat` | Sama dengan `-Kiosk` (Edge `--kiosk`) |
| `BERHENTI-ANJUNGAN.bat` | Matikan server web (hanya proses `php*` di port tsb) |
| `biometrik/siapkan-jaringan.ps1/.bat` | Buka firewall port 8000 (subnet lokal) dan pasang Apache sebagai layanan (alternatif server tetap) |
| `jec-biometrik/pasang-autostart`, `hapus-autostart` | Pasang/hapus tugas terjadwal |
| `jec-biometrik/uji-akun` | Uji login satu kali |
| `PASANG.bat/.ps1` | Wizard pemasangan dari paket ZIP: salin ke `C:\JEC-Kiosk`, cek PHP 8.2+ (ekstensi pdo_sqlite, mbstring, openssl, fileinfo, curl) dan arahkan memasang XAMPP bila belum ada, siapkan `.env`/kunci/migrasi, pasang program verifikasi lewat `pasang-autostart.ps1 -Senyap`, deteksi Frista dan `After.exe`, tanyakan username dan password BPJS (ditulis ke `config.json`), buat tugas dan pintasan desktop. Opsi `-Coba` dan `-TanpaPertanyaan` untuk uji |
| `buat-paket.ps1` | Membangun `paket\JEC-Kiosk-Paket-<versi>.zip` (sekitar 19 MB, vendor ikut, PHP tidak, kecuali `-DenganPhp`), `JEC-Kiosk-Paket.zip` bernama tetap dan `SHA256-paket.txt`. Tidak memuat `.env`, `config.json`, log, atau sqlite |

**Rilis.** Repositori sumber (privat) menyimpan exe di `jec-biometrik/rilis/` dan GitHub Release bernama versi exe. Repositori
publik terpisah (`jec-kiosk-pasang`) hanya berisi README dan paket ZIP di Release; paket diunggah **setelah** diuji
normal di anjungan. `MULAI-ANJUNGAN.ps1` mencari PHP di `php\php.exe`, `php-path.txt`, PATH, lalu `C:\xampp\php\php.exe`.
Memperbarui anjungan: jalankan `pasang-autostart.bat` (instalasi dari git) atau `PASANG.bat` dari ZIP terbaru; cek `/health`.

---

## 8. Keamanan dan privasi

| Aspek | Penanganan |
|---|---|
| Kredensial BPJS | Hanya di `config.json` komputer anjungan. Tidak di repositori (`.gitignore`), tidak di log, tidak di API. Disarankan penyimpanan terenkripsi (DPAPI) sebagai peningkatan |
| Rahasia `.env` | Tidak di repositori. `.env.example` tanpa nilai |
| Panggilan lintas situs | Origin guard (5.8); server hanya `127.0.0.1` |
| Data pasien | Nomor kartu hanya di memori halaman; dibersihkan saat reset, idle, dan menutup iframe. **Log mode belajar bisa memuat nama pasien** |
| Kiosk | Pasien dapat menekan tombol petugas (Tutup Frista/Fingerprint) karena tidak ada PIN (keputusan pemilik). Disarankan Edge `--kiosk` dan penguncian Windows |
| Konten tertanam | Web pendaftaran ditampilkan di iframe. Bila situs itu melarang bingkai (`X-Frame-Options`/CSP), pakai `ANJUNGAN_SEP_MODE=redirect` |
| Jaringan | Halaman HTTP biasa memanggil `http://127.0.0.1:5000`. Bila halaman dipindah ke HTTPS, browser dapat memblokir (konten campuran dan akses jaringan privat) |

---

## 9. Pengujian

Pengujian dilakukan tanpa menyentuh akun BPJS nyata sedapat mungkin:

| Lapisan | Cara |
|---|---|
| Makro | `dry_run=true`: buka aplikasi dan temukan jendela tanpa mengetik |
| Pengetikan | Jendela Tk di **proses terpisah** (AutoIt tidak bekerja pada jendela di proses yang sama) |
| Pemantau | Aplikasi tiruan dengan kotak pesan; proses tiruan yang menutup sendiri; jendela WPF tiruan (PowerShell) untuk UIA |
| Halaman | Browser otomatis dengan `fetch` ditiru (stub) untuk `/run_*`, `/status`, `/stop_*`; waktu dipercepat lewat variabel `.env` |
| Lapangan | `uji-akun.bat`, lalu satu verifikasi dengan kartu sendiri sebelum pasien, dengan `learn=true` |

Daftar periksa uji lapangan: login Frista, nomor terisi di Frista dan di aplikasi sidik jari, pola selesai cocok,
aplikasi tertutup otomatis, pendaftaran terbuka dalam 2 detik, layar kembali saat Selesai atau idle, jalur pasien
umum, bahasa Inggris, pemindai barcode, dan pesan E01 bila JEC Biometrik dimatikan.

---

## 10. Keterbatasan dan risiko

1. **Bergantung pada tampilan aplikasi BPJS.** Judul jendela, nama kontrol (`TkChild2/3/4`, `Button1`), dan teks hasil
   dapat berubah saat BPJS memperbarui Frista atau aplikasi sidik jari. Semuanya dapat diatur di `config.json`; mode
   belajar membantu menemukan nilai baru.
2. **Tidak ada bukti dari BPJS** bahwa verifikasi sah, selain tampilan aplikasi. Bila bukti diperlukan, gunakan API
   BPJS (lihat 11).
3. **Aplikasi macet atau ditutup paksa** tak bisa dibedakan dari "menutup sendiri" (`detect_app_closed`).
4. **Teks yang digambar sendiri** oleh aplikasi (bukan kontrol standar/UIA) tidak terbaca; cadangannya tombol manual.
5. **`BlockInput` butuh administrator**; tanpa itu input tidak terkunci.
6. **Satu anjungan = satu makro pada satu waktu**; tidak ada antrean.
7. **Percobaan login berulang yang salah** dapat mengunci akun BPJS; makro hanya mencoba sekali per verifikasi.
8. Mode `vclaim` belum diverifikasi dengan dokumentasi resmi.

---

## 11. Pengembangan lanjutan (usulan)

- Ganti deteksi jendela dengan **API resmi** (`frista-api`, `finger-rest`) bila kontrak dan otorisasinya tersedia;
  cukup tambahkan sumber sinyal `verified` baru di JEC Biometrik, halaman tidak perlu berubah.
- Pencatatan kejadian di server (jam, metode, hasil, tanpa nama), dan halaman ringkasan petugas.
- Penyimpanan kredensial terenkripsi (DPAPI) dan rotasi password.
- Pembaruan otomatis JEC Biometrik dari Release GitHub.
- Penguncian kiosk Windows (shell terbatas) dan PIN untuk tombol petugas.
- Pemberitahuan (WhatsApp/Telegram) bila anjungan mati.
- Petunjuk di layar saat wajah/sidik jari tidak dikenali (jendela "tidak dikenal" sudah dapat dideteksi).

---

## 12. Membangun ulang dari nol (ringkas)

1. **Program Windows**: Flask pada `127.0.0.1:5000` dengan endpoint 4.1. Pakai `pyautoit` untuk `win_exists`,
   `control_send/focus/click`. Tulis makro Frista sesuai 5.4 (perhatikan `{TAB}` sebelum `{SPACE}`) dan makro sidik
   jari sesuai 5.5. Tambahkan kunci makro, `BlockInput` dengan watchdog, dan origin guard.
2. **Pemantau**: `EnumWindows` + `WM_GETTEXT` untuk kotak pesan, PowerShell UIA untuk WPF, `tasklist` untuk proses.
   Baseline, pola regex, dan mode belajar (5.7). Ekspos `verified` di `/status`.
3. **Halaman**: satu halaman statis atau Blade. Implementasikan fase 6.2, keypad, pemindai (6.3), poll `/status`,
   alur selesai, embed/redirect, idle reset, dan i18n. Semua nilai yang bisa berubah masuk `CFG`.
4. **Pengemasan**: PyInstaller `--onefile --collect-all autoit`; tugas terjadwal dengan hak tertinggi; launcher
   satu klik.
5. **Uji** sesuai bagian 9, lalu satu verifikasi lapangan dengan `learn=true` untuk mengisi pola.

**Daftar jebakan** yang sudah memakan waktu: fokus Tk vs fokus Windows; spasi masuk ke password; karakter khusus
pada `control_send` mode non-raw; judul jendela berubah per versi; `win_get_text` AutoIt tidak membaca kotak pesan
(pakai `WM_GETTEXT`); UIA tak melihat jendela UWP lewat PID (host bingkai berbeda), tetapi WPF biasa terbaca;
skrip PowerShell lewat stdin menghasilkan keluaran kosong (pakai `-EncodedCommand`); `taskkill` menurut nama
dapat mematikan instans pengguna lain, jadi alat uji harus memakai nama proses unik atau PID.

---

## 13. Peta berkas

```
D:\PROJ BPJS
├─ README.md                      gambaran umum
├─ MULAI-ANJUNGAN.ps1 / .bat      peluncur satu klik
├─ docs\
│  ├─ PANDUAN.md                  pemasangan dan pemakaian
│  ├─ DOKUMEN-TEKNIS.md           dokumen ini
│  └─ screenshots\
├─ biometrik\                     web (Laravel)
│  ├─ routes\web.php              /biometrik, /biometrik/status/{noka}
│  ├─ config\services.php         blok anjungan, vclaim, autobiometrik
│  ├─ app\Services\VclaimService.php
│  ├─ resources\views\biometrik.blade.php   seluruh antarmuka dan logika klien
│  ├─ public\images\jec-logo.png
│  └─ .env.example
└─ jec-biometrik\                 program Windows (Python)
   ├─ app.py                      seluruh logika
   ├─ config.example.json
   ├─ build.bat, requirements.txt
   ├─ pasang-autostart / hapus-autostart / uji-akun
   └─ rilis\                      exe siap pakai + SHA256
```

## Sistem desain tampilan (web 1.7.0)

Seluruh tampilan memakai satu stylesheet di `biometrik/resources/views/biometrik.blade.php`, disusun berurutan:
token (warna, radius, bayangan, gradasi), dasar, komponen bersama, tampilan (menu depan, BPJS, NIK), dialog dan layar hasil, responsif.

- **Token** ada di `:root` (`--navy`, `--blue`, `--cyan`, `--grad-primary`, `--r-lg`, `--sh-soft`, `--glass`, dst.). Ubah warna atau radius di sana, jangan di komponen.
- **Komponen bersama:** panel kaca (`.panel`), tombol utama/sekunder/sukses (`#sep`, `#nikgo`, `#again`, `.back`, ...), kolom nomor (`#noka`, `#nik`), keypad (`.key`, `.nkey`), kartu pilihan (`.method`), pilihan bahasa (`.lang`), langkah (`.steps`), kartu menu (`.card`).
- **Aset:** `public/images/gedung-jec.jpg` (menu depan) dan `gedung-sisi.jpg` (panel kiri), dipotong dari gambar referensi desain.
- Logika, endpoint, dan ID elemen yang dipakai JavaScript tidak berubah; halaman pendaftaran di dalam bingkai berasal dari situs lain dan tidak bisa ditata dari sini, hanya bilah atasnya.
- Prioritas 1920 x 1080; potret dan layar sempit tetap didukung. Gambar dokumentasi dibuat ulang dengan `python docs/ambil-screenshot.py`.

