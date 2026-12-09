@echo off
title Walton Store Locator - PHP Web Server
color 0B
echo ======================================================================
echo    Walton Sales Outlet Locator - Local ^& Network PHP Server
echo ======================================================================
echo.

set PHP_EXE=C:\xampp\php\php.exe

if exist "%PHP_EXE%" (
    echo [OK] Using PHP at: %PHP_EXE%
    set PHP_CMD="%PHP_EXE%"
) else (
    where php >nul 2>&1
    if %errorlevel% equ 0 (
        echo [OK] Found PHP in system PATH
        set PHP_CMD=php
    ) else (
        echo [ERROR] PHP was not found!
        echo Please ensure XAMPP is installed at C:\xampp or PHP is in PATH.
        pause
        exit /b 1
    )
)

echo.
echo ----------------------------------------------------------------------
echo  SHAREABLE LINKS:
echo    On this computer:       http://localhost:8000
for /f "tokens=4" %%a in ('route print ^| findstr 0.0.0.0 ^| findstr /v "0.0.0.0.*0.0.0.0"') do (
    set LOCAL_IP=%%a
)
if defined LOCAL_IP (
    echo    On your Mobile/Wi-Fi:   http://%LOCAL_IP%:8000
)
echo ----------------------------------------------------------------------
echo.
echo Press Ctrl + C in this window to stop the server anytime.
echo.

rem Launch browser automatically
start "" cmd /c "timeout /t 2 /nobreak >nul && start http://localhost:8000"

rem Bind to 0.0.0.0 so phone/LAN devices on same Wi-Fi can browse!
cd /d "%~dp0"
%PHP_CMD% -S 0.0.0.0:8000
