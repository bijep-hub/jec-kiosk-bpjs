# PASANG: pemasang satu klik untuk Anjungan Pendaftaran Mandiri JEC (paket pasang).
# Cukup klik dua kali PASANG.bat, lalu jawab beberapa pertanyaan. Tidak butuh XAMPP, Composer, Git, atau akun GitHub.
#
#   1. Menyalin program ke C:\JEC-Kiosk
#   2. Memeriksa PHP; bila belum ada, memandu memasang XAMPP dari situs resminya
#   3. Menyiapkan halaman web anjungan
#   4. Memasang program verifikasi (JEC Biometrik) agar menyala otomatis
#   5. Mengisi lokasi Frista, aplikasi sidik jari, dan akun BPJS
#   6. Menyalakan, membuat ikon di desktop, dan (pilihan) menyala sendiri saat komputer hidup
#
# Aman dijalankan ulang: .env dan config.json yang sudah ada tidak ditimpa tanpa persetujuan Anda.
#   -Coba      uji tanpa hak administrator: tidak memasang tugas terjadwal, ikon, atau menyalakan program.
#   -TanpaIkon jangan buat ikon desktop/startup sendiri (dipakai saat dipanggil dari installer, yang membuat ikonnya sendiri).
#   -KredFile  berkas JSON sementara berisi {"username":"...","password":"..."}; dibaca sekali lalu dihapus
#              (dipakai installer agar password tidak lewat baris perintah).
param(
    [string]$Folder = 'C:\JEC-Kiosk',
    [string]$ProgramFolder = 'C:\JEC\biometrik',
    [switch]$Coba,
    [switch]$TanpaPertanyaan,          # untuk uji: pakai nilai dari parameter di bawah
    [switch]$TanpaIkon,
    [string]$KredFile,
    [string]$Frista, [string]$Finger, [string]$Username, [string]$Password
)
$ErrorActionPreference = 'Stop'

# Akun lewat berkas sementara (lebih aman daripada argumen -Password yang tampak di daftar proses).
if ($KredFile -and (Test-Path $KredFile)) {
    try {
        $k = Get-Content $KredFile -Raw | ConvertFrom-Json
        if ($k.username) { $Username = $k.username }
        if ($k.password) { $Password = $k.password }
    } catch {} finally { Remove-Item -Force $KredFile -ErrorAction SilentlyContinue }
}

function Say($t = '', $c = 'Gray') { Write-Host $t -ForegroundColor $c }
function Langkah($n, $t) { Say ''; Say "[$n/6] $t" Cyan }
function Test-Admin {
    ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}
function Tanya($pertanyaan, $bawaan = '') {
    $h = if ($bawaan) { " [$bawaan]" } else { '' }
    $j = Read-Host "$pertanyaan$h"
    if ([string]::IsNullOrWhiteSpace($j)) { $bawaan } else { $j.Trim() }
}
function TanyaYa($pertanyaan, [bool]$bawaanYa = $true) {
    if ($TanpaPertanyaan) { return $bawaanYa }
    $h = if ($bawaanYa) { 'Y/t' } else { 'y/T' }
    $j = (Read-Host "$pertanyaan ($h)").Trim().ToLower()
    if (-not $j) { return $bawaanYa }
    return ($j -eq 'y' -or $j -eq 'ya')
}
function Keluar($pesan) {
    Say ''; Say "BERHENTI: $pesan" Red
    if (-not $TanpaPertanyaan) { Read-Host 'Tekan Enter untuk menutup' | Out-Null }
    exit 1
}

