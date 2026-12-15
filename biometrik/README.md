# biometrik (web anjungan)

Halaman web Laravel untuk anjungan pendaftaran mandiri: keypad nomor BPJS, tombol verifikasi wajah dan
sidik jari, indikator tunggu, dan penutupan otomatis aplikasi setelah verifikasi valid menurut vClaim.

Bagian dari proyek [Anjungan Pendaftaran Mandiri JEC](../README.md).
Panduan lengkap: [`docs/PANDUAN.md`](../docs/PANDUAN.md).

## File penting

| File | Fungsi |
|---|---|
| `resources/views/biometrik.blade.php` | **Halaman demo/anjungan**: tampilan dan seluruh logika di browser |
| `routes/web.php` | Route `/biometrik` (halaman) dan `/biometrik/status/{noka}` (cek vClaim) |
| `app/Services/VclaimService.php` | Memanggil vClaim: signature, dekripsi, dan mode uji `VCLAIM_FAKE` |
| `config/services.php` | Pengaturan vClaim dan alamat program verifikasi |
| `public/images/jec-logo.png` | Logo yang tampil di halaman |
| `siapkan-jaringan.bat` | Membuka firewall port 8000 dan memasang Apache sebagai layanan |

## Menjalankan cepat

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite
php artisan migrate --force
php artisan serve --port=8000
```

Buka `http://127.0.0.1:8000/biometrik`. Tombol verifikasi baru berfungsi setelah `jec-biometrik.exe`
berjalan di komputer yang sama (lihat [`../jec-biometrik`](../jec-biometrik)).

`VCLAIM_FAKE=true` di `.env` memakai mode uji tanpa BPJS (halaman menampilkan label "MODE UJI"). Ubah ke
`false` dan isi kredensial vClaim untuk pemakaian sungguhan. Pengaturan lain (bahasa, layar kembali otomatis,
alamat SEP) ada di `.env.example` dengan awalan `ANJUNGAN_`; rinciannya di [`docs/PANDUAN.md`](../docs/PANDUAN.md).

Dibangun di atas [Laravel](https://laravel.com) (lisensi MIT).
