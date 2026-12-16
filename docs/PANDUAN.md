# Panduan pemasangan dan penggunaan

Panduan ini menjelaskan cara memasang anjungan dari awal, dan cara memakainya.
Gambaran umum ada di [README](../README.md).

Ada dua bagian yang dipasang di tempat berbeda:

- **Bagian A: server web** (satu komputer/server). Halaman anjungan yang dibuka pasien.
- **Bagian B: komputer anjungan** (satu per anjungan atau loket). Frista, aplikasi sidik jari,
  dan program `jec-biometrik.exe`.

---

## Cara tercepat: satu klik

Setelah semuanya terpasang (Bagian A dan B di bawah), cukup klik dua kali **`MULAI-ANJUNGAN.bat`** di folder
utama. Skrip ini otomatis:

1. menyalakan program verifikasi (`jec-biometrik`) bila belum berjalan,
2. menyalakan server web anjungan bila belum berjalan,
3. membuka browser ke halaman anjungan.

| File | Fungsi |
|---|---|
| `MULAI-ANJUNGAN.bat` | Satu komputer: halaman dibuka di browser biasa |
| `MULAI-ANJUNGAN-LAYAR-PENUH.bat` | Sama, tetapi layar penuh tanpa bilah alamat (keluar dengan Alt+F4). Cocok untuk anjungan pasien |
| `BERHENTI-ANJUNGAN.bat` | Mematikan server web anjungan |

Agar menyala sendiri saat komputer hidup, salin pintasan `MULAI-ANJUNGAN-LAYAR-PENUH.bat` ke folder Startup
(tekan Win+R, ketik `shell:startup`).

Bila komputer lain perlu membuka halaman ini juga, jalankan dengan `-Lan`
(`powershell -File MULAI-ANJUNGAN.ps1 -Lan`) atau pakai Apache lewat Bagian A5.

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
| `VCLAIM_*` (lima baris di bawah) | **Hanya dipakai bila `ANJUNGAN_VERIFY_MODE=vclaim`.** Pada mode `manual` boleh dikosongkan |
| `VCLAIM_BASE_URL` | Alamat API vClaim (dev atau produksi) |
| `VCLAIM_CONS_ID`, `VCLAIM_SECRET`, `VCLAIM_USER_KEY` | Kredensial vClaim dari BPJS |
| `VCLAIM_FAKE` | `true` = mode uji tanpa BPJS (dianggap valid setelah 3 kali cek). **Ubah ke `false` untuk sungguhan** |
| `VCLAIM_FINGERPRINT_PATH` | Path pengecekan validasi biometrik. Cocokkan dengan dokumentasi vClaim Anda |
| `AUTOBIOMETRIK_URL` | Biasanya tidak perlu diubah (`http://127.0.0.1:5000`) |
| `ANJUNGAN_VERIFY_MODE` | `manual` (bawaan) = pasien menekan **Lanjut ke pendaftaran** setelah verifikasi, tanpa vClaim dan tanpa kredensial BPJS. `vclaim` = otomatis lewat pengecekan vClaim (butuh `VCLAIM_*`) |
| `ANJUNGAN_LANG` | Bahasa awal layar: `id` atau `en` |
| `ANJUNGAN_IDLE_SECONDS` | Layar kembali ke awal bila tidak disentuh sekian detik (bawaan 60; `0` = nonaktif) |
| `ANJUNGAN_DONE_SECONDS` | Jeda sebelum layar kembali ke awal setelah verifikasi berhasil (bawaan 20) |
| `ANJUNGAN_SEP_URL` | Alamat sistem pendaftaran/SEP tujuan setelah berhasil. `{noka}` diganti nomor peserta, mis. `http://server-rs/sep?noka={noka}`. Kosong = tampil pesan "lanjut ke loket" |
| `ANJUNGAN_SEP_AUTO_SECONDS` | Detik dari verifikasi terdeteksi sampai pendaftaran terbuka (bawaan 2; `0` = hanya tombol) |
| `ANJUNGAN_UMUM_URL` | Alamat kartu **Umum / Asuransi** di menu depan. Bawaan: `https://patient-identity-jec.web.app/self-service/registration` |
| `ANJUNGAN_STAFF_PIN` | PIN angka untuk membuka tombol petugas (tekan lama logo 3 detik). Kosong = tanpa PIN |
| `ANJUNGAN_JANJI_URL` | Alamat kartu **Janji temu** di menu depan. Bawaan: `https://patient-identity-jec.web.app/self-service/appointment` |
| `ANJUNGAN_SEP_MODE` | `embed` (bawaan) = web tujuan tampil **di dalam** halaman anjungan, dengan tombol **Selesai** dan batas waktu; `redirect` = pindah halaman |
| `ANJUNGAN_SEP_MAX_SECONDS` | Batas waktu mode `embed`, lalu layar kembali ke awal (bawaan 600 = 10 menit) |

