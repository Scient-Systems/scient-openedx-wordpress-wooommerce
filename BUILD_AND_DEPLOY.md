# Build and Deploy Plugin with Dependencies

## The Problem
The plugin requires GuzzleHttp library, but the `vendor/` folder is not included in the repository. This causes:
```
Fatal error: Class "GuzzleHttp\Client" not found
```

## Solution: Build Locally and Upload

### Step 1: Install Composer Dependencies Locally

Open terminal/command prompt and navigate to your plugin folder:

```bash
cd d:\scient-openedx-wordpress-wooommerce
```

Install dependencies:
```bash
composer install --no-dev --optimize-autoloader
```

**Expected output:**
```
Loading composer repositories with package information
Installing dependencies from lock file
Package operations: X installs, 0 updates, 0 removals
  - Installing guzzlehttp/...
  - Installing ...
Generating optimized autoload files
```

### Step 2: Verify Vendor Folder Was Created

Check that these files exist:
```bash
dir vendor                           # Windows
ls -la vendor/                       # Linux/Mac
```

You should see:
```
vendor/
├── autoload.php                    ← MUST EXIST
├── composer/
├── guzzlehttp/
│   ├── guzzle/
│   ├── promises/
│   └── psr7/
├── psr/
└── ...
```

### Step 3: Create Deployment ZIP

**Option A: Using Command Line (Recommended)**

**Windows (PowerShell):**
```powershell
# Navigate to parent directory
cd ..

# Create zip including vendor folder
Compress-Archive -Path "scient-openedx-wordpress-wooommerce\*" -DestinationPath "openedx-commerce-with-deps.zip" -Force
```

**Linux/Mac:**
```bash
# Navigate to parent directory
cd ..

# Create zip including vendor folder
zip -r openedx-commerce-with-deps.zip scient-openedx-wordpress-wooommerce/ -x "*.git*" "*/node_modules/*" "*/test/*"
```

**Option B: Manual ZIP Creation**

1. Open File Explorer
2. Navigate to `d:\scient-openedx-wordpress-wooommerce`
3. Select ALL files and folders, including:
   - ✅ `vendor/` folder (newly created)
   - ✅ `admin/`
   - ✅ `includes/`
   - ✅ `public/`
   - ✅ All other files
4. Right-click → Send to → Compressed (zipped) folder
5. Name it: `openedx-commerce-with-deps.zip`

### Step 4: Upload to WordPress

1. Go to WordPress Admin → Plugins → Add New
2. Click "Upload Plugin"
3. Choose your `openedx-commerce-with-deps.zip` file
4. Click "Install Now"
5. Click "Activate Plugin"

### Step 5: Verify Installation

The plugin should activate without errors. Check:
- No critical error message
- Plugin appears in Plugins list as active
- Go to WooCommerce → Settings → OpenEdX (if settings exist)

## Important Files to Include in ZIP

**✅ MUST INCLUDE:**
```
vendor/                              ← CRITICAL!
admin/
includes/
public/
  ├── class-openedx-commerce-public.php
  └── class-openedx-commerce-checkout-prefill.php  ← New file
openedx-commerce.php
composer.json
composer.lock
```

**❌ EXCLUDE (Optional):**
```
.git/
.github/
test/
node_modules/
*.md files (optional, for smaller zip)
```

## Quick Test Commands

After installing dependencies locally, verify:

```bash
# Check if vendor exists
ls vendor/autoload.php

# Check installed packages
composer show

# Should list:
# guzzlehttp/guzzle  7.x.x  Guzzle is a PHP HTTP client library
# ... and its dependencies
```

## Troubleshooting

### "composer: command not found"
Install Composer from: https://getcomposer.org/download/

### Vendor folder still missing after composer install
```bash
# Try clearing cache
composer clear-cache
composer install --no-dev
```

### ZIP file too large
The vendor folder will add ~1-2 MB to your plugin. This is normal and required.

### Plugin still crashes after upload
1. Delete the plugin from WordPress
2. Make sure your zip includes `vendor/autoload.php`
3. Re-upload the zip

## File Size Reference

- Without vendor: ~500 KB
- With vendor: ~2-3 MB (normal and expected)

## After Successful Deployment

Test the checkout prefill feature:
```
https://yoursite.com/product/any-product/?user_email=test@example.com
```

The email should prefill in the checkout form!
