# Enhanced Debugging & Customer Object Approach

## What's New

### 1. **Extensive Debug Logging**
Every step now logs to `debug.log`:

**Product Page Visit:**
```
OpenEdX: capture_user_email() called on URL: /product/course/?user_email=test@example.com
OpenEdX: user_email parameter found: test@example.com
OpenEdX: Email is valid, storing...
OpenEdX: Cookie set result: SUCCESS
OpenEdX: Stored in WC session (or "not available yet")
```

**Add to Cart:**
```
=== OpenEdX: ADD TO CART TRIGGERED ===
OpenEdX: Cart item key: abc123...
OpenEdX: Product ID: 12345
OpenEdX: Cookie email found: test@example.com
OpenEdX: Session email before transfer: EMPTY
OpenEdX: Email transferred to session: test@example.com
OpenEdX: Email set on WC customer object
```

**Checkout Page:**
```
=== OpenEdX: CHECKOUT PAGE LOADED ===
OpenEdX: Session email: test@example.com
OpenEdX: All session data: Array(...)
OpenEdX: Current customer email: EMPTY
OpenEdX: Set customer billing email to: test@example.com
```

### 2. **New Method: `set_customer_email_on_checkout()`**

This directly sets the email on WooCommerce's customer object when checkout page loads:

```php
public function set_customer_email_on_checkout() {
    if (!is_checkout()) return;
    
    // Get email from session or cookie
    $stored_email = WC()->session->get('openedx_user_email');
    
    // Set it directly on customer object
    if ($stored_email && empty(WC()->customer->get_billing_email())) {
        WC()->customer->set_billing_email($stored_email);
    }
}
```

**Why this works:**
- WooCommerce forms read from `WC()->customer` object
- Bypasses the need for filters
- Works with ANY form builder (Divi, Elementor, etc.)

## Testing Flow

### Step 1: Product Page
Visit:
```
https://yoursite.com/product/course/?user_email=test@example.com
```

**Expected logs:**
```
OpenEdX: user_email parameter found: test@example.com
OpenEdX: Cookie set result: SUCCESS
```

### Step 2: Add to Cart
Click "Add to Cart"

**Expected logs:**
```
=== OpenEdX: ADD TO CART TRIGGERED ===
OpenEdX: Email transferred to session: test@example.com
OpenEdX: Email set on WC customer object
```

### Step 3: Checkout
Go to checkout page

**Expected logs:**
```
=== OpenEdX: CHECKOUT PAGE LOADED ===
OpenEdX: Set customer billing email to: test@example.com
```

**Expected result:** Email field is prefilled!

## Debug Log Analysis

### If you see:
```
OpenEdX: No stored email found
```
→ Cookie didn't persist. Check browser cookies.

### If you see:
```
OpenEdX: WC session not available
```
→ Session isn't initialized yet. Will transfer on add to cart.

### If you see:
```
OpenEdX: All session data: Array()
```
→ Session is empty. Cookie may not be set correctly.

### If you see:
```
OpenEdX: Set customer billing email to: test@example.com
```
→ Success! Email is on customer object. Form should read it.

## How to Read Debug Logs

1. **Access the log file:**
   ```
   /wp-content/debug.log
   ```

2. **Filter for OpenEdX entries:**
   ```bash
   grep "OpenEdX" debug.log
   ```

3. **Watch in real-time:**
   ```bash
   tail -f debug.log | grep "OpenEdX"
   ```

## What Each Hook Does

| Hook | When | Purpose |
|------|------|---------|
| `wp` (priority 10) | Every page load | Captures email from URL |
| `woocommerce_add_to_cart` | Add to cart | Transfers cookie → session |
| `wp` (priority 20) | Checkout page | Sets email on customer object |
| `woocommerce_checkout_get_value` | Checkout field render | Prefills via filter (backup) |
| `woocommerce_thankyou` | Order complete | Clears stored data |

## Triple Redundancy

This approach uses THREE methods:

1. **WooCommerce Customer Object** ← Primary (NEW!)
   - Most reliable
   - Works with any form builder
   - Direct integration

2. **PHP Filter** (woocommerce_checkout_get_value)
   - Standard WooCommerce method
   - May not work with custom checkouts

3. **JavaScript** (openedx-checkout-prefill.js)
   - Client-side fallback
   - Works when PHP methods fail

## If It Still Doesn't Work

Send me these log sections:

**1. Product page visit:**
```
OpenEdX: capture_user_email() called on URL: ...
```

**2. Add to cart:**
```
=== OpenEdX: ADD TO CART TRIGGERED ===
... (next 5-10 lines)
```

**3. Checkout page:**
```
=== OpenEdX: CHECKOUT PAGE LOADED ===
... (next 10-20 lines)
```

**4. All session data:**
```
OpenEdX: All session data: Array(...)
```

This will show me exactly where the data is being lost!

## Browser Console Check

Also check browser console (F12) on checkout:

**Should see:**
```javascript
OpenEdX: Checkout prefill script loaded
OpenEdX: Found stored email: test@example.com
OpenEdX: Email field found with selector: #billing_email
OpenEdX: Email prefilled successfully!
```

## Summary of Changes

| File | What Changed |
|------|--------------|
| `class-openedx-commerce-checkout-prefill.php` | Added extensive logging everywhere |
| | Added `set_customer_email_on_checkout()` method |
| | Added `transfer_email_on_add_to_cart()` now sets customer object too |
| `class-openedx-commerce.php` | Added hook for `set_customer_email_on_checkout` |

## Deploy & Test

1. Upload updated plugin
2. Visit product with `?user_email=test@example.com`
3. Add to cart
4. Go to checkout
5. Check `/wp-content/debug.log`
6. Share the OpenEdX log lines with me

The extensive logging will show us EXACTLY what's happening at each step! 🔍
