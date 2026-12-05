@echo off
REM WAYGO with the PHP built in server, reachable from a phone on the same Wi-Fi.
setlocal enabledelayedexpansion
cd /d "%~dp0.."
echo.
echo  WAYGO - starting on port 8000, reachable from the LAN
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
  set IP=%%a
  set IP=!IP:~1!
  echo   http://!IP!:8000
)
echo.
php artisan serve --host=0.0.0.0 --port=8000
