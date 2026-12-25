@echo off
setlocal
cd /d "%~dp0"
set "PHP_INI_SCAN_DIR="
set "PHPRC="
"%~dp0php\php.exe" -c "%~dp0php\php.ini" -d "extension_dir=%~dp0php\ext" artisan portal:admin
pause
