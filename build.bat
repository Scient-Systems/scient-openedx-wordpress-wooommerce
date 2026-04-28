@echo off
REM Build script for OpenEdX Commerce Plugin
REM This script installs dependencies and creates a deployment-ready ZIP file

echo ========================================
echo OpenEdX Commerce Plugin Build Script
echo ========================================
echo.

REM Check if composer is installed
where composer >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Composer is not installed!
    echo Please install Composer from https://getcomposer.org/download/
    pause
    exit /b 1
)

echo [1/4] Installing Composer dependencies...
composer install --no-dev --optimize-autoloader
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Composer install failed!
    pause
    exit /b 1
)
echo.

echo [2/4] Verifying vendor folder...
if not exist "vendor\autoload.php" (
    echo ERROR: vendor\autoload.php not found!
    pause
    exit /b 1
)
echo ✓ vendor/autoload.php exists
echo.

echo [3/4] Creating deployment ZIP...
cd ..
if exist "openedx-commerce-deploy.zip" del "openedx-commerce-deploy.zip"
powershell -Command "Compress-Archive -Path 'scient-openedx-wordpress-wooommerce\*' -DestinationPath 'openedx-commerce-deploy.zip' -Force"
cd scient-openedx-wordpress-wooommerce
echo.

echo [4/4] Build complete!
echo.
echo ========================================
echo ZIP file created: ..\openedx-commerce-deploy.zip
echo ========================================
echo.
echo Next steps:
echo 1. Upload the ZIP to WordPress
echo 2. Go to Plugins → Add New → Upload Plugin
echo 3. Install and activate
echo.
pause


nhk$h5cwXc8SMT?

nhk$h5cwXc8SMT?

tutor config save \
  --set RUN_SMTP=false \
  --set SMTP_HOST=smtp.titan.email \
  --set SMTP_PORT=465 \
  --set SMTP_USE_SSL=true \
  --set SMTP_USE_TLS=false \
  --set SMTP_USERNAME=noreply@stemquestacademy.com \
  --set SMTP_PASSWORD='nhk$h5cwXc8SMT?' \
  --set CONTACT_EMAIL=noreply@stemquestacademy.com \
  --set DEFAULT_FROM_EMAIL=noreply@stemquestacademy.com