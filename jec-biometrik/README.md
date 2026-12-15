# JEC Biometrik

Jembatan antara halaman web pendaftaran dan aplikasi verifikasi biometrik BPJS
(**Frista** untuk wajah, **Aplikasi Sidik Jari** untuk sidik jari) di komputer loket/anjungan.

Web memanggil server lokal `http://127.0.0.1:5000`. Program membuka aplikasi BPJS,
login otomatis, dan mengisi nomor peserta.

## Memakai

1. Jalankan `build.bat` (butuh Python 3.11). Hasilnya: `dist\jec-biometrik.exe` dan `dist\config.json`.
2. Salin keduanya ke folder tetap di komputer loket, misalnya `C:\JEC\biometrik\`.
3. Buka `config.json`, isi `username` dan `password` akun BPJS, cek `frista_path` dan `finger_path`.
4. Jalankan `jec-biometrik.exe` (klik kanan, **Run as administrator**, supaya Windows mengizinkan
   program mengetik ke aplikasi BPJS dan mengunci input).
5. Uji tanpa mengetik apa pun: ubah `"dry_run": true`, jalankan, lalu buka
   `http://127.0.0.1:5000/run_exe?no_peserta=0001234567890`. Frista terbuka dan status menjadi `ready`.
   Setelah itu kembalikan `dry_run` ke `false`.

## Endpoint

| Alamat | Fungsi |
|---|---|
| `/run_exe?no_peserta=NOKA` | Buka Frista, login, isi nomor |
| `/run_finger_exe?no_peserta=NOKA` | Buka aplikasi sidik jari, login, isi nomor |
| `/stop_exe` | Tutup Frista |
| `/stop_finger_exe` | Tutup aplikasi sidik jari |
| `/status` | Keadaan makro: `idle`, `starting`, `logging_in`, `ready`, `error` |
| `/health` | Cek program hidup |

`NOKA` harus 13 digit angka. Endpoint lama tetap sama, jadi halaman Laravel tidak perlu diubah.

## config.json

| Kunci | Arti |
|---|---|
| `frista_path`, `finger_path` | Lokasi `frista.exe` dan `After.exe` |
| `username`, `password` | Akun login aplikasi BPJS |
| `host`, `port` | Alamat server lokal (default `127.0.0.1:5000`) |
| `allowed_origins` | Alamat web yang boleh memanggil (mis. `https://anjungan.jec.local`). `localhost` dan `127.0.0.1` selalu diizinkan |
| `frista_login_title`, `frista_main_title`, `finger_title` | Judul jendela. Dicocokkan sebagai awalan, jadi nomor versi Frista boleh berubah |
| `frista_noka_control` | Kolom nomor peserta di jendela utama Frista (default `TkChild2`) |
| `timeout_sec` | Batas tunggu tiap tahap (default 30) |
| `key_delay_sec` | Jeda antar ketikan (default 0,15) |
| `finger_login_wait_sec`, `finger_send_noka` | Jeda setelah login sidik jari dan apakah nomor diketik |
| `block_input` | Kunci keyboard/mouse selama makro berjalan |
| `dry_run` | Mode uji: buka aplikasi dan cari jendelanya, tidak mengetik |

`config.json` berisi password. Batasi akses ke foldernya dan jangan dibagikan.

## Perbedaan dari versi sebelumnya

- Ditulis ulang dari nol; kode dan nama sepenuhnya milik sendiri.
- `config.json` dibaca dari folder program, bukan folder tempat program dijalankan.
- Teks diketik apa adanya: password yang memuat `! + ^ { }` tidak lagi dibaca sebagai perintah.
- Keyboard/mouse selalu dilepas kembali, juga bila terjadi kesalahan atau lewat batas waktu.
- Hanya satu verifikasi pada satu waktu; permintaan kedua dijawab `409` dan tidak membuka ulang aplikasi.
- Menolak panggilan dari situs lain (kode `403`) dan hanya menerima nomor 13 digit.
- Judul jendela tidak terkunci pada versi Frista tertentu.
- Ada `/status` dan `/health`, serta log di `jec-biometrik.log` di folder program.

## Belum teruji

Pengetikan login dengan akun asli belum diuji, karena butuh kredensial BPJS. Yang sudah diuji:
server dan semua endpoint, penolakan situs lain, membuka dan menemukan jendela Frista serta
aplikasi sidik jari (mode `dry_run`), dan pengetikan serta karakter khusus pada jendela Tk uji.

Dua bagian yang diturunkan dari program lama dan perlu dipastikan saat uji pertama:
- **Frista:** nomor peserta diketik ke `TkChild2` di jendela utama.
- **Sidik jari:** setelah login, program menunggu 3 detik lalu mengetik nomor peserta. Bila aplikasi
  sidik jari tidak membutuhkannya, ubah `finger_send_noka` menjadi `false`.

## Uji akun

`GET /uji_login` (atau klik dua kali `uji-akun.bat`) membuka Frista, login satu kali dengan akun di
`config.json`, lalu melaporkan berhasil atau gagal dan menutup Frista. `?app=finger` melakukan hal yang
sama untuk aplikasi sidik jari (hasilnya diperiksa manual). Ditolak bila `dry_run` menyala atau
username/password kosong. Kredensial tidak pernah ikut di respons maupun log.
