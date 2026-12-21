# Membuat PAKET PASANG (satu berkas ZIP) yang bisa dikirim ke komputer lain tanpa akun GitHub.
# Dijalankan oleh pengelola (bukan oleh pemakai akhir):
#     powershell -ExecutionPolicy Bypass -File .\buat-paket.ps1
# Hasil: paket\JEC-Kiosk-Paket-<versi>.zip (+ SHA256). Isinya: halaman web lengkap dengan pustakanya, PHP portabel,
# program verifikasi (jec-biometrik.exe) dan pemasang PASANG.bat. Tidak memuat .env, config.json, atau log.
# Butuh: Composer (dan PHP) di komputer pengelola. PHP ikut dibundel hanya dengan -DenganPhp.
param(
    [string]$Php = 'C:\xampp\php',
    [switch]$DenganPhp,                 # sertakan PHP portabel (+28 MB). Bawaan: tidak; PASANG memandu memasang XAMPP
    [string]$Keluar = (Join-Path $PSScriptRoot 'paket')
)
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
function Say($t, $c = 'Gray') { Write-Host $t -ForegroundColor $c }
function Salin([string]$dari, [string]$ke, [string[]]$tanpaBerkas = @(), [string[]]$tanpaFolder = @()) {
    $a = @($dari, $ke, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP')
    if ($tanpaBerkas) { $a += '/XF'; $a += $tanpaBerkas }
    if ($tanpaFolder) { $a += '/XD'; $a += $tanpaFolder }
    & robocopy @a | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "robocopy gagal: $dari (kode $LASTEXITCODE)" }
}

if (-not (Test-Path (Join-Path $Php 'php.exe'))) { throw "PHP tidak ditemukan di $Php (pakai -Php untuk menunjuk foldernya)." }
$versi = ([regex]::Match((Get-Content (Join-Path $root 'biometrik\config\services.php') -Raw), "'version'\s*=>\s*'([^']+)'")).Groups[1].Value
$exeVer = ([regex]::Match((Get-Content (Join-Path $root 'jec-biometrik\app.py') -Raw), 'VERSION = "([^"]+)"')).Groups[1].Value
Say "Membuat paket: web $versi, exe $exeVer" Cyan

$stage = Join-Path $Keluar 'JEC-Kiosk-Paket'
if (Test-Path $stage) { Remove-Item -Recurse -Force $stage }
New-Item -ItemType Directory -Force $stage | Out-Null

# 1. Berkas di folder utama
foreach ($f in 'PASANG.bat', 'PASANG.ps1', 'MULAI-ANJUNGAN.bat', 'MULAI-ANJUNGAN.ps1', 'MULAI-ANJUNGAN-LAYAR-PENUH.bat', 'BERHENTI-ANJUNGAN.bat') {
    Copy-Item (Join-Path $root $f) $stage
}

