/**
 * OpenEdX Commerce Checkout Prefill JavaScript
 *
 * Handles email prefilling for custom checkout pages that bypass
 * standard WooCommerce hooks (like Divi-built checkouts).
 *
 * @since 2.2.0
 */

(function($) {
    'use strict';

    /**
     * Get cookie value by name
     */
    function getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) {
            return decodeURIComponent(parts.pop().split(';').shift());
        }
        return null;
    }

    /**
     * Prefill email field on checkout page
     */
    function prefillCheckoutEmail() {
        // Get email from cookie
        const storedEmail = getCookie('openedx_user_email');
        
        if (!storedEmail) {
            console.log('OpenEdX: No stored email found in cookie');
            return;
        }

        console.log('OpenEdX: Found stored email:', storedEmail);

        // Try multiple selectors for email field (works with any checkout builder)
        const emailSelectors = [
            '#billing_email',
            'input[name="billing_email"]',
            'input[type="email"][name*="email"]',
            '.woocommerce-billing-fields input[type="email"]',
            '#billing-email',
            'input.input-text.billing_email'
        ];

        let emailField = null;
        
        // Find the email field
        for (let selector of emailSelectors) {
            emailField = document.querySelector(selector);
            if (emailField) {
                console.log('OpenEdX: Email field found with selector:', selector);
                break;
            }
        }

        if (!emailField) {
            console.log('OpenEdX: Email field not found, will retry...');
            return false;
        }

        // Only prefill if field is empty
        if (emailField.value && emailField.value.trim() !== '') {
            console.log('OpenEdX: Email field already has value, skipping');
            return true;
        }

        // Fill the email field
        emailField.value = storedEmail;
        
        // Trigger change event for form validation
        const event = new Event('change', { bubbles: true });
        emailField.dispatchEvent(event);
        
        // Also trigger jQuery events if jQuery is available
        if (typeof jQuery !== 'undefined') {
            jQuery(emailField).trigger('change').trigger('blur');
        }

        console.log('OpenEdX: Email prefilled successfully!');
        return true;
    }

    /**
     * Initialize prefill with retry logic
     */
    function init() {
        console.log('OpenEdX: Checkout prefill script loaded');

        // Try immediately
        if (prefillCheckoutEmail()) {
            return;
        }

        // Retry after a short delay (for slow-loading checkouts)
        setTimeout(function() {
            if (prefillCheckoutEmail()) {
                return;
            }

            // Final retry after longer delay
            setTimeout(prefillCheckoutEmail, 2000);
        }, 500);

        // Also try when WooCommerce updates the checkout
        if (typeof jQuery !== 'undefined') {
            jQuery(document.body).on('updated_checkout', function() {
                console.log('OpenEdX: Checkout updated, attempting prefill');
                prefillCheckoutEmail();
            });
        }
    }

    // Run when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})(typeof jQuery !== 'undefined' ? jQuery : {});
