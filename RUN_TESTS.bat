@echo off
chcp 65001 >nul
cd /d "%~dp0"
set "PHPEXE=php"
for /d %%d in ("..\..\modules\PHP-*") do (
  if exist "%%d\php.exe" set "PHPEXE=%%d\php.exe"
  if exist "%%d\PHP\php.exe" set "PHPEXE=%%d\PHP\php.exe"
)
echo Running tests with: %PHPEXE%
"%PHPEXE%" vendor\bin\pest
echo.
pause