# 2. Halaman web (tanpa rahasia dan tanpa berkas pengembang), pustaka dipasang ulang tanpa paket pengembangan
Say '  Menyalin halaman web...'
Salin (Join-Path $root 'biometrik') (Join-Path $stage 'biometrik') @('.env', '*.log', '*.sqlite', '*.sqlite-journal', 'packages.php', 'services.php.cache') @('node_modules', 'tests', '.git', 'vendor')
$web = Join-Path $stage 'biometrik'
Get-ChildItem (Join-Path $web 'bootstrap\cache') -File -ErrorAction SilentlyContinue | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Force
foreach ($d in 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache', 'database') { New-Item -ItemType Directory -Force (Join-Path $web $d) | Out-Null }
Say '  Memasang pustaka web (composer, tanpa paket pengembangan)...'
$env:Path = "$Php;$env:Path"
Push-Location $web
$ErrorActionPreference = 'Continue'      # composer menulis kabar biasa ke stderr
try {
    & composer install --no-dev --optimize-autoloader --no-interaction --no-scripts 2>&1 | ForEach-Object { "$_" } | Select-Object -Last 3
    if ($LASTEXITCODE -ne 0) { throw 'composer install gagal' }
} finally { Pop-Location; $ErrorActionPreference = 'Stop' }

# 3. Program verifikasi (exe siap pakai) dan skrip pemasangnya
Say '  Menyalin program verifikasi...'
Salin (Join-Path $root 'jec-biometrik') (Join-Path $stage 'jec-biometrik') @('config.json', '*.log', '*.spec', 'build.bat', 'requirements.txt') @('.venv', 'build', 'dist', '__pycache__', '.git')

# 4. Panduan
New-Item -ItemType Directory -Force (Join-Path $stage 'docs') | Out-Null
Copy-Item (Join-Path $root 'docs\PANDUAN.md') (Join-Path $stage 'docs')
Salin (Join-Path $root 'docs\screenshots') (Join-Path $stage 'docs\screenshots')

# 5. PHP portabel (opsional)
if ($DenganPhp) {
    Say '  Menyiapkan PHP portabel...'
    $p = Join-Path $stage 'php'
    New-Item -ItemType Directory -Force (Join-Path $p 'ext') | Out-Null
    Get-ChildItem $Php -Filter '*.dll' -File | Where-Object { $_.Name -notin 'php8apache2_4.dll', 'php8phpdbg.dll', 'libpq.dll', 'libenchant2.dll' } | Copy-Item -Destination $p
    Copy-Item (Join-Path $Php 'php.exe') $p
    Copy-Item (Join-Path $Php 'license.txt') $p -ErrorAction SilentlyContinue
    $ext = 'curl', 'fileinfo', 'mbstring', 'openssl', 'pdo_sqlite', 'sqlite3', 'zip', 'gd', 'exif', 'intl'
    foreach ($e in $ext) { Copy-Item (Join-Path $Php "ext\php_$e.dll") (Join-Path $p 'ext') -ErrorAction SilentlyContinue }
    foreach ($d in 'vcruntime140.dll', 'vcruntime140_1.dll', 'msvcp140.dll') {
        $s = Join-Path $env:windir "System32\$d"; if ((Test-Path $s) -and -not (Test-Path (Join-Path $p $d))) { Copy-Item $s $p }
    }
    $ca = 'C:\xampp\apache\bin\curl-ca-bundle.crt'
    if (Test-Path $ca) { Copy-Item $ca (Join-Path $p 'cacert.pem') }
    $ini = @"
; php.ini untuk paket Anjungan JEC (PHP portabel)
extension_dir = "ext"
memory_limit = 256M
date.timezone = Asia/Jakarta
display_errors = Off
log_errors = On
error_reporting = E_ALL & ~E_DEPRECATED
max_execution_time = 60
curl.cainfo = "cacert.pem"
openssl.cafile = "cacert.pem"
"@
    foreach ($e in 'curl', 'fileinfo', 'mbstring', 'openssl', 'pdo_sqlite', 'sqlite3', 'zip', 'gd', 'exif') {
        if (Test-Path (Join-Path $p "ext\php_$e.dll")) { $ini += "`r`nextension=$e" }
    }
    [IO.File]::WriteAllText((Join-Path $p 'php.ini'), $ini, (New-Object Text.UTF8Encoding($false)))

}

# 6. Petunjuk singkat di dalam paket
$baris3 = if ($DenganPhp) {
    'PHP sudah ikut di dalam paket ini: tidak perlu mengunduh atau memasang apa pun selain paket ini sendiri.'
} else {
    'Pemasang akan memeriksa PHP. Bila belum ada, Anda dipandu memasang XAMPP (gratis) dari situs resminya.'
}
@"
ANJUNGAN PENDAFTARAN MANDIRI JEC (versi web $versi, program verifikasi $exeVer)

CARA PASANG (tanpa akun apa pun; internet hanya perlu untuk membuka halaman pendaftaran nantinya):
1. Klik kanan berkas ZIP ini, pilih "Extract All" (Ekstrak semua), lalu tekan Extract.
2. Buka folder hasil ekstrak, klik dua kali  PASANG.bat
3. Jika muncul peringatan biru "Windows protected your PC": klik "More info", lalu "Run anyway".
4. Jika muncul jendela Yes/No: pilih Yes.
5. Jawab pertanyaan yang muncul (akun BPJS), tunggu sampai tertulis SELESAI.

$baris3
Sebelum memasang, pastikan Frista dan Aplikasi Sidik Jari BPJS sudah terpasang dan bisa login secara manual.
Panduan lengkap: folder docs\PANDUAN.md
"@ | Set-Content (Join-Path $stage 'BACA-DULU.txt') -Encoding UTF8

# 7. ZIP
$zip = Join-Path $Keluar "JEC-Kiosk-Paket-$versi.zip"
if (Test-Path $zip) { Remove-Item -Force $zip }
Add-Type -AssemblyName System.IO.Compression.FileSystem
[IO.Compression.ZipFile]::CreateFromDirectory($stage, $zip, [IO.Compression.CompressionLevel]::Optimal, $true)
Copy-Item $zip (Join-Path $Keluar 'JEC-Kiosk-Paket.zip') -Force      # nama tetap untuk tautan unduh terbaru
$hash = (Get-FileHash $zip -Algorithm SHA256).Hash.ToLower()
"$hash  JEC-Kiosk-Paket.zip" | Set-Content (Join-Path $Keluar 'SHA256-paket.txt') -Encoding ASCII
Say ''
Say ("Selesai: {0}  ({1:N0} MB)" -f $zip, ((Get-Item $zip).Length / 1MB)) Green
Say "SHA256 : $hash"
