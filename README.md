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

![Pasien Baru: NIK](docs/screenshots/5-pasien-baru-nik.jpg)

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

## Pasang sendiri di komputer lain (untuk pemula)

Panduan ini untuk **satu komputer** yang menjalankan semuanya: halaman anjungan, program verifikasi, Frista, dan
aplikasi sidik jari. Ikuti urutannya dari atas. Setiap langkah ada cara memeriksa bahwa langkah itu berhasil.
Kalau sudah paham, bagian server dan anjungan bisa dipisah ke beberapa komputer, lihat [`docs/PANDUAN.md`](docs/PANDUAN.md).

**Waktu yang dibutuhkan:** sekitar 30 menit, dan komputer harus tersambung internet.

### Langkah 0. Siapkan dulu

| Yang dibutuhkan | Keterangan |
|---|---|
| Komputer Windows 10 atau 11 | Hak **Administrator** (akan muncul jendela "Yes/No", pilih **Yes**) |
| Aplikasi **Frista** dan **Aplikasi Sidik Jari BPJS Kesehatan** | Sudah terpasang, kamera dan alat sidik jari berfungsi, dan **bisa login sendiri secara manual** |
| Username dan password BPJS | Yang dipakai untuk login di kedua aplikasi itu |
| Akun GitHub yang sudah diberi akses ke repositori ini | Repositori ini **privat**. Minta pemiliknya menambahkan akun Anda (Settings, Collaborators) |

> Coba dulu login manual ke Frista dan aplikasi sidik jari. Kalau itu belum bisa, anjungan juga tidak akan bisa.

### Langkah 1. Pasang tiga program pendukung