Setelah mengubah `.env`, bila Anda pernah menjalankan `php artisan config:cache`, jalankan `php artisan config:clear`.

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

**Cara cepat:** program siap pakai ada di `jec-biometrik\rilis\jec-biometrik.exe` (bersama `config.example.json`). Lewati ke B2 bila memakai ini: `pasang-autostart.bat` otomatis memakai exe di `rilis\`, tidak perlu menyalin apa pun.

**Atau bangun sendiri:**

Cukup di satu komputer, lalu salin hasilnya ke komputer lain.

```powershell
cd "D:\PROJ BPJS\jec-biometrik"
.\build.bat
```

Hasilnya: `dist\jec-biometrik.exe` dan `dist\config.json` (kosong).

### B2. Pasang otomatis

Klik dua kali `jec-biometrik\pasang-autostart.bat`, lalu pilih Yes di UAC. Skrip ini:
- mengambil pembaruan terbaru dari GitHub (`git pull`; bila gagal atau tanpa internet, dipakai file yang ada),
- memakai `rilis\jec-biometrik.exe` dan memeriksa hash SHA256-nya (berhenti bila tidak cocok),
- menghentikan versi yang sedang berjalan, lalu menyalin program ke `C:\JEC\biometrik`,
- mendaftarkan tugas "JEC Biometrik" agar jalan otomatis saat login Windows (dengan hak administrator),
- menjalankan program dan menampilkan versi lama dan baru, mis. `Versi: v1.5.1 -> v1.5.2`.

Untuk memperbarui, cukup klik dua kali `pasang-autostart.bat` lagi; `config.json` Anda tidak ditimpa.
`pasang-autostart.ps1 -Coba` hanya memeriksa pembaruan dan file tanpa memasang.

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

### B5. Uji akun asli (satu kali, tanpa pasien)

Pastikan `dry_run` di `config.json` sudah `false` dan program versi terbaru sudah berjalan
(`pasang-autostart.bat`). Lalu klik dua kali `jec-biometrik\uji-akun.bat`.

- Frista terbuka dan login otomatis dengan akun di `config.json`, lalu ditutup. Hasilnya tampil
  **BERHASIL** (jendela utama Frista muncul) atau **GAGAL** dengan alasannya.
- Untuk aplikasi sidik jari: `jec-biometrik\uji-akun.bat -App finger`. Hasilnya tidak bisa diperiksa
  otomatis, jadi jendelanya dibiarkan terbuka 10 detik agar Anda melihat apakah login masuk.
- Jangan menyentuh keyboard dan mouse selama uji. Ini hanya **satu** kali percobaan login, jadi tidak
  menambah risiko akun terkunci karena salah berulang. Username dan password tidak ditampilkan.
- Bila GAGAL: periksa `jec-biometrik.log`, lalu pastikan akun bisa login manual.

### B6. Coba verifikasi sungguhan

Buka halaman anjungan di komputer itu, isi satu nomor BPJS, lalu pilih cara verifikasi.

---

## Penutupan otomatis setelah verifikasi selesai

Agar Frista atau aplikasi sidik jari **menutup sendiri** begitu verifikasi selesai, `jec-biometrik` memantau
jendela aplikasi dan mencari teks hasil (mis. kotak pesan "berhasil"). Pola teksnya diisi di
`C:\JEC\biometrik\config.json`, dan harus dicocokkan dengan apa yang benar-benar muncul di aplikasi Anda:

```json
"frista_success_patterns": ["berhasil"],
"finger_success_patterns": ["berhasil"],
"learn": false
```

Pola dicari (tanpa peduli huruf besar/kecil) pada judul dan teks jendela yang **baru muncul** setelah aplikasi
siap. Teks yang sudah ada sebelumnya diabaikan. Bila tidak ada pola yang cocok, tombol
**Lanjut ke pendaftaran** tetap bisa dipakai.

**Aplikasi menutup sendiri.** Bila Frista atau aplikasi sidik jari menutup dirinya setelah verifikasi berhasil,
`jec-biometrik` mendeteksinya (aplikasi hilang 2 detik berturut-turut setelah siap) dan halaman langsung
melanjutkan ke pendaftaran, tanpa pola teks. Penutupan lewat tombol **Tutup** atau oleh program ini tidak
dihitung. Aplikasi yang macet atau ditutup paksa pihak lain tidak bisa dibedakan, jadi bila itu sering terjadi,
set `"detect_app_closed": false` di `config.json`.

**Cara menemukan pola yang tepat (sekali saja):**
1. Di `config.json` set `"learn": true`, lalu jalankan ulang program.
2. Lakukan **satu verifikasi asli** sampai hasilnya muncul, lalu tutup aplikasinya.
3. Buka `jec-biometrik.log` dan cari baris berawalan `[belajar]`. Baris `baru:` menunjukkan jendela atau teks
   yang muncul. Pilih kata yang khas pada saat berhasil, lalu masukkan ke `*_success_patterns`.
4. Kembalikan `"learn": false`.

**Aplikasi sidik jari (WPF).** Teksnya dibaca lewat UI Automation (PowerShell bawaan Windows), diatur oleh
`"finger_uia": true`. Barisnya di log berawalan `UIA | Jenis|teks`; `Isi|...` adalah isi kolom isian. Pilih teks yang
khas saat berhasil untuk `finger_success_patterns`. Membaca butuh sekitar 0,4 detik per pemeriksaan.

### Klik otomatis Frista sampai berhasil (versi 1.5.3)

Setelah nomor terisi, program mengikuti aturan Frista sendiri: **"Ambil Foto" baru diklik saat kotak biru deteksi
wajah muncul** (wajah pas dan memenuhi aturan pengambilan foto), lalu "Verifikasi Wajah" diklik. Bila verifikasi
gagal atau wajah tidak dikenali, kotak pesan ditutup, program **kembali ke pengambilan foto** dan mengulang sampai
berhasil (atau batas `frista_auto_max_sec`, 170 detik; halaman anjungan sendiri membatasi 3 menit). Tombol
"Batal" hanya diklik untuk kembali ke pengambilan foto setelah verifikasi gagal. Pengaturan di `config.json`:

| Kunci | Bawaan | Arti |
|---|---|---|
| `frista_auto_click` | `true` | `false` = pasien menekan tombol Frista sendiri |
| `frista_require_blue` | `true` | `false` = klik "Ambil Foto" tanpa menunggu kotak biru |
| `frista_blue_min_pixels` | `500` | Jumlah piksel biru murni agar kotak dianggap ada (kotak sebenarnya sekitar 4.000 piksel) |
| `frista_photo_delay_sec` | `3` | Jeda awal sebelum mulai memantau kotak |
| `frista_photo_retry_sec` | `4` | Jeda minimal antar klik "Ambil Foto" |
| `frista_verif_wait_sec` | `20` | Menunggu hasil sebelum "Verifikasi Wajah" diklik lagi |

Pesan **"Peserta telah terdaftar hari ini."** dianggap berhasil (peserta sudah terverifikasi hari ini), jadi uji
berulang dengan nomor yang sama langsung lanjut ke pendaftaran. Bila Frista meminta nomor lagi ("NIK Harus Angka"),
klik otomatis berhenti. Setelah verifikasi berhasil Frista mereset dirinya ke isian nomor kosong; program menganggap itu tanda sukses dan
menutup Frista lalu membuka pendaftaran. Klik memakai mouse sungguhan lalu mengembalikan posisi kursor, jadi layar anjungan tidak boleh terkunci. Warna
kotak dibaca dari isi jendela Frista (tidak terpengaruh jendela lain), tetapi bila Frista mengganti warna kotak,
atur `frista_blue_min_pixels` atau ubah `frista_require_blue` ke `false`.

Catatan:
- Log `[belajar]` bisa memuat **nama atau data pasien** bila tampil di jendela. Jangan dibagikan tanpa disamarkan.
- Yang bisa dibaca hanya judul jendela dan teks kontrol Windows standar (termasuk kotak pesan). Teks yang
  digambar sendiri oleh aplikasi (misalnya label di Frista atau layar aplikasi sidik jari) mungkin tidak terbaca.
  Bila begitu, pakai tombol **Lanjut ke pendaftaran** atau API BPJS.
- Setelah terdeteksi, halaman menunggu 2 detik agar pasien sempat melihat hasil, lalu menutup aplikasi.
- Isi jendela saat ini bisa dilihat di `http://127.0.0.1:5000/jendela?app=frista` (atau `finger`).

