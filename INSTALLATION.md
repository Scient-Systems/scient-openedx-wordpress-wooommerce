# Plugin Installation & Deployment Guide

## ⚠️ Important: Missing Dependencies Error

If you see this error:
```
Fatal error: Failed opening required '.../vendor/autoload.php'
```

This means the Composer dependencies are not installed.

## Solution: Install Composer Dependencies

### Prerequisites
- [Composer](https://getcomposer.org/download/) installed on your system
- PHP 8.0+ installed

### Steps

#### 1. Open Terminal/Command Prompt

Navigate to your plugin directory:

**On Local Development:**
```bash
cd d:\scient-openedx-wordpress-wooommerce
```

**On Linux Server (via SSH):**
```bash
cd /home/u364766991/domains/stemquestacademy.com/public_html/openedx/wp-content/plugins/scient-openedx-wordpress-wooommerce
```

#### 2. Install Dependencies

Run Composer install (production mode):
```bash
composer install --no-dev --optimize-autoloader
```

**What this does:**
- Installs GuzzleHttp library (required for API calls)
- Creates the `vendor/` folder
- Generates `vendor/autoload.php`
- `--no-dev` skips development dependencies (testing tools)
- `--optimize-autoloader` improves performance

#### 3. Verify Installation

Check if the vendor folder was created:
```bash
ls -la vendor/
```

You should see:
```
vendor/
├── autoload.php          ← This file MUST exist
├── composer/
├── guzzlehttp/
└── ...
```

#### 4. Upload to Server (if working locally)

If you installed dependencies locally, upload these folders to your server:
```
/vendor/                  ← Upload this entire folder
/composer.json           ← Already exists
/composer.lock           ← Already exists
```

**Important:** Make sure the `vendor/` folder is uploaded with all subdirectories!

## Alternative: Install Dependencies Directly on Server

If you have SSH access to your server:

```bash
# SSH into your server
ssh your-username@your-server

# Navigate to plugin directory
cd /home/u364766991/domains/stemquestacademy.com/public_html/openedx/wp-content/plugins/scient-openedx-wordpress-wooommerce

# Install dependencies
composer install --no-dev --optimize-autoloader
```

## Troubleshooting

### "composer: command not found"

**Option A:** Install Composer on your server
```bash
# Download Composer
curl -sS https://getcomposer.org/installer | php

# Use it with php
php composer.phar install --no-dev --optimize-autoloader
```

**Option B:** Install locally and upload
- Install Composer on your local machine
- Run `composer install` locally
- Upload the `vendor/` folder via FTP/SFTP

### Permission Issues on Server

If you get permission errors:
```bash
chmod -R 755 vendor/
```

### Memory Limit Issues

If Composer runs out of memory:
```bash
php -d memory_limit=-1 /usr/local/bin/composer install --no-dev
```

## File Structure After Installation

Your plugin should have this structure:
```
scient-openedx-wordpress-wooommerce/
├── admin/
├── includes/
├── public/
│   └── class-openedx-commerce-checkout-prefill.php  ← New file
├── vendor/                    ← Must be created by Composer
│   ├── autoload.php          ← Required!
│   ├── composer/
│   └── guzzlehttp/           ← HTTP client library
├── composer.json
├── composer.lock
└── openedx-commerce.php
```

## Security Note

The `vendor/` folder should be included when deploying the plugin. It's already in `.gitignore` for development, but must be present in production.

## What Dependencies Are Installed?

From `composer.json`:
```json
{
  "require": {
    "guzzlehttp/guzzle": "^7.7"
  }
}
```

**GuzzleHttp** is used for making HTTP requests to OpenEdX APIs.

## Need Help?

If you continue to have issues:
1. Check PHP version: `php --version` (must be 8.0+)
2. Check Composer version: `composer --version`
3. Check file permissions on server
4. Verify Composer installed dependencies: `composer show`

## After Installing Dependencies

Once `vendor/autoload.php` exists:
1. Reload your WordPress admin page
2. Activate the plugin
3. Test the checkout prefill feature:
   ```
   /product/your-product/?user_email=test@example.com
   ```

---

**Quick Commands Reference:**
```bash
# Install dependencies (production)
composer install --no-dev --optimize-autoloader

# Update dependencies
composer update --no-dev

# Check installed packages
composer show

# Validate composer.json
composer validate
```
