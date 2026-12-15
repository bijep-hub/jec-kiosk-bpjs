@echo off
REM Membuat jec-biometrik.exe (satu file). Jalankan dari folder ini.
setlocal
cd /d "%~dp0"

if not exist .venv (
    echo [1/3] Membuat lingkungan Python...
    py -3.11 -m venv .venv || python -m venv .venv || goto :err
)
echo [2/3] Memasang paket...
.venv\Scripts\python -m pip install -q --upgrade pip
.venv\Scripts\python -m pip install -q -r requirements.txt || goto :err

echo [3/3] Membangun .exe...
.venv\Scripts\python -m PyInstaller --noconfirm --clean --onefile --name jec-biometrik ^
    --collect-all autoit app.py || goto :err

if not exist dist\config.json copy config.example.json dist\config.json >nul
echo.
echo Selesai: dist\jec-biometrik.exe  (isi dist\config.json sebelum dijalankan)
exit /b 0

:err
echo Gagal. Periksa pesan di atas.
exit /b 1
