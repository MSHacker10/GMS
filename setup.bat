@echo off
echo ========================================
echo Gas Cylinder Management System Setup
echo ========================================
echo.

REM Step 1: Copy files to XAMPP
echo [1/3] Copying files to XAMPP...
xcopy "%~dp0*" "C:\xampp\htdocs\gas-cylinder\" /E /I /Y /EXCLUDE:%~dp0exclude.txt
if errorlevel 1 (
    echo ERROR: Failed to copy files. Make sure XAMPP is installed at C:\xampp\
    pause
    exit /b 1
)
echo Files copied successfully!
echo.

REM Step 2: Open phpMyAdmin
echo [2/3] Opening phpMyAdmin in browser...
start http://localhost/phpmyadmin
echo.
echo MANUAL STEP REQUIRED:
echo 1. In phpMyAdmin, click "New" to create database
echo 2. Database name: gas_cylinder_db
echo 3. Click "Create"
echo 4. Click "Import" tab
echo 5. Choose file: C:\xampp\htdocs\gas-cylinder\database_schema.sql
echo 6. Click "Go" button
echo.
pause

REM Step 3: Open application
echo [3/3] Opening application...
start http://localhost/gas-cylinder/
echo.
echo ========================================
echo Setup Complete!
echo ========================================
echo.
echo Login credentials:
echo Username: admin
echo Password: admin123
echo.
echo Application URL: http://localhost/gas-cylinder/
echo.
pause
