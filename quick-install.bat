@echo off
REM Quick M-Pesa Fuliza Integration Installer
REM Skips composer package for faster installation

echo.
echo ============================================================
echo    M-Pesa Fuliza QUICK Installer
echo    (Composer package installation skipped)
echo ============================================================
echo.

php --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP is not found in your PATH
    pause
    exit /b 1
)

echo Running quick installation...
echo.
php quick-install.php

if errorlevel 1 (
    echo.
    echo ============================================================
    echo    Installation Failed!
    echo ============================================================
    echo.
) else (
    echo.
    echo ============================================================
    echo    Quick Installation Complete!
    echo ============================================================
    echo.
    echo IMPORTANT: Run this command next:
    echo   composer require iankumu/mpesa:^1.3.6
    echo.
)

pause