# Mengganti nilai teks pada config.json tanpa mengubah bagian lain berkas.
function Set-NilaiJson([string]$teks, [string]$kunci, [string]$nilai) {
    $esc = $nilai.Replace('\', '\\').Replace('"', '\"')
    $re = [regex]('("' + [regex]::Escape($kunci) + '"\s*:\s*)"(?:[^"\\]|\\.)*"')
    if (-not $re.IsMatch($teks)) { return $teks }
    return $re.Replace($teks, [System.Text.RegularExpressions.MatchEvaluator]{ param($m) $m.Groups[1].Value + '"' + $esc + '"' }, 1)
}

# Cari aplikasi di lokasi umum; bila tidak ada, minta pengguna memilih berkasnya lewat jendela buka-berkas.
function Cari-Aplikasi([string]$nama, [string[]]$kandidat, [string]$namaBerkas, [string]$nilaiParam) {
    if ($nilaiParam) { return $nilaiParam }
    foreach ($k in $kandidat) { if (Test-Path $k) { Say "  $nama ditemukan: $k" Green; return $k } }
    foreach ($akar in @('C:\autobiometric', "$env:ProgramFiles", "${env:ProgramFiles(x86)}")) {
        if (-not (Test-Path $akar)) { continue }
        $h = Get-ChildItem $akar -Filter $namaBerkas -Recurse -ErrorAction SilentlyContinue -Depth 4 | Select-Object -First 1
        if ($h) { Say "  $nama ditemukan: $($h.FullName)" Green; return $h.FullName }
    }
    if ($TanpaPertanyaan) { return '' }
    Say "  $nama belum ditemukan otomatis." Yellow
    if (TanyaYa "  Pilih berkas $namaBerkas sekarang? (jawab T bila aplikasi ini tidak dipakai)") {
        Add-Type -AssemblyName System.Windows.Forms
        $d = New-Object System.Windows.Forms.OpenFileDialog
        $d.Title = "Pilih $namaBerkas ($nama)"; $d.Filter = "$namaBerkas|$namaBerkas|Semua berkas|*.*"
        if ($d.ShowDialog() -eq 'OK') { return $d.FileName }
    }
    return ''
}

# Cari PHP 8.2 atau lebih baru: bawaan paket (bila ada), lalu PATH, XAMPP di semua drive. Mengembalikan jalur php.exe atau $null.
function Cari-Php {
    $kandidat = @((Join-Path $Folder 'php\php.exe'))
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { $kandidat += $cmd.Source }
    foreach ($d in (Get-PSDrive -PSProvider FileSystem | Select-Object -ExpandProperty Root)) { $kandidat += (Join-Path $d 'xampp\php\php.exe') }
    foreach ($k in $kandidat) {
        if (-not (Test-Path $k)) { continue }
        try {
            $o = @(& $k -r 'echo PHP_VERSION_ID, chr(124), implode(chr(44), get_loaded_extensions());' 2>$null) -join ''
            if ($LASTEXITCODE -ne 0 -or $o -notmatch '^(\d+)\|(.*)$') { continue }
            if ([int]$Matches[1] -lt 80200) { continue }
            $ext = $Matches[2].ToLower()
            $kurang = @('pdo_sqlite', 'mbstring', 'openssl', 'fileinfo', 'curl') | Where-Object { $ext -notmatch "(^|,)$_(,|$)" }
            if ($kurang) { continue }
            return $k
        } catch { continue }
    }
    return $null
}

# --- Hak administrator (untuk tugas terjadwal dan ikon)
if (-not $Coba -and -not (Test-Admin)) {
    Say 'Meminta izin administrator. Pilih "Yes" pada jendela yang muncul.' Yellow
    Start-Process powershell -Verb RunAs -ArgumentList @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$PSCommandPath`"", '-Folder', "`"$Folder`"", '-ProgramFolder', "`"$ProgramFolder`"")
    exit
}

Clear-Host
Say '=========================================================' Cyan
Say '  Anjungan Pendaftaran Mandiri JEC Eye Hospital and Clinics' Cyan
Say '  Pemasang otomatis' Cyan
Say '=========================================================' Cyan
Say 'Mohon tunggu dan jawab pertanyaan yang muncul. Seluruh proses sekitar 5 menit.'

