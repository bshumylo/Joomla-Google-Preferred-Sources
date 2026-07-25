@echo off
rem Live test stand: boots Joomla + MariaDB, installs and enables the plugin.
rem Requires Docker Desktop. Run from any location; paths are script-relative.
setlocal
cd /d "%~dp0"
set LOG=%~dp0test-results.log

echo [%date% %time%] Starting containers... > "%LOG%"
docker compose up -d >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

echo [%date% %time%] Waiting for Joomla auto-install (this can take a few minutes)... >> "%LOG%"
set /a tries=0
:waitloop
set /a tries+=1
docker compose exec joomla test -f /var/www/html/configuration.php >nul 2>&1
if not errorlevel 1 goto :installed
if %tries% geq 90 (
    echo [%date% %time%] TIMEOUT waiting for Joomla install >> "%LOG%"
    goto :fail
)
timeout /t 10 /nobreak >nul
goto :waitloop

:installed
echo [%date% %time%] Joomla installed. Installing plugin... >> "%LOG%"
rem Copy to a writable temp dir without repo extras: installing straight from
rem the read-only bind mount (with .git etc.) makes the installer fail.
docker compose exec joomla sh -c "rm -rf /tmp/plg && mkdir -p /tmp/plg && cd /plugin-src && cp -r preferredsources.xml services src tmpl language media LICENSE /tmp/plg/" >> "%LOG%" 2>&1
docker compose exec joomla php cli/joomla.php extension:install --path=/tmp/plg >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

echo [%date% %time%] Enabling plugin... >> "%LOG%"
docker compose exec joomla php /plugin-src/tests/docker/enable-plugin.php >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

rem The PSR-4 autoload map was built while the plugin was disabled — rebuild it.
echo [%date% %time%] Rebuilding namespace map... >> "%LOG%"
docker compose exec joomla sh -c "rm -f /var/www/html/administrator/cache/autoload_psr4.php && curl -s -o /dev/null http://localhost/" >> "%LOG%" 2>&1

echo [%date% %time%] SUCCESS. Site: http://localhost:8080  Admin: http://localhost:8080/administrator (admin / admin12345678) >> "%LOG%"
echo SUCCESS
exit /b 0

:fail
echo [%date% %time%] FAILED — see log above. >> "%LOG%"
echo FAILED — see test-results.log
exit /b 1
