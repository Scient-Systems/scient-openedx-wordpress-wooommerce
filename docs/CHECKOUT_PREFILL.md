# Checkout Email Prefill Feature

## Overview

This feature allows you to prefill the billing email field in the WooCommerce checkout form by passing a `user_email` query parameter in the URL.

## How It Works

### User Flow

1. User is redirected from OpenEdX to a WooCommerce product page with email in query string
2. Plugin captures the email and stores it in WooCommerce session
3. User adds product to cart
4. User proceeds to checkout
5. Email field is automatically prefilled with the captured email
6. After successful order, the stored email is cleared

### Example URL

```
https://openedx.stemquestacademy.com/product/learn-ml-from-scratch/?user_email=er.talhaarshad2@gmail.com
```

Note: The email will be URL encoded automatically by the browser:
```
https://openedx.stemquestacademy.com/product/learn-ml-from-scratch/?user_email=er.talhaarshad2%40gmail.com
```

## Technical Implementation

### Files Added

- `public/class-openedx-commerce-checkout-prefill.php` - Main class handling the prefill logic

### Files Modified

- `includes/class-openedx-commerce.php` - Integration with plugin hooks

### WordPress Hooks Used

1. **`wp`** - Captures the `user_email` query parameter early in the request lifecycle
2. **`woocommerce_checkout_get_value`** - Prefills the billing email field during checkout
3. **`woocommerce_thankyou`** - Clears stored email after successful order

### Security Features

- Email is sanitized using WordPress `sanitize_email()` function
- Email format is validated using `is_email()` function
- Only valid email addresses are stored
- Session data is cleared after order completion

## Usage

### Basic Usage

Simply append `?user_email=EMAIL` to any product page URL:

```
/product/my-course/?user_email=user@example.com
```

### With Other Query Parameters

The feature works alongside other query parameters:

```
/product/my-course/?utm_source=openedx&user_email=user@example.com
```

### Multiple Products

The email persists throughout the shopping session, so it works even if the user:
- Adds multiple products to cart
- Browses different pages
- Returns to shopping before checkout

## Future Enhancements

### Phase 2: API Integration

The next phase will integrate with the OpenEdX User Profile API to fetch and prefill additional user information:

- First Name
- Last Name
- Phone Number
- Address Details

This will provide a more seamless checkout experience for OpenEdX users.

## Testing

### Manual Testing Steps

1. Visit a product page with `?user_email=test@example.com`
2. Add product to cart
3. Go to checkout
4. Verify email field is prefilled with `test@example.com`
5. Complete order
6. Visit another product page (without query parameter)
7. Verify email is NOT prefilled (session cleared)

### Edge Cases to Test

- Invalid email format: `?user_email=notanemail`
- Empty email: `?user_email=`
- Missing parameter (normal checkout behavior)
- Multiple visits with different emails (should use latest)

## WordPress Session Management

The feature uses WooCommerce's built-in session management:
- Sessions are tied to cookies
- Sessions expire based on WooCommerce settings (default: 48 hours)
- Sessions are automatically cleaned up by WooCommerce

## Troubleshooting

### Email Not Prefilling

1. Check if WooCommerce is active and initialized
2. Verify the URL contains valid email format
3. Check if browser accepts cookies (WooCommerce sessions require cookies)
4. Check for JavaScript errors that might interfere with checkout

### Email Persisting After Order

- This should not happen as the session is cleared on `woocommerce_thankyou`
- If it does, check if there are any plugin conflicts
- Clear WooCommerce sessions manually via WooCommerce > Status > Tools

## Compatibility

- **WordPress**: 6.3+
- **WooCommerce**: 8.0+ (any version with session support)
- **PHP**: 8.0+
- **Open edX**: All versions

## Support

For issues or questions, please open an issue on the GitHub repository.
