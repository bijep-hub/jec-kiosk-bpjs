# Uji akun asli: membuka Frista (atau aplikasi sidik jari), login sekali dengan akun di config.json,
# lalu melaporkan hasilnya. Tidak menampilkan username/password.
# Pemakaian:  .\uji-akun.ps1            (Frista)
#             .\uji-akun.ps1 -App finger
param(
    [ValidateSet('frista', 'finger')] [string] $App = 'frista',
    [int] $Port = 5000
)
$ErrorActionPreference = 'Stop'
Write-Host ""
Write-Host "Uji akun: $App" -ForegroundColor Cyan
Write-Host "Aplikasi akan terbuka dan login otomatis (sekitar 10-30 detik)."
Write-Host "JANGAN menyentuh keyboard atau mouse sampai hasilnya muncul." -ForegroundColor Yellow
Write-Host "Ini hanya SATU kali percobaan login, jadi aman dari risiko akun terkunci karena salah berulang." -ForegroundColor DarkGray
Write-Host ""
try {
    $r = Invoke-RestMethod -Uri "http://127.0.0.1:$Port/uji_login?app=$App" -TimeoutSec 120
    if ($r.ok) { Write-Host "BERHASIL: $($r.message)" -ForegroundColor Green }
    else       { Write-Host "GAGAL: $($r.message)" -ForegroundColor Red }
} catch {
    $code = $null
    if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode }
    if ($code -eq 404) {
        Write-Host "GAGAL: program yang berjalan masih versi lama (belum ada fitur uji). Jalankan pasang-autostart.bat dulu." -ForegroundColor Red
    } elseif ($code) {
        $body = ''
        try { $sr = New-Object IO.StreamReader($_.Exception.Response.GetResponseStream()); $body = $sr.ReadToEnd() } catch {}
        Write-Host "GAGAL (HTTP $code): $body" -ForegroundColor Red
    } else {
        Write-Host "GAGAL: JEC Biometrik tidak berjalan di port $Port. Jalankan dulu (Start-ScheduledTask -TaskName 'JEC Biometrik')." -ForegroundColor Red
    }
}
Write-Host ""
