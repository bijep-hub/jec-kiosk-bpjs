# MULAI-ANJUNGAN: satu klik menyalakan semuanya dan membuka halaman anjungan di browser.
#   1. Program verifikasi (JEC Biometrik) bila belum berjalan.
#   2. Server web anjungan (Laravel) bila belum berjalan.
#   3. Browser, diarahkan ke halaman anjungan.
#
# Pemakaian:
#   .\MULAI-ANJUNGAN.ps1             satu komputer (halaman hanya bisa dibuka dari komputer ini)
#   .\MULAI-ANJUNGAN.ps1 -Kiosk      browser layar penuh tanpa bilah alamat (keluar: Alt+F4)
#   .\MULAI-ANJUNGAN.ps1 -Lan        server juga bisa dibuka dari komputer lain di jaringan
#   .\MULAI-ANJUNGAN.ps1 -Berhenti   matikan server web anjungan
param(
    [int]    $Port = 8000,
    [switch] $Kiosk,
    [switch] $Lan,
    [switch] $Berhenti,
    [switch] $TanpaBrowser,
    [switch] $TanpaVerifikasi
)
$ErrorActionPreference = 'Stop'
$web  = Join-Path $PSScriptRoot 'biometrik'
$url  = "http://127.0.0.1:$Port/biometrik"

function Test-Port([int] $p) {
    [bool](Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue)
}
function Say($t, $c = 'Gray') { Write-Host $t -ForegroundColor $c }

# --- Berhenti: hanya mematikan server web yang dijalankan skrip ini (proses php di port tsb)
if ($Berhenti) {
    $own = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue |
           Select-Object -ExpandProperty OwningProcess -Unique
    $n = 0
    foreach ($id in $own) {
        $proc = Get-Process -Id $id -ErrorAction SilentlyContinue
        if ($proc -and $proc.ProcessName -like 'php*') { Stop-Process -Id $id -Force; $n++ }
    }
    if ($n) { Say "Server web anjungan (port $Port) dimatikan." Green } else { Say "Tidak ada server php di port $Port." Yellow }
    return
}

# --- Cari PHP
$php = Join-Path $PSScriptRoot 'php\php.exe'                       # PHP bawaan paket pasang
if (-not (Test-Path $php)) {                                          # lokasi yang dicatat PASANG.ps1
    $catat = Join-Path $PSScriptRoot 'php-path.txt'
    $php = if (Test-Path $catat) { (Get-Content $catat -Raw).Trim() } else { $null }
}
if (-not $php -or -not (Test-Path $php)) { $php = (Get-Command php -ErrorAction SilentlyContinue).Source }
if (-not $php -and (Test-Path 'C:\xampp\php\php.exe')) { $php = 'C:\xampp\php\php.exe' }
if (-not $php) { throw "PHP tidak ditemukan. Jalankan PASANG.bat (paket pasang), atau pasang XAMPP (C:\xampp)." }
if (-not (Test-Path (Join-Path $web 'artisan'))) { throw "Folder web tidak ditemukan: $web" }
if (-not (Test-Path (Join-Path $web '.env')))    { throw "File .env belum ada di $web. Jalankan PASANG.bat, atau lihat docs\PANDUAN.md bagian A2-A3." }

Say ""
Say "JEC Anjungan Pendaftaran Mandiri" Cyan

# --- 1. Program verifikasi (port 5000)
if (-not $TanpaVerifikasi) {
    if (Test-Port 5000) {
        Say "  [1/3] Program verifikasi: sudah berjalan"
    } else {
        $task = Get-ScheduledTask -TaskName 'JEC Biometrik' -ErrorAction SilentlyContinue
        $exe  = @('C:\JEC\biometrik\jec-biometrik.exe',
                  (Join-Path $PSScriptRoot 'jec-biometrik\dist\jec-biometrik.exe'),
                  (Join-Path $PSScriptRoot 'jec-biometrik\rilis\jec-biometrik.exe')) | Where-Object { Test-Path $_ } | Select-Object -First 1
        if ($task)     { Start-ScheduledTask -TaskName 'JEC Biometrik'; Say "  [1/3] Program verifikasi: dinyalakan (tugas terjadwal)" }
        elseif ($exe)  { Start-Process $exe -WorkingDirectory (Split-Path $exe); Say "  [1/3] Program verifikasi: dinyalakan ($exe)" }
        else           { Say "  [1/3] Program verifikasi: TIDAK DITEMUKAN. Jalankan jec-biometrik\pasang-autostart.bat" Yellow }
    }
} else { Say "  [1/3] Program verifikasi: dilewati" }

