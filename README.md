# Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics

> **Mau memasang di komputer lain, tanpa akun GitHub?** Buka repositori paket pasang: **[github.com/bijep-hub/jec-kiosk-pasang](https://github.com/bijep-hub/jec-kiosk-pasang)**. Cukup unduh satu ZIP lalu klik dua kali `PASANG.bat`.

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

Tidak perlu akun GitHub, tidak perlu Git, dan tidak perlu mengetik perintah. Anda cukup mengunduh **satu berkas ZIP**
(sekitar 19 MB), mengekstraknya, lalu mengklik dua kali **`PASANG.bat`**. Pemasang menanyakan hal-hal sederhana dan
mengerjakan sisanya.

> **Unduh paketnya di sini, tanpa akun apa pun:**
> **[JEC-Kiosk-Paket.zip](https://github.com/bijep-hub/jec-kiosk-pasang/releases/latest/download/JEC-Kiosk-Paket.zip)** (sekitar 19 MB).
> Halaman unduhnya: [github.com/bijep-hub/jec-kiosk-pasang](https://github.com/bijep-hub/jec-kiosk-pasang).

**Waktu:** sekitar 10 menit. Internet hanya dibutuhkan bila XAMPP belum terpasang (lihat Langkah 3).

### Langkah 0. Siapkan dulu

| Yang dibutuhkan | Keterangan |
|---|---|
| Komputer Windows 10 atau 11 | Akun Windows yang bisa memberi izin **Administrator** (akan muncul jendela "Yes/No", pilih **Yes**) |
| Aplikasi **Frista** dan **Aplikasi Sidik Jari BPJS Kesehatan** | Sudah terpasang, kamera dan alat sidik jari berfungsi. Keduanya **tidak ikut di paket ini**, pasang dari BPJS seperti biasa |
| Username dan password BPJS | Yang dipakai untuk login di kedua aplikasi itu |

> Coba dulu login manual ke Frista dan aplikasi sidik jari. Kalau itu belum bisa, anjungan juga tidak akan bisa.

### Langkah 1. Ekstrak berkas ZIP

1. Klik kanan berkas **`JEC-Kiosk-Paket-....zip`**, pilih **Extract All** (Ekstrak Semua), lalu tekan **Extract**.
2. Folder hasilnya berisi `PASANG.bat`, `biometrik`, `jec-biometrik`, dan lain-lain. **Jangan menjalankan `PASANG.bat` dari dalam jendela ZIP** (sebelum diekstrak), nanti gagal.

### Langkah 2. Klik dua kali `PASANG.bat`

- Bila muncul peringatan biru **"Windows protected your PC"**: klik **More info**, lalu **Run anyway**.
- Bila muncul jendela **Yes/No**: pilih **Yes** (pemasang perlu izin Administrator).

Jendela hitam terbuka dan mulai bekerja. Biarkan, dan jawab pertanyaan yang muncul.

### Langkah 3. Ikuti petunjuk di jendela pemasang

Pemasang bekerja dalam enam tahap. Anda hanya perlu menjawab bila ditanya:

| Tahap | Yang terjadi | Yang perlu Anda lakukan |
|---|---|---|
| 1. Menyalin program | Program disalin ke `C:\JEC-Kiosk` | Tidak ada |
| 2. Memeriksa PHP | Memastikan mesin untuk halaman web ada | **Bila belum ada:** browser membuka situs XAMPP. Unduh dan pasang XAMPP (klik Next terus, lokasi `C:\xampp`, **tidak perlu** menyalakan Apache), lalu kembali ke jendela pemasang dan tekan **Enter** |
| 3. Menyiapkan halaman web | Membuat pengaturan dan database | Tidak ada |
| 4. Memasang program verifikasi | Program yang membuka Frista dan aplikasi sidik jari, serta server web anjungan (menyala sendiri saat login) | Tidak ada |
| 5. Mengisi akun | Mencari Frista dan aplikasi sidik jari otomatis | Bila tidak ketemu, pilih berkas `frista.exe` atau `After.exe` di jendela yang muncul. Lalu ketik **username** dan **password BPJS** (password tidak tampil saat diketik) |
| 6. Menyalakan | Membuat ikon di desktop | Jawab **Y** untuk menyala otomatis saat komputer dihidupkan (disarankan) |

Di akhir tertulis **SELESAI. Pemasangan berhasil.**

> Password BPJS hanya disimpan di komputer ini, di `C:\JEC\biometrik\config.json`. Jangan dikirim ke orang lain.

### Langkah 4. Pakai

Klik dua kali ikon **Anjungan JEC (layar penuh)** di desktop. Browser terbuka layar penuh ke menu anjungan.
Keluar dari layar penuh: tekan **Alt + F4**. Untuk mencoba dulu di jendela biasa, pakai ikon **Anjungan JEC (uji coba)**.

### Langkah 5. Coba sekali

1. Pilih **BPJS**, ketik 13 digit nomor kartu (atau 16 digit NIK).
2. Pilih **Verifikasi wajah** atau **Verifikasi sidik jari**. Jangan sentuh layar, keyboard, dan mouse selama aplikasi
   dibuka dan login otomatis (sekitar 10 detik).
3. Lakukan verifikasi di aplikasi. Setelah berhasil, halaman otomatis pindah ke pendaftaran.

### Kalau ada masalah

| Yang terlihat | Penyebab dan cara mengatasi |
|---|---|
| Pemasang berhenti dengan tulisan **BERHENTI** | Baca alasannya di jendela itu, perbaiki, lalu klik dua kali `PASANG.bat` lagi. Aman diulang |
| PHP "belum ditemukan" padahal XAMPP sudah dipasang | Pastikan XAMPP selesai dipasang dan versinya PHP 8.2 atau lebih baru, lalu tekan Enter lagi |
| PHP tidak bisa dijalankan | Pasang [Microsoft Visual C++ Redistributable (x64)](https://aka.ms/vs/17/release/vc_redist.x64.exe), lalu jalankan `PASANG.bat` lagi |
| **E01** "Alat verifikasi belum siap" | Program verifikasi tidak berjalan. Jalankan `Start-ScheduledTask -TaskName "JEC Biometrik"` |
| Aplikasi terbuka tetapi login ditolak | Periksa `username` dan `password` di `config.json`. Jangan dicoba berulang kali, akun bisa terkunci |
| Aplikasi tidak terbuka sama sekali | Lokasi Frista atau aplikasi sidik jari salah. Jalankan `PASANG.bat` lagi, jawab **Y** pada "Ganti lokasi aplikasi dan akun?", lalu pilih berkas yang benar |
| Nomor NIK terpotong 13 digit | Program verifikasi masih versi lama. Unduh paket ZIP terbaru, lalu jalankan `PASANG.bat` lagi |
| Keyboard dan mouse terkunci | Tunggu sebentar, terlepas otomatis. Bila tidak, tekan Ctrl + Alt + Del dan tutup `jec-biometrik` lewat Task Manager |

Daftar lengkap kode kesalahan ada di [`docs/PANDUAN.md`](docs/PANDUAN.md).

### Memperbarui ke versi baru

Unduh berkas ZIP terbaru dari tautan di atas, ekstrak, lalu klik dua kali `PASANG.bat` lagi. Pengaturan (`.env`) dan akun
(`config.json`) yang sudah ada tidak diubah, dan pemasang tidak menanyakan akun lagi kecuali Anda memilih menggantinya.

### Untuk teknisi dan beberapa komputer

- **[`docs/DOKUMEN-TEKNIS.md`](docs/DOKUMEN-TEKNIS.md)**: arsitektur, alur proses, API, dan cara membangun ulang.
- **[`docs/PANDUAN.md`](docs/PANDUAN.md)**: semua pengaturan `.env`, server tetap dengan XAMPP/Apache untuk banyak anjungan, dan pemecahan masalah lengkap.


<details>
<summary><b>Pasang manual dari kode sumber (untuk teknisi)</b></summary>

Cara ini memakai kode di GitHub dan butuh akun GitHub yang sudah diberi akses, serta XAMPP, Composer, dan Git.
Untuk pemakaian biasa, pakai paket ZIP di atas.

#### 1. Pasang tiga program pendukung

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

#### 2. Unduh program anjungan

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

#### 3. Siapkan halaman web anjungan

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

#### 4. Pasang program verifikasi (JEC Biometrik)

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

#### 5. Nyalakan anjungan

Klik dua kali **`MULAI-ANJUNGAN-LAYAR-PENUH.bat`** di folder `C:\JEC-Kiosk`. Server web menyala sendiri dan browser
terbuka layar penuh ke halaman anjungan. Untuk keluar tekan **Alt + F4**. Untuk mencoba dulu di jendela biasa, pakai
`MULAI-ANJUNGAN.bat`.

Agar anjungan menyala sendiri saat komputer dihidupkan: tekan **Windows + R**, ketik `shell:startup`, Enter, lalu salin
pintasan `MULAI-ANJUNGAN-LAYAR-PENUH.bat` ke folder yang terbuka.

#### 6. Coba sekali

1. Pilih **BPJS**, ketik 13 digit nomor kartu (atau 16 digit NIK).
2. Pilih **Verifikasi wajah** atau **Verifikasi sidik jari**. Jangan sentuh layar, keyboard, dan mouse selama aplikasi
   dibuka dan login otomatis (sekitar 10 detik).
3. Lakukan verifikasi di aplikasi. Setelah berhasil, halaman otomatis pindah ke pendaftaran.


</details>

### Untuk pengelola: membuat dan menerbitkan paket baru

Di komputer pengelola (yang punya kode ini, XAMPP, dan Composer), jalankan di PowerShell dari folder utama:

```powershell
powershell -ExecutionPolicy Bypass -File .\buat-paket.ps1
```

Hasilnya di folder `paket\`: `JEC-Kiosk-Paket-<versi>.zip`, `JEC-Kiosk-Paket.zip` (nama tetap), dan `SHA256-paket.txt`.
Paket tidak memuat `.env`, `config.json`, log, maupun akun apa pun. Untuk menerbitkannya, buat rilis baru di
[jec-kiosk-pasang](https://github.com/bijep-hub/jec-kiosk-pasang/releases) dengan melampirkan `JEC-Kiosk-Paket.zip` dan `SHA256-paket.txt`;
tautan unduh di atas otomatis menunjuk ke rilis terbaru. Tambahkan `-DenganPhp` bila ingin PHP ikut di dalam paket
(ukuran naik sekitar 28 MB, pemakai tidak perlu memasang XAMPP).

## Keamanan

- `config.json` (akun login aplikasi BPJS) dan `.env` (kunci vClaim) **tidak boleh** diunggah.
  Keduanya sudah masuk `.gitignore`.
- Halaman web belum memakai login. Jalankan hanya di jaringan internal.
- Atur `VCLAIM_FAKE=false` sebelum dipakai sungguhan (nilai `true` hanya untuk uji tanpa BPJS).
