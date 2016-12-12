@echo off
chcp 65001 >nul
title WAYGO
cd /d "%~dp0"
echo ============================================
echo   WAYGO - تشغيل المشروع
echo ============================================
echo.

where php >nul 2>nul
if errorlevel 1 (
  echo [X] PHP مش موجود في الـ PATH. ثبّت PHP 8.2 أو أحدث وضيفه للـ PATH.
  pause
  exit /b 1
)

if not exist vendor (
  echo [1/6] تثبيت مكتبات composer...
  call composer install --no-interaction
  if errorlevel 1 (
    echo [X] composer install فشل. اتأكد إن composer متثبت.
    pause
    exit /b 1
  )
) else (
  echo [1/6] مجلد vendor موجود.
)

if not exist .env (
  echo [2/6] انشاء ملف .env من .env.example ...
  copy /y .env.example .env >nul
  php artisan key:generate --force
) else (
  echo [2/6] ملف .env موجود.
)

echo [3/6] تنظيف الكاش...
php artisan config:clear
php artisan view:clear
php artisan route:clear

echo [4/6] تحديث قاعدة البيانات...
php artisan migrate --force
if errorlevel 1 (
  echo [X] migrate فشل. راجع بيانات قاعدة البيانات في .env
  pause
  exit /b 1
)

echo [5/6] تجهيز حسابات الديمو...
php waygo-reset-demo.php

echo [6/6] تشغيل السيرفر على http://127.0.0.1:8000
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
pause
