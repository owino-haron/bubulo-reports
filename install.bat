@echo off
:: Check if running as Admin
fsutil dirty query %systemdrive% >nul 2>&1
if %errorlevel% neq 0 (
    echo Requesting Administrator privileges...
    powershell -Command "Start-Process -FilePath '%0' -Verb RunAs"
    exit /b
)

cd /d "%~dp0"
echo ======================================================
echo   Adwari Secondary School LMS - Setup Launcher
echo ======================================================
echo.
powershell -NoProfile -ExecutionPolicy Bypass -File "install.ps1"
echo.
echo ======================================================
pause
