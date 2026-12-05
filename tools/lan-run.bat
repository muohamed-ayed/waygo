@echo off
REM WAYGO on a LAN through XAMPP: prints the address to open on a phone.
setlocal enabledelayedexpansion
echo.
echo  WAYGO - LAN address
echo  -------------------
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
  set IP=%%a
  set IP=!IP:~1!
  echo   http://!IP!/waygo/public
)
echo.
echo  Open one of the addresses above on a phone on the same Wi-Fi.
echo  Apache and MySQL must be running in the XAMPP control panel.
echo.
pause
