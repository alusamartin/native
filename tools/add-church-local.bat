@echo off
:: =========================================================
:: Add church.local to Windows hosts file
:: Run this .bat as Administrator (right-click → Run as administrator)
:: =========================================================

setlocal

set "HOSTS_FILE=C:\Windows\System32\drivers\etc\hosts"

echo Checking if church.local already exists in %HOSTS_FILE%...

findstr /C:"church.local" "%HOSTS_FILE%" >nul 2>&1
if %ERRORLEVEL% == 0 (
    echo.
    echo church.local entry already exists. Nothing to do.
    echo.
    pause
    exit /b 0
)

echo Adding church.local entries...
echo. >> "%HOSTS_FILE%"
echo # Grace Fellowship Church (added for local development) >> "%HOSTS_FILE%"
echo 127.0.0.1       church.local >> "%HOSTS_FILE%"
echo 127.0.0.1       www.church.local >> "%HOSTS_FILE%"

echo.
echo Done! church.local and www.church.local are now mapped to 127.0.0.1
echo.
echo IMPORTANT: You must now restart Apache in the XAMPP Control Panel
echo for the changes to take effect.
echo.
echo After restart, you can access the site at:
echo   http://church.local/
echo   http://church.local/admin/sign-in.php
echo.
echo You can also keep using:
echo   http://localhost/native/
echo.

pause
