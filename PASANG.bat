@echo off
chcp 65001 >nul
title Pemasang Anjungan JEC
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0PASANG.ps1" %*