# --- 2. Server web
# Panggil "php -S" langsung (bukan "artisan serve"): artisan serve menjalankan proses PHP
# di dalam proses PHP lagi (lewat Symfony Process), dan lapisan tambahan itu bisa gagal
# bind soket (pesan "Failed to listen ... reason: ?") saat dipanggil tersembunyi
# (-WindowStyle Hidden) di sebagian komputer. Panggilan langsung ini berperilaku sama
# persis dengan artisan serve (lihat ServeCommand::serverCommand() di Laravel).
$serverRouter = Join-Path $web 'server.php'
if (-not (Test-Path $serverRouter)) {
    $serverRouter = Join-Path $web 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
}
function Nyalakan-ServerWeb {
    $bind = if ($Lan) { '0.0.0.0' } else { '127.0.0.1' }
    Start-Process $php -ArgumentList @('-S', "${bind}:${Port}", $serverRouter) `
        -WorkingDirectory (Join-Path $web 'public') -WindowStyle Hidden
}
function Tunggu-Halaman {
    $ok = $false
    for ($i = 0; $i -lt 40 -and -not $ok; $i++) {
        try { $ok = (Invoke-WebRequest $url -UseBasicParsing -TimeoutSec 3).StatusCode -eq 200 } catch { Start-Sleep -Milliseconds 500 }
    }
    return $ok
}

$ok = $false
if (Test-Port $Port) {
    Say "  [2/3] Server web: sudah berjalan di port $Port"
    $ok = Tunggu-Halaman
} else {
    Nyalakan-ServerWeb
    Say "  [2/3] Server web: dinyalakan (port $Port$(if ($Lan) { ', terbuka untuk jaringan' }))"
    $ok = Tunggu-Halaman
    if (-not $ok) {
        # Percobaan sekali lagi bila gagal (mis. sempat tabrakan sesaat saat menyala), supaya
        # tidak perlu campur tangan IT untuk kendala yang sifatnya sementara.
        Say "  [2/3] Belum menjawab, mencoba sekali lagi..." Yellow
        Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue |
            Select-Object -ExpandProperty OwningProcess -Unique |
            ForEach-Object { Get-Process -Id $_ -ErrorAction SilentlyContinue } |
            Where-Object { $_.ProcessName -like 'php*' } |
            Stop-Process -Force -ErrorAction SilentlyContinue
        Start-Sleep -Seconds 1
        Nyalakan-ServerWeb
        $ok = Tunggu-Halaman
    }
}
if (-not $ok) { throw "Halaman anjungan belum bisa dibuka di $url. Periksa storage\logs\laravel.log." }

# --- 3. Browser
if ($TanpaBrowser) { Say "  [3/3] Browser: dilewati"; Say "  Alamat: $url" Green; return }
$edge   = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
$chrome = @("$env:ProgramFiles\Google\Chrome\Application\chrome.exe", "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
$browser = if ($edge) { $edge } else { $chrome }
if ($Kiosk -and $browser) {
    $ba = if ($edge) { @('--kiosk', $url, '--edge-kiosk-type=fullscreen', '--no-first-run') }
            else       { @('--kiosk', $url, '--no-first-run') }
    Start-Process $browser -ArgumentList $ba
    Say "  [3/3] Browser: layar penuh (keluar dengan Alt+F4)"
} else {
    Start-Process $url
    Say "  [3/3] Browser: dibuka"
}
Say "  Alamat: $url" Green
Say ""
