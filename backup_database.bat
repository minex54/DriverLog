@echo off
echo ========================================
echo Alliance Insurance Driver Tracking System
echo Database Backup Script
echo ========================================
echo.

REM Set variables
set MYSQL_PATH=C:\xampp\mysql\bin
set BACKUP_DIR=%~dp0backups
set DATE_TIME=%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set DATE_TIME=%DATE_TIME: =0%
set BACKUP_FILE=driver_tracking_backup_%DATE_TIME%.sql

echo Creating backup directory...
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

echo.
echo Backing up database to: %BACKUP_FILE%
echo.

REM Change to MySQL bin directory
cd /d "%MYSQL_PATH%"

REM Create database backup
echo Running mysqldump...
mysqldump -u root -p --single-transaction --routines --triggers driver_tracking > "%BACKUP_DIR%\%BACKUP_FILE%"

if %errorlevel% equ 0 (
    echo.
    echo ========================================
    echo SUCCESS: Database backup completed!
    echo ========================================
    echo.
    echo Backup saved to: %BACKUP_DIR%\%BACKUP_FILE%
    echo.
    echo File size:
    dir "%BACKUP_DIR%\%BACKUP_FILE%" | find "%BACKUP_FILE%"
    echo.
    echo You can now copy this file to your new machine.
    echo.
) else (
    echo.
    echo ========================================
    echo ERROR: Database backup failed!
    echo ========================================
    echo.
    echo Please check:
    echo 1. MySQL service is running in XAMPP
    echo 2. Database 'driver_tracking' exists
    echo 3. You have the correct MySQL password
    echo.
)

echo Press any key to exit...
pause >nul
