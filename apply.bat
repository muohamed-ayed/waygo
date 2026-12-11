@echo off
setlocal
where php >nul 2>&1
if errorlevel 1 (
  echo PHP is not on PATH. Install PHP 8.2+ or run: "C:\path\to\php.exe" "%~dp0apply.php"
  pause
  exit /b 1
)
php "%~dp0apply.php" %*
if errorlevel 1 pause
exit /b %errorlevel%
