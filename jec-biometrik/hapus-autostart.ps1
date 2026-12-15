# Menghapus tugas otomatis "JEC Biometrik". File program di folder tujuan tidak dihapus.
$ErrorActionPreference = "Stop"
$TaskName = "JEC Biometrik"

$admin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
         ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $admin) {
    Start-Process powershell -Verb RunAs -ArgumentList @("-NoProfile", "-ExecutionPolicy", "Bypass", "-File", "`"$PSCommandPath`"")
    exit
}

try {
    if (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue) {
        Stop-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
        Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
        Write-Host "Tugas '$TaskName' dihapus." -ForegroundColor Green
    } else {
        Write-Host "Tugas '$TaskName' tidak ditemukan."
    }
    Get-Process jec-biometrik -ErrorAction SilentlyContinue | Stop-Process -Force
}
catch {
    Write-Host "GAGAL: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""
Read-Host "Tekan Enter untuk menutup"