---

## Fitur halaman anjungan

- **Pindai barcode/QR kartu.** Sambungkan pemindai barcode USB (yang bekerja seperti keyboard). Saat
  halaman terbuka di tahap memasukkan nomor, pindai kartu dan nomor 13 digit terisi sendiri. Bila QR berisi
  teks lain, nomor 13 digit diambil dari dalamnya. Pemindai kamera di browser tidak dipakai karena
  browser hanya mengizinkan kamera pada alamat HTTPS atau localhost.
- **Menu depan.** Empat kartu: **BPJS** (alur nomor dan verifikasi), **Umum / Asuransi** dan **Janji temu**
  (langsung membuka web pendaftaran tanpa nomor BPJS dan tanpa verifikasi), serta **Pasien baru** (layar NIK
  16 digit; pencarian ke API internal JEC belum disambungkan). Tombol **Kembali ke Menu** atau batas waktu
  mengembalikan layar ke awal.
- **Nomor BPJS atau NIK.** Kolom nomor menerima 13 digit (kartu BPJS) atau 16 digit (NIK KTP); tombol verifikasi
  aktif pada kedua panjang itu. Exe versi 1.5.8 ke atas meneruskan keduanya ke Frista dan aplikasi sidik jari.
  Di aplikasi sidik jari, program memilih sendiri radio **Nomer Induk Kependudukan** (16 digit) atau **No. Kartu
  BPJS Kesehatan** (13 digit) sebelum mengetik nomor; hasilnya tercatat di log (`radio sidik jari (NIK): dipilih ...`).
  Nama radio bisa disesuaikan lewat `finger_radio_bpjs` dan `finger_radio_nik` di `config.json`. Bila halaman
  menampilkan **E11**, exe di komputer itu masih versi lama: jalankan `pasang-autostart.bat` untuk memperbarui.
