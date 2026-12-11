@echo off
chcp 65001 >nul
cd /d "%~dp0"
title WAYGO FIX
echo.
echo  ==============================================
echo    WAYGO - FIX SCRIPT
echo  ==============================================
echo.

if not exist "vendor\autoload.php" (
    echo  !! Run this from the project folder: D:\waygo_portall_test
    echo.
    pause
    exit /b 1
)

echo  [1/3] Fixing demo account passwords ...
php fix-waygo.php
if errorlevel 1 goto fail
echo.

echo  [2/3] Clearing caches ...
php artisan optimize:clear >nul 2>&1
echo        done
echo.

echo  [3/3] Checking the homepage images ...
if exist "public\images\hero-map-poster.webp" (
    echo        images OK
) else (
    echo        !! MISSING public\images\hero-map-poster.webp
    echo        !! Extract waygo-public-images.zip into public\ then run me again.
)
echo.

echo  ----------------------------------------------
echo    Login now works with these, all password WayGo!2026 :
echo.
echo      admin@waygo.test      ^(dashboard^)
echo      rider@waygo.test      ^(passenger^)
echo      city@waygo.test       ^(city captain^)
echo      centers@waygo.test    ^(centers station^)
echo      villages@waygo.test   ^(villages station^)
echo      economy@waygo.test / comfort@ / xl@ / scooter@
echo.
echo  ----------------------------------------------
echo    Then:  php artisan serve
echo.
pause
exit /b 0

:fail
echo.
echo  FAILED. Take a photo of this window and send it to me.
pause
exit /b 1
