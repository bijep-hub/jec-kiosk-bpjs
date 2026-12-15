@echo off
REM Klik dua kali: buka firewall port 8000 dan pasang Apache sebagai layanan otomatis.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0siapkan-jaringan.ps1"
