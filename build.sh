#!/bin/bash
# Build script for OpenEdX Commerce Plugin
# This script installs dependencies and creates a deployment-ready ZIP file

set -e  # Exit on error

echo "========================================"
echo "OpenEdX Commerce Plugin Build Script"
echo "========================================"
echo ""

# Check if composer is installed
if ! command -v composer &> /dev/null; then
    echo "ERROR: Composer is not installed!"
    echo "Please install Composer from https://getcomposer.org/download/"
    exit 1
fi

echo "[1/4] Installing Composer dependencies..."
composer install --no-dev --optimize-autoloader
echo ""

echo "[2/4] Verifying vendor folder..."
if [ ! -f "vendor/autoload.php" ]; then
    echo "ERROR: vendor/autoload.php not found!"
    exit 1
fi
echo "✓ vendor/autoload.php exists"
echo ""

echo "[3/4] Creating deployment ZIP..."
cd ..
rm -f openedx-commerce-deploy.zip
zip -r openedx-commerce-deploy.zip scient-openedx-wordpress-wooommerce/ \
    -x "*.git*" \
    -x "*/test/*" \
    -x "*/node_modules/*" \
    -x "*/.github/*"
cd scient-openedx-wordpress-wooommerce
echo ""

echo "[4/4] Build complete!"
echo ""
echo "========================================"
echo "ZIP file created: ../openedx-commerce-deploy.zip"
echo "========================================"
echo ""
echo "Next steps:"
echo "1. Upload the ZIP to WordPress"
echo "2. Go to Plugins → Add New → Upload Plugin"
echo "3. Install and activate"
echo ""
