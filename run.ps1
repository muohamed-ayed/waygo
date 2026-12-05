# WAYGO - one command to run everything (Windows PowerShell)
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot
if (-not (Test-Path ".\vendor")) { Write-Host "Installing PHP packages..." -ForegroundColor Cyan; composer install --no-interaction }
if (-not (Test-Path ".\.env")) { Copy-Item ".env.example" ".env"; Write-Host ".env created from .env.example - set your database lines, then run again." -ForegroundColor Yellow; notepad .env; exit }
php artisan waygo:setup
Write-Host "Starting WAYGO on http://127.0.0.1:8000 ..." -ForegroundColor Green
php artisan serve