1. **XAMPP** (hanya untuk mengambil PHP): unduh dari [apachefriends.org](https://www.apachefriends.org), pilih versi **PHP 8.2** atau lebih baru. Pasang dengan pilihan bawaan, lokasi `C:\xampp`. Anda **tidak perlu** menyalakan Apache.
2. **Composer**: unduh dari [getcomposer.org](https://getcomposer.org/download/) (*Composer-Setup.exe*). Saat diminta lokasi PHP, pilih `C:\xampp\php\php.exe`.
3. **Git** (disarankan, supaya pembaruan mudah): unduh dari [git-scm.com](https://git-scm.com/download/win), pasang dengan pilihan bawaan.

**Cara memeriksa:** tutup semua jendela, tekan tombol **Windows**, ketik `PowerShell`, tekan Enter. Di jendela biru yang terbuka ketik:

```powershell
php -v
composer -V
```

Keduanya harus menampilkan nomor versi (PHP 8.2 atau lebih baru). Kalau muncul tulisan *"php is not recognized"*, jalankan baris ini di jendela yang sama, lalu ulangi:

```powershell
$env:Path += ";C:\xampp\php"
```

### Langkah 2. Unduh program anjungan

**Cara termudah (tanpa Git):**

1. Buka halaman repositori ini di GitHub dan masuk (login).
2. Klik tombol hijau **Code**, lalu **Download ZIP**.
3. Klik kanan file ZIP, pilih **Extract All**, dan ekstrak ke `C:\JEC-Kiosk`.
4. Pastikan di dalam `C:\JEC-Kiosk` langsung terlihat folder **`biometrik`**, **`jec-biometrik`**, dan **`docs`**. Kalau masih ada satu folder di dalamnya (mis. `jec-kiosk-bpjs-main`), pindahkan isinya satu tingkat ke atas.

**Atau dengan Git** (nanti pembaruan cukup satu perintah). Di PowerShell:

```powershell
git clone https://github.com/bijep-hub/jec-kiosk-bpjs.git C:\JEC-Kiosk
```

Git akan meminta login GitHub. Pilih masuk lewat browser.

### Langkah 3. Siapkan halaman web anjungan

Buka PowerShell, lalu jalankan satu per satu (tekan Enter setelah tiap baris, tunggu sampai selesai):

```powershell
cd C:\JEC-Kiosk\biometrik
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite
php artisan migrate --force
```

`composer install` memakan beberapa menit dan butuh internet. Isi `.env` bawaan sudah benar untuk satu komputer, jadi
**tidak ada yang wajib diubah**. (Pilihan lain, seperti PIN petugas, dijelaskan di [`docs/PANDUAN.md`](docs/PANDUAN.md).)

**Cara memeriksa:** jalankan

```powershell
php artisan serve --port=8000
```

lalu buka browser ke `http://127.0.0.1:8000/biometrik`. Menu depan dengan empat tombol harus tampil. Kembali ke jendela
PowerShell dan tekan **Ctrl + C** untuk menghentikannya (nanti dinyalakan otomatis).

### Langkah 4. Pasang program verifikasi (JEC Biometrik)

Program kecil ini yang membuka Frista atau aplikasi sidik jari, login, dan mengisi nomor pasien.

1. Buka folder `C:\JEC-Kiosk\jec-biometrik` di File Explorer.
2. Klik dua kali **`pasang-autostart.bat`**. Jendela "Yes/No" muncul, pilih **Yes**.
3. Tunggu sampai tertulis versi terpasang, misalnya `Versi: ... -> v1.5.8`. Jendela itu boleh ditutup.

Windows kadang menampilkan peringatan biru *"Windows protected your PC"*. Klik **More info**, lalu **Run anyway**.
Antivirus juga kadang mencurigai file `.exe` buatan sendiri; tambahkan `C:\JEC\biometrik` ke daftar pengecualian.

Program terpasang di `C:\JEC\biometrik` dan akan menyala sendiri setiap kali Windows dihidupkan.

#### Isi akun login BPJS

1. Buka folder `C:\JEC\biometrik`, klik kanan **`config.json`**, pilih **Open with**, lalu **Notepad**.
2. Isi empat baris ini. Pada lokasi file, **setiap garis miring harus ditulis dua kali** (`\\`):

```json
"frista_path": "C:\\autobiometric\\frista\\frista.exe",
"finger_path": "C:\\Program Files (x86)\\BPJS Kesehatan\\Aplikasi Sidik Jari BPJS Kesehatan\\After.exe",
"username": "USERNAME_BPJS_ANDA",
"password": "PASSWORD_BPJS_ANDA",
```

3. Sesuaikan `frista_path` dan `finger_path` dengan lokasi sebenarnya di komputer itu. Caranya: klik kanan pintasan
   aplikasi di desktop, pilih **Properties**, lihat kolom **Target**.
4. Simpan (Ctrl + S), lalu muat ulang program. Di PowerShell:

```powershell
Start-ScheduledTask -TaskName "JEC Biometrik"
```

**Cara memeriksa:** buka `http://127.0.0.1:5000/health` di browser. Harus tampil tulisan `"ok":true`.

> `config.json` berisi password. Jangan dikirim ke orang lain dan jangan diunggah ke GitHub.

### Langkah 5. Nyalakan anjungan

Klik dua kali **`MULAI-ANJUNGAN-LAYAR-PENUH.bat`** di folder `C:\JEC-Kiosk`. Server web menyala sendiri dan browser
terbuka layar penuh ke halaman anjungan. Untuk keluar tekan **Alt + F4**. Untuk mencoba dulu di jendela biasa, pakai
`MULAI-ANJUNGAN.bat`.

Agar anjungan menyala sendiri saat komputer dihidupkan: tekan **Windows + R**, ketik `shell:startup`, Enter, lalu salin
pintasan `MULAI-ANJUNGAN-LAYAR-PENUH.bat` ke folder yang terbuka.

### Langkah 6. Coba sekali

1. Pilih **BPJS**, ketik 13 digit nomor kartu (atau 16 digit NIK).
2. Pilih **Verifikasi wajah** atau **Verifikasi sidik jari**. Jangan sentuh layar, keyboard, dan mouse selama aplikasi
   dibuka dan login otomatis (sekitar 10 detik).
3. Lakukan verifikasi di aplikasi. Setelah berhasil, halaman otomatis pindah ke pendaftaran.

### Kalau ada masalah

| Yang terlihat | Penyebab dan cara mengatasi |
|---|---|
| `php` atau `composer` tidak dikenali | Tutup PowerShell lalu buka lagi. Bila masih, jalankan `$env:Path += ";C:\xampp\php"` |
| Halaman tidak terbuka di `127.0.0.1:8000` | Langkah 3 belum selesai. Ulangi dan perhatikan pesan kesalahan merah |
| **E01** "Alat verifikasi belum siap" | Program verifikasi tidak berjalan. Jalankan `Start-ScheduledTask -TaskName "JEC Biometrik"` |
| Aplikasi terbuka tetapi login ditolak | Periksa `username` dan `password` di `config.json`. Jangan dicoba berulang kali, akun bisa terkunci |
| Aplikasi tidak terbuka sama sekali | Lokasi `frista_path` atau `finger_path` salah, atau garis miringnya belum ditulis dua kali |
| Nomor NIK terpotong 13 digit | Program verifikasi masih versi lama. Jalankan lagi `pasang-autostart.bat` |
| Keyboard dan mouse terkunci | Tunggu sebentar, terlepas otomatis. Bila tidak, tekan Ctrl + Alt + Del dan tutup `jec-biometrik` lewat Task Manager |

Daftar lengkap kode kesalahan ada di [`docs/PANDUAN.md`](docs/PANDUAN.md).

### Memperbarui ke versi baru

- Dipasang dengan Git: buka PowerShell, jalankan `cd C:\JEC-Kiosk` lalu `git pull`. Setelah itu klik dua kali `jec-biometrik\pasang-autostart.bat` lagi.
- Dipasang dengan ZIP: unduh ZIP terbaru, ekstrak menimpa folder `C:\JEC-Kiosk` (file `.env` Anda tidak ikut tertimpa karena tidak ada di ZIP), lalu klik dua kali `pasang-autostart.bat`.

`config.json` dan `.env` Anda tidak diubah saat memperbarui.

### Untuk developer dan beberapa komputer

- **[`docs/DOKUMEN-TEKNIS.md`](docs/DOKUMEN-TEKNIS.md)**: arsitektur, alur proses, API, dan cara membangun ulang.
- **[`docs/PANDUAN.md`](docs/PANDUAN.md)**: semua pengaturan `.env`, server tetap dengan XAMPP/Apache untuk banyak anjungan, dan pemecahan masalah lengkap.

## Keamanan

- `config.json` (akun login aplikasi BPJS) dan `.env` (kunci vClaim) **tidak boleh** diunggah.
  Keduanya sudah masuk `.gitignore`.
- Halaman web belum memakai login. Jalankan hanya di jaringan internal.
- Atur `VCLAIM_FAKE=false` sebelum dipakai sungguhan (nilai `true` hanya untuk uji tanpa BPJS).
