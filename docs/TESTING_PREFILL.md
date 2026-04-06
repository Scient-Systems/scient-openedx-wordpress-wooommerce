# Testing the Email Prefill Feature

## Quick Test Guide

### Step 1: Rebuild the Plugin

Since we updated the code, you need to create a new ZIP file:

```bash
cd d:\scient-openedx-wordpress-wooommerce
composer install --no-dev --optimize-autoloader
```

Then create a new ZIP with **all files including vendor/**

### Step 2: Upload Updated Plugin

1. Go to WordPress → Plugins
2. **Deactivate** the old plugin
3. **Delete** the old plugin
4. Upload the new ZIP
5. **Activate** the plugin

### Step 3: Test the Flow

**Visit this URL** (replace with your actual product):
```
https://openedx.stemquestacademy.com/product/learn-ml-from-scratch/?user_email=test@example.com
```

**Check if cookie is set:**
1. Open browser Developer Tools (F12)
2. Go to "Application" or "Storage" tab
3. Look for Cookies → your domain
4. You should see a cookie named: `openedx_user_email`
5. Value should be: `test@example.com`

**Add to cart and proceed to checkout:**
1. Click "Add to Cart"
2. Go to Cart
3. Click "Proceed to Checkout"
4. **The email field should be prefilled with: test@example.com**

### Step 4: Verify Cookie Cleanup

After completing an order:
1. Go back to Developer Tools → Cookies
2. The `openedx_user_email` cookie should be removed

## What Changed?

The updated code now uses **cookies as the primary storage** instead of relying only on WooCommerce sessions. This fixes the issue where:

- ❌ **Old version**: WooCommerce session wasn't initialized on product page
- ✅ **New version**: Cookie is set immediately when you visit the product page

### Technical Details

**Cookie Storage:**
- **Name**: `openedx_user_email`
- **Expiration**: 24 hours
- **Secure**: Yes (if HTTPS)
- **HttpOnly**: Yes (prevents JavaScript access)
- **Sanitized**: Yes (using WordPress sanitize_email)

**Fallback Chain:**
1. Try WooCommerce session first (if available)
2. Fall back to cookie (always works)
3. Return empty if neither exists

## Debugging

If it still doesn't work, add this temporary debugging code:

**Add to `wp-config.php` (temporarily):**
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

**Add debugging to the plugin:**

Open `public/class-openedx-commerce-checkout-prefill.php` and add these lines:

```php
// In capture_user_email() function, after line 55:
error_log('OpenEdX: Email captured and stored in cookie: ' . $user_email);

// In prefill_checkout_fields() function, after line 91:
error_log('OpenEdX: Prefilling email at checkout: ' . $stored_email);
```

Then check the debug log at:
```
/wp-content/debug.log
```

You should see entries like:
```
OpenEdX: Email captured and stored in cookie: test@example.com
OpenEdX: Prefilling email at checkout: test@example.com
```

## Browser Console Test

You can also manually test the cookie in browser console (F12 → Console tab):

```javascript
// After visiting product page with ?user_email=test@example.com
document.cookie.split('; ').find(row => row.startsWith('openedx_user_email'))
// Should return: "openedx_user_email=test@example.com"
```

## Common Issues

### Cookie not being set
- Check if your site uses HTTPS (cookies won't work on mixed HTTP/HTTPS)
- Check browser doesn't block third-party cookies
- Clear all cookies and try again

### Email not prefilling
- Check if user is logged in (logged-in users might have email already set)
- Check if another plugin is overriding the email field
- Try with a guest checkout (not logged in)

### Cookie persisting after order
- This should auto-clear after order completion
- Manually clear by visiting: `/product/anything/?user_email=`

## Success Criteria

✅ Cookie `openedx_user_email` appears in browser after visiting product page with query parameter  
✅ Email field is prefilled at checkout  
✅ Cookie is cleared after order completion  
✅ No PHP errors in debug log  

## Need More Help?

If it still doesn't work, provide:
1. Screenshot of browser cookies after visiting product page
2. Screenshot of checkout page (showing email field)
3. Any error messages from `/wp-content/debug.log`
