@echo off
REM ============================================================
REM  Library Management API — Windows setup (XAMPP)
REM  Double-click this file. It tests MySQL, creates the
REM  database, installs dependencies and starts the server.
REM ============================================================
cd /d %~dp0

echo.
echo  [0/5] Checking MySQL (XAMPP)...
echo        Make sure MySQL shows green/Running in the XAMPP Control Panel.
echo        If XAMPP says "Port 3306 in use", another MySQL is running:
echo        stop the "MySQL80" service (services.msc) and try again.
echo.
if exist C:\xampp\mysql\bin\mysql.exe (
    C:\xampp\mysql\bin\mysql --defaults-file="C:\xampp\mysql\bin\my.ini" --connect-timeout=2 -u root -e "SELECT 1;" >nul 2>&1
    if errorlevel 1 (
        echo.
        echo  *** MySQL root login FAILED (Access denied for user 'root') ***
        echo.
        echo  Laravel will fail with the same 1045 error. One of these is true:
        echo    1. Another MySQL (not XAMPP) is using port 3306.
        echo       Stop the "MySQL80" service, then Start MySQL in XAMPP.
        echo       TIP: if the error mentions "caching_sha2_password could
        echo       not be loaded", that PROVES it: the server on port 3306
        echo       is MySQL 8 (Oracle), not XAMPP's MariaDB. Stop MySQL80.
        echo    2. Your MySQL root user HAS a password.
        echo       Put it in .env as DB_PASSWORD=yourpassword
        echo       (or create a user in phpMyAdmin and use it in .env).
        echo    3. MySQL is not running in XAMPP at all.
        echo.
        echo  Test it yourself with:
        echo    C:\xampp\mysql\bin\mysql -u root -e "SELECT 1;"
        echo.
        pause
        exit /b 1
    )
    echo  MySQL root login OK. Creating the database...
    C:\xampp\mysql\bin\mysql --defaults-file="C:\xampp\mysql\bin\my.ini" -u root -e "CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
) else (
    echo  XAMPP mysql.exe not found at C:\xampp\mysql\bin\mysql.exe
    echo  Create the database yourself (phpMyAdmin) and press any key to continue.
    pause
)
echo.
pause

echo.
echo  [1/5] Installing dependencies (composer install)...
call composer install
if errorlevel 1 (
    echo  FAILED. If it says a package "requires php ^8.3", update XAMPP/PHP to 8.3+.
    pause
    exit /b 1
)

echo.
echo  [2/5] Creating .env from .env.example...
if not exist .env copy .env.example .env
REM XAMPP uses port 3307 when 3306 is taken by another MySQL.
REM Detect the real port and write it into .env.
for /f %%p in ('C:\xampp\mysql\bin\mysql --defaults-file="C:\xampp\mysql\bin\my.ini" -u root -N -e "SELECT @@port;" 2^>nul') do set DBPORT=%%p
if defined DBPORT (
    echo        MySQL is on port %DBPORT% - updating DB_PORT in .env...
    powershell -Command "(Get-Content .env) -replace '^DB_PORT=.*', 'DB_PORT=%DBPORT%' | Set-Content .env"
)

echo.
echo  [3/5] Generating application key...
call php artisan key:generate

echo.
echo  [4/5] Migrating and seeding the database...
call php artisan migrate:fresh --seed
if errorlevel 1 (
    echo  FAILED. MySQL is reachable but the migrate step failed.
    echo  Check that the "library_db" database exists and that the
    echo  username/password in .env match a MySQL user (see step 0 above).
    pause
    exit /b 1
)

echo.
echo  [5/5] Starting the API server at http://127.0.0.1:8000
echo        Keep this window open. Test with Postman (see postman\ folder).
echo.
call php artisan serve
pause
