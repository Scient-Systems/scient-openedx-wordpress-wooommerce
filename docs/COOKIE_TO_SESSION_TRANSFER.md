# Cookie to WooCommerce Session Transfer

## The Problem We're Solving

**WooCommerce sessions aren't initialized until the cart is used!**

- User visits product page → Cookie is set ✅
- WooCommerce session → Doesn't exist yet ❌
- User adds to cart → NOW WooCommerce creates a session ✅

## The Solution: Transfer on Add to Cart

We hook into `woocommerce_add_to_cart` to transfer the email from cookie to session.

## How It Works

### Step 1: Email Captured (Product Page)
```php
// User visits: /product/course/?user_email=test@example.com
// Plugin captures email and stores in COOKIE
setcookie('openedx_user_email', 'test@example.com', ...);
```

### Step 2: Email Transferred (Add to Cart)
```php
// User clicks "Add to Cart"
// WooCommerce session is NOW initialized
// Plugin transfers cookie → session

add_action('woocommerce_add_to_cart', function($cart_item_key, $product_id, ...) {
    if (isset($_COOKIE['openedx_user_email']) && WC()->session) {
        $email = sanitize_email($_COOKIE['openedx_user_email']);
        WC()->session->set('openedx_user_email', $email);
    }
}, 10, 6);
```

### Step 3: Email Prefilled (Checkout)
```php
// User proceeds to checkout
// Plugin reads from WooCommerce session
// Prefills the billing_email field

add_filter('woocommerce_checkout_get_value', function($value, $input) {
    if ('billing_email' === $input) {
        $email = WC()->session->get('openedx_user_email');
        if ($email) {
            return $email;
        }
    }
    return $value;
}, 10, 2);
```

## Complete Code Example

```php
<?php
/**
 * Example: Full implementation with cookie → session transfer
 */

class My_Checkout_Prefill {
    
    const SESSION_KEY = 'openedx_user_email';
    
    public function __construct() {
        // Step 1: Capture email on product page
        add_action('wp', [$this, 'capture_email']);
        
        // Step 2: Transfer to session on add to cart
        add_action('woocommerce_add_to_cart', [$this, 'transfer_to_session'], 10, 6);
        
        // Step 3: Prefill at checkout
        add_filter('woocommerce_checkout_get_value', [$this, 'prefill_field'], 10, 2);
        
        // Step 4: Clear after order
        add_action('woocommerce_thankyou', [$this, 'clear_email']);
    }
    
    /**
     * Step 1: Capture email from URL and store in cookie
     */
    public function capture_email() {
        if (isset($_GET['user_email']) && is_email($_GET['user_email'])) {
            $email = sanitize_email($_GET['user_email']);
            setcookie(self::SESSION_KEY, $email, time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN);
            $_COOKIE[self::SESSION_KEY] = $email;
        }
    }
    
    /**
     * Step 2: Transfer from cookie to WooCommerce session
     * 
     * This runs when user adds product to cart.
     * At this point, WooCommerce session is initialized.
     */
    public function transfer_to_session($cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data) {
        // Check if cookie exists and session doesn't have it yet
        if (isset($_COOKIE[self::SESSION_KEY]) && function_exists('WC') && WC()->session) {
            $cookie_email = sanitize_email($_COOKIE[self::SESSION_KEY]);
            $session_email = WC()->session->get(self::SESSION_KEY);
            
            // Transfer cookie to session
            if (!empty($cookie_email) && empty($session_email)) {
                WC()->session->set(self::SESSION_KEY, $cookie_email);
            }
        }
    }
    
    /**
     * Step 3: Prefill checkout field from session
     */
    public function prefill_field($value, $input) {
        if ('billing_email' === $input && function_exists('WC') && WC()->session) {
            $stored_email = WC()->session->get(self::SESSION_KEY);
            
            // Fallback to cookie if session doesn't have it
            if (empty($stored_email) && isset($_COOKIE[self::SESSION_KEY])) {
                $stored_email = sanitize_email($_COOKIE[self::SESSION_KEY]);
            }
            
            if (!empty($stored_email) && empty($value)) {
                return $stored_email;
            }
        }
        return $value;
    }
    
    /**
     * Step 4: Clear email after successful order
     */
    public function clear_email($order_id) {
        // Clear from session
        if (function_exists('WC') && WC()->session) {
            WC()->session->__unset(self::SESSION_KEY);
        }
        
        // Clear cookie
        setcookie(self::SESSION_KEY, '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN);
    }
}

// Initialize
new My_Checkout_Prefill();
```

## WooCommerce Add to Cart Hook Parameters

The `woocommerce_add_to_cart` hook provides these parameters:

```php
do_action(
    'woocommerce_add_to_cart',
    $cart_item_key,   // string: Unique cart item ID
    $product_id,      // int: Product ID
    $quantity,        // int: Quantity added
    $variation_id,    // int: Variation ID (0 if not variable)
    $variation,       // array: Variation attributes
    $cart_item_data   // array: Custom cart item data
);
```

## Alternative: Use WooCommerce Customer Object

You can also store data on the WooCommerce customer object:

```php
// Store email
WC()->customer->set_billing_email('test@example.com');

// Retrieve email
$email = WC()->customer->get_billing_email();
```

## Debugging

### Check if Session is Initialized
```php
if (function_exists('WC') && WC()->session) {
    error_log('WC Session is available');
} else {
    error_log('WC Session NOT available');
}
```

### Check Session Value
```php
$email = WC()->session->get('openedx_user_email');
error_log('Stored email in session: ' . $email);
```

### Check All Session Data
```php
$session_data = WC()->session->get_session_data();
error_log('All session data: ' . print_r($session_data, true));
```

## Benefits of This Approach

1. ✅ **Works immediately** - Email is in session before checkout
2. ✅ **Standard WooCommerce** - Uses native session system
3. ✅ **Persists** - Session survives page navigation
4. ✅ **Clean** - Automatically cleared by WooCommerce after order

## When to Use Cookie vs Session

| Storage | When Available | Persists | Use Case |
|---------|---------------|----------|----------|
| **Cookie** | Immediately | Yes (24hrs) | Initial capture from URL |
| **WC Session** | After add to cart | Yes (48hrs default) | WooCommerce integration |

**Best Practice:** Use BOTH!
- Cookie for immediate storage
- Transfer to session when available
- Read from session first, cookie as fallback

## Testing the Transfer

Add debug logging:

```php
public function transfer_to_session($cart_item_key, ...) {
    error_log('=== ADD TO CART TRIGGERED ===');
    error_log('Cart item key: ' . $cart_item_key);
    
    if (isset($_COOKIE[self::SESSION_KEY])) {
        error_log('Cookie email: ' . $_COOKIE[self::SESSION_KEY]);
    }
    
    if (WC()->session) {
        $session_email = WC()->session->get(self::SESSION_KEY);
        error_log('Session email before: ' . ($session_email ?? 'EMPTY'));
        
        // Transfer logic here...
        
        error_log('Session email after: ' . WC()->session->get(self::SESSION_KEY));
    }
}
```

Expected log output:
```
=== ADD TO CART TRIGGERED ===
Cart item key: abc123...
Cookie email: test@example.com
Session email before: EMPTY
Session email after: test@example.com
```

## Summary

This approach gives you **three layers of persistence**:

1. **Cookie** (immediate, browser-side)
2. **WC Session** (after add to cart, server-side)
3. **JavaScript** (fallback for custom checkouts)

All three work together to ensure the email is never lost! 🎯
