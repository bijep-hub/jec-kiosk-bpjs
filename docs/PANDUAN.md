# Panduan pemasangan dan penggunaan

Panduan ini menjelaskan cara memasang anjungan dari awal, dan cara memakainya.
Gambaran umum ada di [README](../README.md).

Ada dua bagian yang dipasang di tempat berbeda:

- **Bagian A: server web** (satu komputer/server). Halaman anjungan yang dibuka pasien.
- **Bagian B: komputer anjungan** (satu per anjungan atau loket). Frista, aplikasi sidik jari,
  dan program `jec-biometrik.exe`.

---

## Yang dibutuhkan

**Server web (Bagian A)**
- Windows dengan [XAMPP](https://www.apachefriends.org) (Apache dan PHP 8.2 atau lebih baru)
- [Composer](https://getcomposer.org)
- [Git](https://git-scm.com) (untuk mengambil kode)

**Setiap komputer anjungan (Bagian B)**
- Windows 10/11
- Aplikasi **Frista** (verifikasi wajah) dan kamera yang berfungsi
- **Aplikasi Sidik Jari BPJS Kesehatan** dan alat pemindai sidik jari (bila memakai sidik jari)
- Akun login BPJS untuk kedua aplikasi itu
- [Python 3.11](https://www.python.org) (hanya untuk membangun `jec-biometrik.exe`, cukup di satu komputer)

Pastikan Frista dan aplikasi sidik jari **bisa login secara manual** sebelum memasang apa pun.

---

## Bagian A: server web

### A1. Ambil kode

```powershell
git clone https://github.com/bijep-hub/jec-kiosk-bpjs.git "D:\PROJ BPJS"
cd "D:\PROJ BPJS\biometrik"
```

### A2. Pasang dan siapkan Laravel

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite
php artisan migrate --force
```

`migrate` wajib dijalankan: mode uji vClaim memakai tabel cache di database.

### A3. Isi `.env`

| Kunci | Isi |
|---|---|
| `APP_URL` | Alamat server, mis. `http://192.168.12.180:8000` |
| `APP_ENV`, `APP_DEBUG` | `production` dan `false` untuk pemakaian sungguhan |
| `VCLAIM_BASE_URL` | Alamat API vClaim (dev atau produksi) |
| `VCLAIM_CONS_ID`, `VCLAIM_SECRET`, `VCLAIM_USER_KEY` | Kredensial vClaim dari BPJS |
| `VCLAIM_FAKE` | `true` = mode uji tanpa BPJS (dianggap valid setelah 3 kali cek). **Ubah ke `false` untuk sungguhan** |
| `VCLAIM_FINGERPRINT_PATH` | Path pengecekan validasi biometrik. Cocokkan dengan dokumentasi vClaim Anda |
| `AUTOBIOMETRIK_URL` | Biasanya tidak perlu diubah (`http://127.0.0.1:5000`) |

`.env` berisi rahasia dan tidak ikut di repositori. Jangan dibagikan.

### A4. Uji cepat

```powershell
php artisan serve --port=8000
```

Buka `http://127.0.0.1:8000/biometrik`. Halaman anjungan harus tampil.

### A5. Server tetap dengan XAMPP

1. Tambahkan situs ke `C:\xampp\apache\conf\extra\httpd-vhosts.conf` (sesuaikan path `biometrik`):

   ```apache
   Listen 8000
   <VirtualHost *:8000>
       ServerName anjungan
       DocumentRoot "D:/PROJ BPJS/biometrik/public"
       <Directory "D:/PROJ BPJS/biometrik/public">
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

2. Cek sintaks: `C:\xampp\apache\bin\httpd.exe -t` (harus `Syntax OK`).
3. Klik dua kali `biometrik\siapkan-jaringan.bat`, lalu pilih Yes di UAC. Skrip ini membuka port 8000 di
   firewall (hanya jaringan lokal) dan memasang Apache sebagai layanan yang menyala otomatis.
4. Dari komputer lain, buka `http://ALAMAT-IP-SERVER:8000/biometrik`.

> Beri server IP tetap (minta ke bagian IT), karena alamat IP yang berubah akan memutus komputer anjungan.

---

## Bagian B: komputer anjungan

Ulangi untuk setiap komputer anjungan.

### B1. Ambil atau bangun programnya

**Cara cepat:** program siap pakai ada di `jec-biometrik\rilis\jec-biometrik.exe` (bersama `config.example.json`). Lewati ke B2 bila memakai ini, tetapi `pasang-autostart.bat` mengambil dari `dist\`, jadi salin dulu exe-nya ke `jec-biometrik\dist\`.

**Atau bangun sendiri:**

Cukup di satu komputer, lalu salin hasilnya ke komputer lain.

```powershell
cd "D:\PROJ BPJS\jec-biometrik"
.\build.bat
```

Hasilnya: `dist\jec-biometrik.exe` dan `dist\config.json` (kosong).

### B2. Pasang otomatis

Klik dua kali `jec-biometrik\pasang-autostart.bat`, lalu pilih Yes di UAC. Skrip ini:
- menyalin program ke `C:\JEC\biometrik`,
- mendaftarkan tugas "JEC Biometrik" agar jalan otomatis saat login Windows (dengan hak administrator).

### B3. Isi `C:\JEC\biometrik\config.json`

```json
{
    "frista_path": "C:\\autobiometric\\frista\\frista.exe",
    "finger_path": "C:\\Program Files (x86)\\BPJS Kesehatan\\Aplikasi Sidik Jari BPJS Kesehatan\\After.exe",
    "username": "ISI_USERNAME",
    "password": "ISI_PASSWORD",
    "allowed_origins": ["http://ALAMAT-IP-SERVER:8000"]
}
```

- Sesuaikan `frista_path` dan `finger_path` dengan lokasi di komputer itu.
- `allowed_origins` **wajib** berisi alamat server web (tanpa garis miring di akhir). Tanpa itu, program
  menolak panggilan dari halaman (kode 403).
- Kunci lain (jeda, judul jendela, dan sebagainya) dijelaskan di [`jec-biometrik/README.md`](../jec-biometrik/README.md).

Setelah mengisi, jalankan ulang program: login ulang ke Windows, atau jalankan

```powershell
Start-ScheduledTask -TaskName "JEC Biometrik"
```

### B4. Uji tanpa mengetik kredensial

Di `config.json`, ubah `"dry_run": true`, jalankan ulang program, lalu buka
`http://127.0.0.1:5000/run_exe?no_peserta=0001234567890`. Frista harus terbuka tanpa ada yang diketik,
dan `http://127.0.0.1:5000/status` menampilkan `"state":"ready"`. Setelah itu kembalikan ke `false`.

### B5. Coba verifikasi sungguhan

Buka halaman anjungan di komputer itu, isi satu nomor BPJS, lalu pilih cara verifikasi.

---

## Cara memakai (pasien dan petugas)

![Langkah 1: masukkan nomor](screenshots/1-nomor.jpg)

1. **Masukkan nomor kartu BPJS** (13 digit) dengan keypad di layar. Tombol verifikasi baru aktif setelah
   nomor lengkap.
2. **Pilih cara verifikasi:** *Verifikasi wajah* (Frista) atau *Verifikasi sidik jari*.

![Langkah 2: menunggu aplikasi siap](screenshots/2-menunggu.jpg)

3. **Tunggu sebentar.** Aplikasi dibuka dan login otomatis (sekitar 10 detik). Jangan sentuh layar,
   keyboard, atau mouse selama itu, karena input dikunci sementara.
4. **Lakukan verifikasi** sesuai petunjuk di aplikasi (hadapkan wajah ke kamera, atau letakkan jari).

![Langkah 3: verifikasi berhasil](screenshots/3-berhasil.jpg)

5. Setelah verifikasi sah menurut vClaim, aplikasi **ditutup otomatis** dan layar menampilkan
   "Verifikasi berhasil". Tekan **Pasien berikutnya** untuk mengosongkan layar.

**Petugas:** tombol *Tutup Frista* dan *Tutup Fingerprint* di bagian bawah menutup aplikasi secara manual
bila perlu. Bila verifikasi tidak selesai dalam 3 menit, penantian berhenti dan aplikasi tidak ditutup sendiri.

---

## Pemecahan masalah

| Gejala | Penyebab dan cara mengatasi |
|---|---|
| "Tidak dapat menghubungi program verifikasi" | `jec-biometrik.exe` belum berjalan. Cek jendela hitamnya, atau jalankan `Start-ScheduledTask -TaskName "JEC Biometrik"` |
| Program menolak panggilan (kode 403) | Alamat server belum ada di `allowed_origins` pada `config.json` komputer itu. Tulis persis, termasuk `http://` dan port |
| Port 5000 sudah dipakai | Masih ada `autobiometrik.exe` (program lama) yang berjalan. Tutup lebih dulu |
| Frista terbuka tapi login ditolak | Periksa `username`/`password`. Lihat `C:\JEC\biometrik\jec-biometrik.log`. Beberapa kali gagal bisa mengunci akun |
| "Jendela utama Frista tidak muncul" | Login gagal atau internet bermasalah. Cek akun dan koneksi ke server BPJS |
| Nomor peserta tidak terisi di Frista | Periksa `frista_noka_control` di `config.json` (bawaan `TkChild2`) |
| Keyboard dan mouse terkunci terus | Tekan Ctrl+Alt+Del, lalu tutup program lewat Task Manager. Program melepas kunci otomatis setelah batas waktu |
| Aplikasi tidak menutup otomatis | Cek `VCLAIM_*` di `.env` server, dan path `VCLAIM_FINGERPRINT_PATH`. Pastikan `VCLAIM_FAKE=false` hanya bila kredensial sudah benar |
| Browser meminta izin akses jaringan lokal | Pilih **Izinkan**. Halaman memang perlu memanggil program di komputer itu sendiri |
| Halaman tidak terbuka dari komputer lain | Cek firewall (port 8000), apakah Apache berjalan, dan apakah alamat IP server berubah |

---

## Memperbarui

- **Web:** `git pull`, lalu `composer install` dan `php artisan migrate --force` di `biometrik`.
- **Program Windows:** `git pull`, jalankan `build.bat`, lalu `pasang-autostart.bat` lagi.
  `config.json` yang sudah ada tidak ditimpa.

## Menghapus

- Program otomatis: `jec-biometrik\hapus-autostart.bat` (file di `C:\JEC\biometrik` tidak ikut terhapus).
- Layanan Apache: lewat XAMPP Control Panel atau `services.msc` (layanan "Apache2.4").

## Status pengujian

Sudah diuji: server dan semua endpoint, alur halaman sampai penutupan otomatis (mode uji), membuka dan
menemukan jendela Frista serta aplikasi sidik jari, dan pengetikan pada jendela uji.

Belum teruji dengan akun BPJS asli: tombol Login Frista, pengisian nomor peserta di Frista dan di aplikasi
sidik jari (diturunkan dari program lama), dan pengecekan vClaim sungguhan (path dan arti `kode = "1"`).
Uji bagian-bagian ini dulu sebelum dipakai untuk pasien.
