@echo off
REM M-Pesa Fuliza Integration Installer for Windows
REM Run this batch file to install the package

echo.
echo ============================================================
echo    M-Pesa Fuliza Integration Installer
echo    UltimatePOS Enhancement Package v1.0.0
echo ============================================================
echo.

REM Check if PHP is available
php --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP is not found in your PATH
    echo Please ensure PHP is installed and added to system PATH
    pause
    exit /b 1
)

REM Run the installer
echo Starting installation...
echo.
php install-mpesa-fuliza.php

echo.
if errorlevel 1 (
    echo.
    echo ============================================================
    echo    Installation Failed!
    echo    Check the error messages above
    echo ============================================================
    echo.
) else (
    echo.
    echo ============================================================
    echo    Installation Completed Successfully!
    echo ============================================================
    echo.
    echo Next Steps:
    echo 1. Update .env with your M-Pesa credentials
    echo 2. Test in sandbox environment
    echo 3. Verify callback URL is publicly accessible
    echo.
)

pause
