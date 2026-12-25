@echo off
setlocal
title Student Complaint Portal
cd /d "%~dp0"
set "PHP_INI_SCAN_DIR="
set "PHPRC="
rem To open the portal from other devices on the same network, change 127.0.0.1 to 0.0.0.0
if not defined PORTAL_HOST set "PORTAL_HOST=127.0.0.1"
if not defined PORTAL_PORT set "PORTAL_PORT=8000"
set PHPCMD="%~dp0php\php.exe" -c "%~dp0php\php.ini" -d "extension_dir=%~dp0php\ext"

if not exist ".env" (
    echo First start: preparing the portal...
    copy /y ".env.example" ".env" >nul
    %PHPCMD% artisan key:generate --force || goto failed
)
if not exist "database\database.sqlite" type nul > "database\database.sqlite"
%PHPCMD% artisan migrate --force || goto failed
%PHPCMD% artisan portal:admin --if-missing || goto failed

echo.
echo Portal: http://127.0.0.1:%PORTAL_PORT%
echo Admin:  http://127.0.0.1:%PORTAL_PORT%/admin/login
echo Keep this window open. Close it to stop the portal.
echo.
if not defined PORTAL_NO_BROWSER start "" /min cmd /c "timeout /t 2 >nul & start http://127.0.0.1:%PORTAL_PORT%"
cd public
%PHPCMD% -S %PORTAL_HOST%:%PORTAL_PORT% "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"

:failed
echo.
echo The portal stopped. Read the message above.
pause
