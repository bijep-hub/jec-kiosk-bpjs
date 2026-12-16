# Memasang / memperbarui JEC Biometrik supaya jalan otomatis saat pengguna login ke Windows.
#   0. Mengambil pembaruan terbaru dari GitHub (git pull) dan memakai rilis\jec-biometrik.exe.
#   1. Menyalin jec-biometrik.exe (dan config.json bila belum ada) ke folder tujuan.
#   2. Mendaftarkan tugas "JEC Biometrik" di Task Scheduler (hak administrator, saat login).
# Jalankan lewat pasang-autostart.bat (klik dua kali). Aman dijalankan ulang untuk memperbarui:
# config.json yang sudah ada tidak ditimpa.
#   -Coba   hanya mengambil pembaruan dan memeriksa file, tanpa memasang apa pun.
#   -Senyap tidak menunggu Enter di akhir (dipakai oleh PASANG.ps1).
param([string]$Target = "C:\JEC\biometrik", [switch]$SudahUpdate, [switch]$Coba, [switch]$Senyap)

$ErrorActionPreference = "Stop"
$TaskName = "JEC Biometrik"
$Repo = Split-Path $PSScriptRoot -Parent

function Test-Admin {
    ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

# Versi program yang sedang berjalan (dari /health), atau $null bila tidak berjalan.
function Get-VersiJalan {
    try { (Invoke-RestMethod "http://127.0.0.1:5000/health" -TimeoutSec 2).version } catch { $null }
}

# Ambil pembaruan terbaru. Dijalankan sebagai pengguna biasa (sebelum UAC) agar akun GitHub pengguna dipakai.
# Gagal (tanpa internet, bukan folder git) bukan masalah: dipakai file yang ada di komputer.
function Update-Repo {
    Write-Host "Memeriksa pembaruan dari GitHub..." -ForegroundColor Cyan
    if (-not (Test-Path (Join-Path $Repo ".git"))) { Write-Host "  (bukan folder git, dilewati)"; return }
    if (-not (Get-Command git -ErrorAction SilentlyContinue)) { Write-Host "  (git tidak ditemukan, dilewati)"; return }
    # git menulis kabar biasa ke stderr; jangan dianggap galat oleh mode Stop.
    $eap = $ErrorActionPreference; $ErrorActionPreference = "Continue"
    $before = (git -C $Repo rev-parse --short HEAD 2>$null)
    $out = (git -C $Repo pull --ff-only 2>&1 | ForEach-Object { "$_" } | Out-String).Trim()
    $kode = $LASTEXITCODE
    $after = (git -C $Repo rev-parse --short HEAD 2>$null)
    $ErrorActionPreference = $eap
    if ($kode -ne 0) {
        Write-Host "  Gagal mengambil pembaruan, dipakai file yang ada di komputer:" -ForegroundColor Yellow
        Write-Host "  $($out -replace '\r?\n', ' | ')" -ForegroundColor DarkYellow
        return
    }
    if ($before -eq $after) { Write-Host "  Sudah yang terbaru ($after)." }
    else { Write-Host "  Diperbarui: $before -> $after" -ForegroundColor Green }
}

# Pilih sumber exe: rilis\ (hasil unduh) lebih dulu, cadangan dist\ (hasil build.bat). Periksa SHA256 bila ada.
function Get-Sumber {
    $rilis = Join-Path $PSScriptRoot "rilis"
    $dist = Join-Path $PSScriptRoot "dist"
    if (Test-Path (Join-Path $rilis "jec-biometrik.exe")) {
        $exe = Join-Path $rilis "jec-biometrik.exe"
        $cfg = Join-Path $rilis "config.example.json"
        $shaFile = Join-Path $rilis "SHA256.txt"
        if (Test-Path $shaFile) {
            $want = ((Get-Content $shaFile -TotalCount 1) -split '\s+')[0].ToLower()
            $got = (Get-FileHash $exe -Algorithm SHA256).Hash.ToLower()
            if ($want -ne $got) { throw "SHA256 jec-biometrik.exe tidak cocok dengan rilis\SHA256.txt (file rusak atau belum lengkap diunduh)." }
        }
        return @{ Exe = $exe; Cfg = $cfg; Nama = "rilis\ (hash cocok)" }
    }
    if (Test-Path (Join-Path $dist "jec-biometrik.exe")) {
        return @{ Exe = (Join-Path $dist "jec-biometrik.exe"); Cfg = (Join-Path $dist "config.json"); Nama = "dist\ (hasil build)" }
    }
    throw "jec-biometrik.exe tidak ditemukan di rilis\ maupun dist\. Jalankan 'git pull' atau build.bat."
}

# 0. Pembaruan (sebagai pengguna biasa), sebelum meminta hak administrator.
if (-not $SudahUpdate) { Update-Repo }

if ($Coba) {
    $sumber = Get-Sumber
    Write-Host "Sumber    : $($sumber.Nama)  $($sumber.Exe)"
    Write-Host "Versi jalan: $(if (Get-VersiJalan) { Get-VersiJalan } else { '(tidak berjalan)' })"
    exit
}

# Meminta izin administrator (satu kali jendela UAC).
if (-not (Test-Admin)) {
    Start-Process powershell -Verb RunAs -ArgumentList @(
        "-NoProfile", "-ExecutionPolicy", "Bypass", "-File", "`"$PSCommandPath`"", "-Target", "`"$Target`"", "-SudahUpdate")
    exit
}

try {
    $sumber = Get-Sumber
    $exeSrc = $sumber.Exe
    $versiLama = Get-VersiJalan
    Write-Host "Sumber exe : $($sumber.Nama)"

    # Hentikan versi yang sedang berjalan agar file bisa diganti.
    Stop-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    Get-Process jec-biometrik -ErrorAction SilentlyContinue | Stop-Process -Force
    Start-Sleep -Milliseconds 500

    New-Item -ItemType Directory -Force $Target | Out-Null
    Copy-Item $exeSrc (Join-Path $Target "jec-biometrik.exe") -Force
    $cfgDst = Join-Path $Target "config.json"
    if (-not (Test-Path $cfgDst)) {
        Copy-Item $sumber.Cfg $cfgDst
        Write-Host "config.json baru disalin (masih kosong): $cfgDst"
    } else {
        Write-Host "config.json sudah ada, tidak ditimpa."
    }

    $exe = Join-Path $Target "jec-biometrik.exe"
    $user = "$env:USERDOMAIN\$env:USERNAME"

    $action = New-ScheduledTaskAction -Execute $exe -WorkingDirectory $Target
    # Dua pemicu: saat login, dan cek tiap 5 menit. Bila program mati (dihentikan dari luar atau macet),
    # pemeriksaan berikutnya menyalakannya lagi. MultipleInstances=IgnoreNew mencegah ganda saat masih jalan.
    $trigger = @(
        (New-ScheduledTaskTrigger -AtLogOn -User $user),
        (New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 5) -RepetitionDuration (New-TimeSpan -Days 3650))
    )
    $principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Highest
    $settings = New-ScheduledTaskSettingsSet `
        -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries `
        -ExecutionTimeLimit ([TimeSpan]::Zero) `
        -MultipleInstances IgnoreNew `
        -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1)

    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger `
        -Principal $principal -Settings $settings -Force `
        -Description "Menjalankan JEC Biometrik otomatis saat login." | Out-Null

    Write-Host ""
    Write-Host "Terpasang." -ForegroundColor Green
    Write-Host "  Program : $exe"
    Write-Host "  Tugas   : $TaskName (otomatis jalan saat $user login)"

    $cfg = Get-Content $cfgDst -Raw | ConvertFrom-Json
    if ([string]::IsNullOrWhiteSpace($cfg.username) -or [string]::IsNullOrWhiteSpace($cfg.password)) {
        Write-Host ""
        Write-Host "PERLU: isi username dan password di $cfgDst, lalu jalankan:" -ForegroundColor Yellow
        Write-Host "  Start-ScheduledTask -TaskName '$TaskName'   (atau login ulang ke Windows)"
    } else {
        Start-ScheduledTask -TaskName $TaskName
        Write-Host "Program dijalankan sekarang."
        $baru = $null
        foreach ($i in 1..15) { Start-Sleep -Seconds 1; $baru = Get-VersiJalan; if ($baru) { break } }
        $lama = if ($versiLama) { "v$versiLama" } else { "(tidak berjalan)" }
        if ($baru) { Write-Host "  Versi: $lama -> v$baru" -ForegroundColor Green }
        else { Write-Host "  Program belum menjawab di port 5000. Periksa jec-biometrik.log di $Target." -ForegroundColor Yellow }
    }
    # Server web anjungan (Laravel): ikut dinyalakan, dan didaftarkan agar menyala otomatis saat login.
    $mulai = Join-Path $Repo "MULAI-ANJUNGAN.ps1"
    if ((Test-Path $mulai) -and (Test-Path (Join-Path $Repo "biometrik\.env"))) {
        Write-Host ""
        Write-Host "Server web anjungan:" -ForegroundColor Cyan
        $argWeb = "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$mulai`" -TanpaBrowser -TanpaVerifikasi"
        $aksiWeb = New-ScheduledTaskAction -Execute "powershell.exe" -Argument $argWeb -WorkingDirectory $Repo
        Register-ScheduledTask -TaskName "JEC Web Anjungan" -Action $aksiWeb `            -Trigger (New-ScheduledTaskTrigger -AtLogOn -User $user) `            -Principal (New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Highest) `            -Settings (New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit ([TimeSpan]::Zero)) `            -Force -Description "Menyalakan server web anjungan JEC saat login." | Out-Null
        Start-ScheduledTask -TaskName "JEC Web Anjungan"
        $webOk = $false
        foreach ($i in 1..20) { Start-Sleep -Seconds 1; try { $webOk = (Invoke-WebRequest "http://127.0.0.1:8000/biometrik" -UseBasicParsing -TimeoutSec 3).StatusCode -eq 200 } catch {}; if ($webOk) { break } }
        if ($webOk) { Write-Host "  Server web menyala: http://127.0.0.1:8000/biometrik (dan otomatis saat login)" -ForegroundColor Green }
        else { Write-Host "  Server web belum menjawab. Jalankan MULAI-ANJUNGAN.bat untuk melihat pesannya." -ForegroundColor Yellow }
    } else {
        Write-Host ""
        Write-Host "Server web dilewati (MULAI-ANJUNGAN.ps1 atau biometrik\.env tidak ada)." -ForegroundColor DarkYellow
    }
    if (Get-Process autobiometrik -ErrorAction SilentlyContinue) {
        Write-Host ""
        Write-Host "Peringatan: autobiometrik.exe lama masih berjalan dan memakai port 5000. Tutup dulu." -ForegroundColor Yellow
    }
}
catch {
    Write-Host ""
    Write-Host "GAGAL: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""
if (-not $Senyap) { Read-Host "Tekan Enter untuk menutup" }