- **Program tetap hidup.** Tugas terjadwal mengecek tiap 5 menit dan menyalakan JEC Biometrik bila mati
  (aktif setelah menjalankan `pasang-autostart.bat` versi terbaru). Bila halaman menampilkan **E01**, program
  itu tidak berjalan: jalankan `Start-ScheduledTask -TaskName 'JEC Biometrik'` atau login ulang.
- **Halaman pendaftaran gagal dimuat.** Sebelum membuka web pendaftaran, halaman mengecek apakah layanannya
  terjangkau. Bila tidak, tampil pesan dan tombol **Coba lagi**, bukan layar putih.
- **Petunjuk verifikasi gagal.** Bila Frista menolak wajah (versi exe 1.5.4 ke atas) atau 45 detik tanpa hasil,
  muncul tips (lepas masker, hadap kamera, cahaya) dan tombol **Minta bantuan petugas**. Tombol itu menulis satu
  baris ke `storage/logs/laravel.log` (tanpa data pribadi). Belum ada notifikasi ke petugas.
- **Tombol petugas tersembunyi.** *Tutup Frista* dan *Tutup Fingerprint* baru tampil setelah logo di panel kiri
  (halaman BPJS) ditekan lama 3 detik, lalu PIN bila `ANJUNGAN_STAFF_PIN` diisi. Tampil 2 menit. PIN dicek di
  browser, jadi ini penghalang agar pasien tidak sengaja menekan, bukan pengaman data.
- **Dua bahasa.** Tombol **ID / EN** di kanan atas. Bahasa kembali ke bawaan untuk pasien berikutnya.
- **Pesan error untuk pasien.** Pesannya sederhana dan diakhiri kode (E01 dan seterusnya). Rincian teknis
  hanya ada di konsol browser (F12) untuk petugas. Daftar kode ada di bagian pemecahan masalah.
- **Layar kembali otomatis.** Bila tidak disentuh, muncul hitung mundur 10 detik lalu layar dikosongkan,
  agar nomor pasien sebelumnya tidak terlihat orang berikutnya. Tidak berjalan saat verifikasi berlangsung.
- **Lanjut ke pendaftaran/SEP.** Setelah verifikasi berhasil, pasien dialihkan ke `ANJUNGAN_SEP_URL`
  (otomatis setelah hitung mundur, atau lewat tombol).
- **Penanda mode uji.** Bila `VCLAIM_FAKE=true`, tampil label kuning "MODE UJI" agar tidak terlupa.

---

## Cara memakai (pasien dan petugas)

![Menu depan](screenshots/0-menu-depan.jpg)

Pilih layanan di menu depan. Tombol **BPJS** membuka alur verifikasi di bawah; **Umum / Asuransi** dan **Janji Temu** langsung membuka halaman pendaftarannya.

