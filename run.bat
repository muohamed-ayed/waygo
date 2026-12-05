@echo off
cd /d "%~dp0"
if not exist "vendor" ( echo Installing PHP packages... & call composer install --no-interaction )
if not exist ".env" ( copy ".env.example" ".env" >nul & echo .env created from .env.example - set your database lines, then run again. & notepad .env & exit /b )
php artisan waygo:setup
echo Starting WAYGO on http://127.0.0.1:8000 ...
php artisan serve
