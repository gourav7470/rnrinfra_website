@echo off
title RNR Infra - Laravel + MySQL Launcher
color 0B
echo ===================================================
echo   Starting RNR Infra (Laravel 12 + MySQL Server)
echo ===================================================
echo.

REM 1. Check if MySQL port 3306 is already listening
netstat -ano | findstr ":3306 " | findstr "LISTENING" >nul
if errorlevel 1 (
    echo [1/3] Starting AMPPS MySQL Server...
    start "RNR MySQL (Keep Open)" /min "C:\Program Files\Ampps\mysql\bin\mysqld.exe" --defaults-file="C:\Program Files\Ampps\mysql\my.ini" --console
    
    REM Wait up to 15 seconds for MySQL cold start
    for /l %%i in (1,1,15) do (
        timeout /t 1 /nobreak >nul
        netstat -ano | findstr ":3306 " | findstr "LISTENING" >nul && goto mysql_ready
    )

    color 0C
    echo.
    echo [ERROR] MySQL could not start on port 3306!
    echo Reason: Windows requires Administrator permission to write to
    echo         C:\Program Files\Ampps\mysql\data\ibdata1
    echo.
    echo FIX: Close this window, then RIGHT-CLICK "START_RNR_WEBSITE.bat"
    echo      and choose "Run as administrator"
    echo      ^(OR open the AMPPS app and turn ON MySQL first^).
    echo.
    pause
    exit /b 1
)
:mysql_ready
echo [1/3] MySQL Server is running on port 3306.

REM 2. Start Laravel on port 8000 using full AMPPS PHP path
cd /d D:\rnrinfra-laravel
"C:\Program Files\Ampps\php\php.exe" artisan view:clear >nul 2>&1
netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul
if errorlevel 1 (
    echo [2/3] Starting Laravel Server on http://127.0.0.1:8000 ...
    start "RNR Laravel Server (DO NOT CLOSE)" /D "D:\rnrinfra-laravel" cmd /k ""C:\Program Files\Ampps\php\php.exe" -d zend_extension="C:\Program Files\Ampps\php\ext\php_opcache.dll" -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.revalidate_freq=2 -S 127.0.0.1:8000 -t D:\rnrinfra-laravel\public D:\rnrinfra-laravel\server.php"
    
    REM Wait cleanly until port 8000 is listening (up to 15 seconds)
    for /l %%i in (1,1,15) do (
        timeout /t 1 /nobreak >nul
        netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul && goto server_ready
    )
) else (
    echo [2/3] Laravel Server is already running on port 8000.
)

:server_ready
echo [3/3] Opening Website in browser...
start "" "http://127.0.0.1:8000"
echo.
echo ===================================================
echo   LIVE URLs:
echo   Website : http://127.0.0.1:8000
echo   Admin   : http://127.0.0.1:8000/admin
echo   Login   : admin@rnrinfra.in / RnrAdmin@2026
echo ===================================================
echo.
echo Note: Keep the "RNR Laravel Server" black window open while browsing.
pause
