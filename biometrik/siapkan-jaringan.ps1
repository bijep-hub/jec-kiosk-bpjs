# Menyiapkan server anjungan agar bisa dibuka dari komputer lain di jaringan:
#   1. Membuka port 8000 di Windows Firewall.
#   2. Memasang Apache (XAMPP) sebagai layanan Windows yang jalan otomatis saat komputer menyala.
# Jalankan lewat siapkan-jaringan.bat (klik dua kali). Aman dijalankan ulang.
$ErrorActionPreference = "Stop"
$Port = 8000
$RuleName = "Anjungan JEC (Apache $Port)"
$Httpd = "C:\xampp\apache\bin\httpd.exe"

$admin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
         ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $admin) {
    Start-Process powershell -Verb RunAs -ArgumentList @("-NoProfile", "-ExecutionPolicy", "Bypass", "-File", "`"$PSCommandPath`"")
    exit
}

try {
    # 1. Firewall (hanya jaringan lokal, bukan internet)
    if (-not (Get-NetFirewallRule -DisplayName $RuleName -ErrorAction SilentlyContinue)) {
        New-NetFirewallRule -DisplayName $RuleName -Direction Inbound -Protocol TCP -LocalPort $Port `
            -Action Allow -Profile Any -RemoteAddress LocalSubnet | Out-Null
        Write-Host "Firewall: port $Port dibuka untuk jaringan lokal." -ForegroundColor Green
    } else {
        Write-Host "Firewall: aturan sudah ada."
    }

    # 2. Apache sebagai layanan
    if (-not (Test-Path $Httpd)) { throw "Apache XAMPP tidak ditemukan di $Httpd" }
    Get-Process httpd -ErrorAction SilentlyContinue | Stop-Process -Force   # hentikan Apache yang dijalankan manual
    $svc = Get-Service -Name "Apache2.4" -ErrorAction SilentlyContinue
    if (-not $svc) {
        & $Httpd -k install | Out-Null
        $svc = Get-Service -Name "Apache2.4"
        Write-Host "Layanan Apache2.4 dipasang." -ForegroundColor Green
    }
    Set-Service -Name "Apache2.4" -StartupType Automatic
    if ($svc.Status -ne "Running") { Start-Service "Apache2.4" }
    Write-Host "Apache berjalan sebagai layanan (otomatis saat komputer menyala)." -ForegroundColor Green

    $ip = (Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notmatch '^(127|169\.254)\.' -and $_.PrefixOrigin -ne 'WellKnown' } | Select-Object -First 1).IPAddress
    Write-Host ""
    Write-Host "Alamat untuk komputer lain:  http://${ip}:$Port/biometrik" -ForegroundColor Cyan
}
catch {
    Write-Host ""
    Write-Host "GAGAL: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""
Read-Host "Tekan Enter untuk menutup"
