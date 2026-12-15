@echo off
chcp 65001 >nul
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0MULAI-ANJUNGAN.ps1" -Berhenti
pause
