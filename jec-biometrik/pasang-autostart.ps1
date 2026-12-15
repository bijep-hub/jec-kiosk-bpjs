# Memasang JEC Biometrik supaya jalan otomatis saat pengguna login ke Windows.
#   1. Menyalin jec-biometrik.exe (dan config.json bila belum ada) ke folder tujuan.
#   2. Mendaftarkan tugas "JEC Biometrik" di Task Scheduler (hak administrator, saat login).
# Jalankan lewat pasang-autostart.bat (klik dua kali). Aman dijalankan ulang untuk memperbarui.
param([string]$Target = "C:\JEC\biometrik")

$ErrorActionPreference = "Stop"
$TaskName = "JEC Biometrik"

function Test-Admin {
    ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

# Meminta izin administrator (satu kali jendela UAC).
if (-not (Test-Admin)) {
    Start-Process powershell -Verb RunAs -ArgumentList @(
        "-NoProfile", "-ExecutionPolicy", "Bypass", "-File", "`"$PSCommandPath`"", "-Target", "`"$Target`"")
    exit
}

try {
    $src = Join-Path $PSScriptRoot "dist"
    $exeSrc = Join-Path $src "jec-biometrik.exe"
    if (-not (Test-Path $exeSrc)) { throw "File tidak ditemukan: $exeSrc. Jalankan build.bat dulu." }

    # Hentikan versi yang sedang berjalan agar file bisa diganti.
    Stop-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    Get-Process jec-biometrik -ErrorAction SilentlyContinue | Stop-Process -Force
    Start-Sleep -Milliseconds 500

    New-Item -ItemType Directory -Force $Target | Out-Null
    Copy-Item $exeSrc (Join-Path $Target "jec-biometrik.exe") -Force
    $cfgDst = Join-Path $Target "config.json"
    if (-not (Test-Path $cfgDst)) {
        Copy-Item (Join-Path $src "config.json") $cfgDst
        Write-Host "config.json baru disalin (masih kosong): $cfgDst"
    } else {
        Write-Host "config.json sudah ada, tidak ditimpa."
    }

    $exe = Join-Path $Target "jec-biometrik.exe"
    $user = "$env:USERDOMAIN\$env:USERNAME"

    $action = New-ScheduledTaskAction -Execute $exe -WorkingDirectory $Target
    $trigger = New-ScheduledTaskTrigger -AtLogOn -User $user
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
Read-Host "Tekan Enter untuk menutup"
