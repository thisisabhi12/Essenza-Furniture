@echo off
title Essenza Furniture - Local Server
echo ====================================================
echo    Starting Essenza Furniture Local Dev Server
echo ====================================================
echo.
echo [1/2] Checking prerequisites:
echo   - Ensure MySQL is active (XAMPP / Laragon / MySQL Service).
echo   - Target Database: essenza_db
echo.
echo [2/2] Launching server on http://localhost:8000 ...
echo Press Ctrl+C in this window anytime to stop the server.
echo.
start http://localhost:8000
php -S localhost:8000
pause