try {
    # ---------------------------------------------------------------- 1. Salin program
    Langkah 1 "Menyalin program ke $Folder"
    $asal = $PSScriptRoot
    if ((Resolve-Path $asal).Path.TrimEnd('\') -ne ([IO.Path]::GetFullPath($Folder)).TrimEnd('\')) {
        New-Item -ItemType Directory -Force $Folder | Out-Null
        & robocopy $asal $Folder /E /NFL /NDL /NJH /NJS /NP /XF PASANG.bat.bak | Out-Null
        if ($LASTEXITCODE -ge 8) { throw "Gagal menyalin ke $Folder (kode $LASTEXITCODE)." }
        Say "  Selesai disalin."
    } else { Say "  Program sudah berada di $Folder." }
    Get-ChildItem $Folder -Recurse -File -ErrorAction SilentlyContinue | Unblock-File -ErrorAction SilentlyContinue   # hilangkan tanda "diunduh dari internet"
    $web = Join-Path $Folder 'biometrik'

    # ---------------------------------------------------------------- 2. PHP
    Langkah 2 'Memeriksa PHP (mesin untuk halaman web)'
    $php = Cari-Php
    if (-not $php) {
        Say '  PHP 8.2 atau lebih baru belum terpasang di komputer ini.' Yellow
        Say '  Kita pasang lewat XAMPP (gratis, dari situs resminya). Caranya:' Yellow
        Say '    1. Browser akan membuka halaman unduhan XAMPP.'
        Say '    2. Klik tombol unduh "XAMPP for Windows" (pilih versi dengan PHP 8.2 atau lebih baru).'
        Say '    3. Jalankan berkas yang terunduh, klik Next terus (pilihan bawaan, lokasi C:\xampp).'
        Say '       Anda TIDAK perlu menyalakan Apache atau MySQL.'
        Say '    4. Setelah selesai, kembali ke jendela ini.'
        if ($TanpaPertanyaan) { throw 'PHP tidak ditemukan. Pasang XAMPP (PHP 8.2+) lalu jalankan lagi.' }
        Start-Process 'https://www.apachefriends.org/download.html'
        while (-not $php) {
            Read-Host '  Setelah XAMPP selesai dipasang, tekan Enter di sini untuk memeriksa lagi (atau tutup jendela ini untuk membatalkan)' | Out-Null
            $php = Cari-Php
            if (-not $php) { Say '  PHP masih belum ditemukan. Pastikan XAMPP selesai dipasang, dan versinya PHP 8.2 atau lebih baru.' Yellow }
        }
    }
    $keluaran = @(& $php -v 2>&1 | ForEach-Object { "$_" })
    Say "  $($keluaran | Select-Object -First 1)" Green
    Say "  Lokasi: $php"
    [IO.File]::WriteAllText((Join-Path $Folder 'php-path.txt'), $php, (New-Object Text.UTF8Encoding($false)))   # dipakai MULAI-ANJUNGAN

    # ---------------------------------------------------------------- 3. Halaman web
    Langkah 3 'Menyiapkan halaman web anjungan'
    Push-Location $web
    try {
        $envFile = Join-Path $web '.env'
        if (-not (Test-Path $envFile)) {
            Copy-Item (Join-Path $web ".env.example") $envFile
            $t = Get-Content $envFile -Raw
            $t = $t -replace '(?m)^APP_ENV=.*$', 'APP_ENV=production' -replace '(?m)^APP_DEBUG=.*$', 'APP_DEBUG=false' -replace '(?m)^APP_URL=.*$', 'APP_URL=http://127.0.0.1:8000'
            [IO.File]::WriteAllText($envFile, $t, (New-Object Text.UTF8Encoding($false)))
            & $php artisan key:generate --force | Out-Null
            if ($LASTEXITCODE -ne 0) { throw 'Gagal membuat kunci aplikasi (artisan key:generate).' }
            Say '  .env dibuat.'
        } else { Say '  .env sudah ada, dipertahankan.' }
        $db = Join-Path $web 'database\database.sqlite'
        if (-not (Test-Path $db)) { New-Item -ItemType File -Force $db | Out-Null }
        foreach ($d in 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache') {
            New-Item -ItemType Directory -Force (Join-Path $web $d) | Out-Null
        }
        & $php artisan config:clear | Out-Null
        & $php artisan migrate --force | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'Gagal menyiapkan database (artisan migrate).' }
        Say '  Database siap.' Green
    } finally { Pop-Location }

    # ---------------------------------------------------------------- 4. Program verifikasi
    Langkah 4 'Memasang program verifikasi (JEC Biometrik)'
    if ($Coba) {
        Say '  (mode uji: dilewati)' Yellow
        New-Item -ItemType Directory -Force $ProgramFolder | Out-Null
        $cfgSumber = Join-Path $Folder 'jec-biometrik\rilis\config.example.json'
        if (-not (Test-Path (Join-Path $ProgramFolder 'config.json'))) { Copy-Item $cfgSumber (Join-Path $ProgramFolder 'config.json') }
    } else {
        & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $Folder 'jec-biometrik\pasang-autostart.ps1') -Target $ProgramFolder -SudahUpdate -Senyap
        if ($LASTEXITCODE -ne 0) { throw 'Pemasangan program verifikasi gagal. Lihat pesan di atas.' }
    }
    $cfgPath = Join-Path $ProgramFolder 'config.json'
    if (-not (Test-Path $cfgPath)) { throw "config.json tidak ditemukan di $ProgramFolder." }

    # ---------------------------------------------------------------- 5. Akun dan lokasi aplikasi
    Langkah 5 'Mengisi lokasi aplikasi dan akun BPJS'
    $teks = [IO.File]::ReadAllText($cfgPath)
    $cfg = $teks | ConvertFrom-Json
    $sudahAda = -not [string]::IsNullOrWhiteSpace($cfg.username) -and -not [string]::IsNullOrWhiteSpace($cfg.password)
    $isi = $true
    if ($sudahAda -and -not $TanpaPertanyaan) {
        Say '  Akun sudah terisi dari pemasangan sebelumnya.'
        $isi = TanyaYa '  Ganti lokasi aplikasi dan akun?' $false
    }
    if ($isi) {
        $fr = Cari-Aplikasi 'Frista' @('C:\autobiometric\frista\frista.exe', 'C:\Frista\frista.exe') 'frista.exe' $Frista
        $fg = Cari-Aplikasi 'Aplikasi Sidik Jari' @("${env:ProgramFiles(x86)}\BPJS Kesehatan\Aplikasi Sidik Jari BPJS Kesehatan\After.exe", "$env:ProgramFiles\BPJS Kesehatan\Aplikasi Sidik Jari BPJS Kesehatan\After.exe") 'After.exe' $Finger
        if ($fr) { $teks = Set-NilaiJson $teks 'frista_path' $fr }
        if ($fg) { $teks = Set-NilaiJson $teks 'finger_path' $fg }
        if ($Username) { $user = $Username }
        elseif ($TanpaPertanyaan) { $user = $null }
        else { Say ''; Say '  Masukkan akun BPJS yang dipakai untuk login di Frista dan aplikasi sidik jari.'; $user = Tanya '  Username BPJS' }
        if ($Password) { $pass = $Password }
        elseif ($TanpaPertanyaan) { $pass = $null }
        else {
            $ss = Read-Host '  Password BPJS (tidak tampil saat diketik)' -AsSecureString
            $b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($ss)
            try { $pass = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }
        }
        if ($user) { $teks = Set-NilaiJson $teks 'username' $user }
        if ($pass) { $teks = Set-NilaiJson $teks 'password' $pass }
        [IO.File]::WriteAllText($cfgPath, $teks, (New-Object Text.UTF8Encoding($false)))
        $cek = Get-Content $cfgPath -Raw | ConvertFrom-Json          # pastikan berkasnya masih JSON yang sah
        Say '  config.json disimpan (password tidak ditampilkan).' Green
        if (-not $cek.username -or -not $cek.password) { Say '  Peringatan: username atau password masih kosong. Isi dengan Notepad di ' Yellow; Say "  $cfgPath" Yellow }
    }

    # ---------------------------------------------------------------- 6. Menyalakan
    Langkah 6 'Menyalakan anjungan'
    if ($Coba) {
        Say '  (mode uji: tidak menyalakan program, ikon, atau tugas terjadwal)' Yellow
    } else {
        Start-ScheduledTask -TaskName 'JEC Biometrik' -ErrorAction SilentlyContinue
        $ok = $false
        foreach ($i in 1..15) { try { $ok = (Invoke-RestMethod 'http://127.0.0.1:5000/health' -TimeoutSec 2).ok } catch { Start-Sleep 1 }; if ($ok) { break } }
        if ($ok) { Say '  Program verifikasi berjalan.' Green } else { Say '  Program verifikasi belum menjawab. Periksa C:\JEC\biometrik\jec-biometrik.log.' Yellow }

        if ($TanpaIkon) {
            Say '  (ikon dibuat oleh installer)' Gray
        } else {
            $ws = New-Object -ComObject WScript.Shell
            function Buat-Ikon($lokasi, $nama, $target, $argumen, $ket) {
                $l = $ws.CreateShortcut((Join-Path $lokasi "$nama.lnk"))
                $l.TargetPath = $target; $l.Arguments = $argumen; $l.WorkingDirectory = $Folder; $l.Description = $ket
                $l.WindowStyle = 7; $l.Save()
            }
            $desktop = [Environment]::GetFolderPath('Desktop')
            Buat-Ikon $desktop 'Anjungan JEC (layar penuh)' (Join-Path $Folder 'MULAI-ANJUNGAN-LAYAR-PENUH.bat') '' 'Menyalakan anjungan layar penuh. Keluar dengan Alt+F4.'
            Buat-Ikon $desktop 'Anjungan JEC (uji coba)' (Join-Path $Folder 'MULAI-ANJUNGAN.bat') '' 'Menyalakan anjungan di jendela biasa.'
            Buat-Ikon $desktop 'Matikan server Anjungan JEC' (Join-Path $Folder 'BERHENTI-ANJUNGAN.bat') '' 'Mematikan server web anjungan.'
            Say '  Ikon dibuat di desktop.' Green
            if (TanyaYa '  Nyalakan anjungan otomatis setiap komputer dihidupkan?') {
                Buat-Ikon ([Environment]::GetFolderPath('Startup')) 'Anjungan JEC' (Join-Path $Folder 'MULAI-ANJUNGAN-LAYAR-PENUH.bat') '' 'Anjungan JEC menyala otomatis.'
                Say '  Anjungan akan menyala sendiri saat komputer dihidupkan.' Green
            }
        }
    }

    Say ''; Say '=========================================================' Green
    Say '  SELESAI. Pemasangan berhasil.' Green
    Say '=========================================================' Green
    Say '  Untuk memakai: klik dua kali ikon "Anjungan JEC (layar penuh)" di desktop.'
    Say '  Keluar dari layar penuh: tekan Alt + F4.'
    if (-not $Coba -and -not $TanpaPertanyaan) {
        Say ''
        if (TanyaYa 'Nyalakan anjungan sekarang?') {
            Start-Process (Join-Path $Folder 'MULAI-ANJUNGAN-LAYAR-PENUH.bat') -WorkingDirectory $Folder
        }
    }
}
catch { Keluar $_.Exception.Message }
if (-not $TanpaPertanyaan) { Say ''; Read-Host 'Tekan Enter untuk menutup' | Out-Null }
