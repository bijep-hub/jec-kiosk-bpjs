# Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics

Anjungan pendaftaran mandiri dengan verifikasi biometrik BPJS Kesehatan
(verifikasi wajah lewat Frista, dan sidik jari lewat Aplikasi Sidik Jari BPJS).

Terdiri dari dua bagian yang bekerja bersama:

| Folder | Isi | Berjalan di |
|---|---|---|
| [`biometrik/`](biometrik) | Halaman web Laravel: keypad nomor BPJS, tombol verifikasi, indikator tunggu, dan penutupan otomatis setelah verifikasi valid (cek vClaim) | Server (XAMPP/Apache) |
| [`jec-biometrik/`](jec-biometrik) | Program Windows kecil (Python) yang membuka Frista atau aplikasi sidik jari, login otomatis, dan mengisi nomor peserta | Setiap komputer anjungan |

![Menu depan anjungan](docs/screenshots/0-menu-depan.jpg)

![Memasukkan nomor BPJS atau NIK](docs/screenshots/1-nomor.jpg)

Tampilan lainnya (menunggu aplikasi siap, berhasil, pendaftaran, dan Pasien Baru) ada di [`docs/PANDUAN.md`](docs/PANDUAN.md).
Gambar dibuat ulang dengan `python docs/ambil-screenshot.py` setiap ada perubahan tampilan yang besar.
Halaman demonya adalah [`biometrik/resources/views/biometrik.blade.php`](biometrik/resources/views/biometrik.blade.php).

## Cara kerja

```
Browser di komputer anjungan
   |-- membuka halaman  ------------->  Server Laravel (port 8000)
   |-- memanggil 127.0.0.1:5000 ----->  jec-biometrik.exe  ->  Frista / Aplikasi Sidik Jari
   '-- menanyakan status ------------>  Server Laravel  ->  vClaim BPJS
```

Tombol di halaman memanggil `127.0.0.1:5000` milik komputer yang membuka halaman. Karena itu
**setiap komputer anjungan** butuh Frista, aplikasi sidik jari, dan `jec-biometrik.exe` sendiri.

## Memulai

Setelah terpasang, cukup klik dua kali `MULAI-ANJUNGAN.bat` untuk menyalakan semuanya dan membuka browser.

Untuk developer: **[`docs/DOKUMEN-TEKNIS.md`](docs/DOKUMEN-TEKNIS.md)** menjelaskan arsitektur, alur proses, API, dan cara membangun ulang.

Panduan langkah demi langkah dari awal: **[`docs/PANDUAN.md`](docs/PANDUAN.md)**. Ringkasnya:

1. **Web:** lihat [`biometrik/`](biometrik). Salin `.env.example` menjadi `.env`, isi kredensial vClaim,
   lalu `composer install` dan `php artisan key:generate`. Untuk server tetap, pakai Apache/XAMPP
   (`siapkan-jaringan.bat`).
2. **Program Windows:** lihat [`jec-biometrik/README.md`](jec-biometrik/README.md). Jalankan `build.bat`,
   salin `config.example.json` menjadi `config.json`, isi akun, lalu `pasang-autostart.bat`.

## Keamanan

- `config.json` (akun login aplikasi BPJS) dan `.env` (kunci vClaim) **tidak boleh** diunggah.
  Keduanya sudah masuk `.gitignore`.
- Halaman web belum memakai login. Jalankan hanya di jaringan internal.
- Atur `VCLAIM_FAKE=false` sebelum dipakai sungguhan (nilai `true` hanya untuk uji tanpa BPJS).