![Langkah 1: masukkan nomor](screenshots/1-nomor.jpg)

1. **Masukkan nomor kartu BPJS** (13 digit) atau **NIK KTP** (16 digit) dengan keypad di layar. Tombol verifikasi baru aktif setelah
   nomor lengkap.
2. **Pilih cara verifikasi:** *Verifikasi wajah* (Frista) atau *Verifikasi sidik jari*.

![Langkah 2: menunggu aplikasi siap](screenshots/2-menunggu.jpg)

3. **Tunggu sebentar.** Aplikasi dibuka dan login otomatis (sekitar 10 detik). Jangan sentuh layar,
   keyboard, atau mouse selama itu, karena input dikunci sementara.
4. **Lakukan verifikasi** sesuai petunjuk di aplikasi (hadapkan wajah ke kamera, atau letakkan jari).

![Langkah 3: verifikasi berhasil](screenshots/3-berhasil.jpg)

5. Setelah verifikasi berhasil, layar menampilkan "Verifikasi selesai" dan **otomatis membuka halaman pendaftaran** dalam 2 detik (alamat diatur di `ANJUNGAN_SEP_URL`). Pasien juga bisa menekan **Lanjut ke pendaftaran** lebih cepat. Aplikasi verifikasi ditutup.

![Halaman pendaftaran](screenshots/4-pendaftaran.jpg)

Tombol **Kembali ke Menu** di atas halaman pendaftaran mengembalikan layar ke menu depan.

**Pasien Baru:** pasien memasukkan 16 digit NIK. Pencarian data di sistem JEC masih menunggu API internal.

![Pasien Baru: NIK](screenshots/5-pasien-baru-nik.jpg)

**Petugas:** tombol *Tutup Frista* dan *Tutup Fingerprint* (muncul setelah tekan lama logo, lihat di atas)
menutup aplikasi secara manual bila perlu. Bila verifikasi tidak selesai dalam 3 menit, penantian berhenti dan aplikasi tidak ditutup sendiri.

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
| Kode E01 | Program verifikasi (`jec-biometrik.exe`) belum berjalan di komputer itu |
| Kode E02 | Alamat server belum ada di `allowed_origins` (lihat 403 di atas) |
| Kode E03 | Masih ada proses verifikasi berjalan. Tunggu, atau tekan Tutup Frista/Fingerprint |
| Kode E04 | Nomor kartu bukan 13 digit angka |
| Kode E05 | Aplikasi gagal dibuka atau login: cek `jec-biometrik.log` dan jalankan `uji-akun.bat` |
| Kode E06 | Verifikasi tidak selesai dalam 3 menit |
| Kode E07 | vClaim tidak terjangkau atau menolak: cek internet, `VCLAIM_BASE_URL`, kredensial, dan `storage\logs\laravel.log` |
| Kode E08 | `VCLAIM_CONS_ID`, `VCLAIM_SECRET`, atau `VCLAIM_USER_KEY` di `.env` belum diisi |
| Kode E10 | Isi barcode/QR tidak memuat nomor 13 digit |
| Halaman tidak terbuka dari komputer lain | Cek firewall (port 8000), apakah Apache berjalan, dan apakah alamat IP server berubah |

---

## Memperbarui

- **Web:** `git pull`, lalu `composer install` dan `php artisan migrate --force` di `biometrik`.
- **Program Windows:** klik dua kali `pasang-autostart.bat` (sudah mengambil `git pull` dan memakai exe di `rilis\`).
  `config.json` yang sudah ada tidak ditimpa. `build.bat` hanya perlu bila Anda mengubah kode.

## Menghapus

- Program otomatis: `jec-biometrik\hapus-autostart.bat` (file di `C:\JEC\biometrik` tidak ikut terhapus).
- Layanan Apache: lewat XAMPP Control Panel atau `services.msc` (layanan "Apache2.4").

## Status pengujian

Sudah diuji: server dan semua endpoint, alur halaman sampai penutupan otomatis (mode uji), membuka dan
menemukan jendela Frista serta aplikasi sidik jari, dan pengetikan pada jendela uji.

Belum teruji dengan akun BPJS asli (gunakan `uji-akun.bat` untuk bagian login): tombol Login Frista, pengisian nomor peserta di Frista dan di aplikasi
sidik jari (diturunkan dari program lama), dan pengecekan vClaim sungguhan (path dan arti `kode = "1"`).
Uji bagian-bagian ini dulu sebelum dipakai untuk pasien.
