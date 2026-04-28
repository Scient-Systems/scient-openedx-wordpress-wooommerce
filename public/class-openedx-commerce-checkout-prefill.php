<?php
/**
 * Checkout prefill functionality with extensive debugging.
 *
 * Handles capturing user_email from query string and prefilling
 * WooCommerce checkout form fields using native PHP sessions.
 *
 * @since      2.2.0
 * @package    Openedx_Commerce
 * @subpackage Openedx_Commerce/public
 */

namespace OpenedX_Commerce\public;

/**
 * Checkout prefill class.
 *
 * Captures user_email query parameter and prefills checkout form.
 * Uses native PHP $_SESSION for reliable guest checkout support.
 */
class Openedx_Commerce_Checkout_Prefill {

	/**
	 * Session key for storing user email.
	 *
	 * @since    2.2.0
	 * @access   private
	 * @var      string    SESSION_KEY    Session key for user email.
	 */
	const SESSION_KEY = 'openedx_user_email';

	/**
	 * Initialize the class.
	 *
	 * @since    2.2.0
	 */
	public function __construct() {
	}

	/**
	 * Start PHP session if not already started.
	 *
	 * @since    2.2.0
	 */
	private function ensure_session() {
		if ( session_status() === PHP_SESSION_NONE && ! headers_sent() ) {
			session_start();
			error_log( 'OpenEdX: PHP session started' );
		}
	}

	/**
	 * Transfer email from cookie to PHP session on add to cart.
	 *
	 * Hooked to 'woocommerce_add_to_cart' action.
	 *
	 * @since    2.2.0
	 * @param string $cart_item_key Cart item key.
	 * @param int    $product_id    Product ID.
	 * @param int    $quantity      Quantity added.
	 * @param int    $variation_id  Variation ID.
	 * @param array  $variation     Variation data.
	 * @param array  $cart_item_data Cart item data.
	 */
	public function transfer_email_on_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
		error_log( '=== OpenEdX: ADD TO CART TRIGGERED ===' );
		$this->ensure_session();

		// Check if email exists in cookie but not in PHP session.
		if ( isset( $_COOKIE[ self::SESSION_KEY ] ) && ! isset( $_SESSION[ self::SESSION_KEY ] ) ) {
			$cookie_email = sanitize_email( wp_unslash( $_COOKIE[ self::SESSION_KEY ] ) );
			if ( ! empty( $cookie_email ) && is_email( $cookie_email ) ) {
				$_SESSION[ self::SESSION_KEY ] = $cookie_email;
				error_log( 'OpenEdX: Email transferred from cookie to PHP session: ' . $cookie_email );
			}
		}

		// Log current session state.
		error_log( 'OpenEdX: PHP session email: ' . ( isset( $_SESSION[ self::SESSION_KEY ] ) ? $_SESSION[ self::SESSION_KEY ] : 'EMPTY' ) );
	}

	/**
	 * Capture user_email from query string and store in PHP session + cookie.
	 *
	 * Hooked to 'wp' action to capture query parameters early.
	 *
	 * @since    2.2.0
	 */
	public function capture_user_email() {
		error_log( 'OpenEdX: capture_user_email() called on URL: ' . ( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : 'unknown' ) );

		// Start PHP session.
		$this->ensure_session();

		// Check if user_email parameter exists in URL.
		if ( isset( $_GET['user_email'] ) && ! empty( $_GET['user_email'] ) ) {
			$user_email = sanitize_email( wp_unslash( $_GET['user_email'] ) );
			error_log( 'OpenEdX: user_email parameter found: ' . $user_email );

			// Validate email format.
			if ( is_email( $user_email ) ) {
				error_log( 'OpenEdX: Email is valid, storing in PHP session and cookie...' );

				// Store in native PHP session (works for guests!).
				$_SESSION[ self::SESSION_KEY ] = $user_email;
				error_log( 'OpenEdX: Stored in PHP $_SESSION: ' . $_SESSION[ self::SESSION_KEY ] );

				// Also store in cookie as backup.
				$cookie_set = setcookie( self::SESSION_KEY, $user_email, time() + ( 24 * 60 * 60 ), COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
				$_COOKIE[ self::SESSION_KEY ] = $user_email;
				error_log( 'OpenEdX: Cookie set result: ' . ( $cookie_set ? 'SUCCESS' : 'FAILED' ) );
			} else {
				error_log( 'OpenEdX: Email validation FAILED for: ' . $user_email );
			}
		} else {
			error_log( 'OpenEdX: No user_email parameter in URL' );
			// Log existing session data for debugging.
			if ( isset( $_SESSION[ self::SESSION_KEY ] ) ) {
				error_log( 'OpenEdX: Existing PHP session email: ' . $_SESSION[ self::SESSION_KEY ] );
			}
		}
	}

	/**
	 * Check if current page is a checkout page.
	 *
	 * Supports both standard WooCommerce checkout and custom checkout URLs.
	 *
	 * @since    2.2.0
	 * @return bool True if on checkout page.
	 */
	private function is_checkout_page() {
		// Standard WooCommerce check.
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return true;
		}

		// Fallback: check URL for checkout pattern.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( strpos( $request_uri, '/checkout' ) !== false && strpos( $request_uri, 'order-received' ) === false ) {
			return true;
		}

		return false;
	}

	/**
	 * Set customer email on checkout page load.
	 *
	 * This directly sets the billing email on WooCommerce customer object.
	 * Hooked to 'wp' action on checkout page.
	 *
	 * @since    2.2.0
	 */
	public function set_customer_email_on_checkout() {
		// Only run on checkout page.
		if ( ! $this->is_checkout_page() ) {
			return;
		}

		error_log( '=== OpenEdX: CHECKOUT PAGE LOADED ===' );
		$this->ensure_session();

		// Get stored email from PHP session first, then cookie.
		$stored_email = '';
		if ( isset( $_SESSION[ self::SESSION_KEY ] ) ) {
			$stored_email = sanitize_email( $_SESSION[ self::SESSION_KEY ] );
			error_log( 'OpenEdX: PHP session email: ' . $stored_email );
		} elseif ( isset( $_COOKIE[ self::SESSION_KEY ] ) ) {
			$stored_email = sanitize_email( wp_unslash( $_COOKIE[ self::SESSION_KEY ] ) );
			error_log( 'OpenEdX: Cookie email (fallback): ' . $stored_email );
			// Transfer to session for consistency.
			$_SESSION[ self::SESSION_KEY ] = $stored_email;
		}

		error_log( 'OpenEdX: Full $_SESSION dump: ' . print_r( $_SESSION, true ) );

		// Set on customer object if we have email.
		if ( ! empty( $stored_email ) && function_exists( 'WC' ) && WC()->customer ) {
			$current_email = WC()->customer->get_billing_email();
			error_log( 'OpenEdX: Current customer email: ' . ( $current_email ? $current_email : 'EMPTY' ) );

			if ( empty( $current_email ) ) {
				WC()->customer->set_billing_email( $stored_email );
				error_log( 'OpenEdX: Set customer billing email to: ' . $stored_email );
			}
		}
	}

	/**
	 * Prefill checkout fields with default values from PHP session.
	 *
	 * This is the MAIN method that prefills billing_email for guest checkouts.
	 * Uses native PHP $_SESSION which works reliably for guests.
	 *
	 * Hooked to 'woocommerce_checkout_fields' filter.
	 *
	 * @since    2.2.0
	 * @param array $fields Checkout fields.
	 * @return array Modified checkout fields.
	 */
	public function prefill_checkout_field_defaults( $fields ) {
		error_log( '=== OpenEdX: prefill_checkout_field_defaults() called ===' );
		$this->ensure_session();

		// Get stored email from PHP session.
		$stored_email = '';
		if ( isset( $_SESSION[ self::SESSION_KEY ] ) ) {
			$stored_email = sanitize_email( $_SESSION[ self::SESSION_KEY ] );
			error_log( 'OpenEdX: Found email in PHP session: ' . $stored_email );
		} elseif ( isset( $_COOKIE[ self::SESSION_KEY ] ) ) {
			// Fallback to cookie.
			$stored_email = sanitize_email( wp_unslash( $_COOKIE[ self::SESSION_KEY ] ) );
			error_log( 'OpenEdX: Found email in cookie (fallback): ' . $stored_email );
		}

		// Set default value if we have email.
		if ( ! empty( $stored_email ) && isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['default'] = $stored_email;
			error_log( 'OpenEdX: SUCCESS - Set billing_email default to: ' . $stored_email );
		} else {
			error_log( 'OpenEdX: No email found to prefill. Session: ' . ( isset( $_SESSION[ self::SESSION_KEY ] ) ? 'SET' : 'EMPTY' ) . ', Cookie: ' . ( isset( $_COOKIE[ self::SESSION_KEY ] ) ? 'SET' : 'EMPTY' ) );
		}

		return $fields;
	}

	/**
	 * Prefill checkout field values with stored email (backup method).
	 *
	 * Hooked to 'woocommerce_checkout_get_value' filter.
	 *
	 * @since    2.2.0
	 * @param mixed  $value The current field value.
	 * @param string $input The field key.
	 * @return mixed The prefilled value or original value.
	 */
	public function prefill_checkout_fields( $value, $input ) {
		// Only process billing_email.
		if ( 'billing_email' !== $input ) {
			return $value;
		}

		error_log( 'OpenEdX: prefill_checkout_fields() called for billing_email, current value: ' . ( $value ? $value : 'EMPTY' ) );

		// Skip if already has a value.
		if ( ! empty( $value ) ) {
			return $value;
		}

		// Skip admin only (not AJAX - WooCommerce checkout uses AJAX).
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return $value;
		}

		$this->ensure_session();

		// Get from PHP session.
		if ( isset( $_SESSION[ self::SESSION_KEY ] ) ) {
			$stored_email = sanitize_email( $_SESSION[ self::SESSION_KEY ] );
			error_log( 'OpenEdX: Returning session email: ' . $stored_email );
			return $stored_email;
		}

		// Fallback to cookie.
		if ( isset( $_COOKIE[ self::SESSION_KEY ] ) ) {
			$stored_email = sanitize_email( wp_unslash( $_COOKIE[ self::SESSION_KEY ] ) );
			error_log( 'OpenEdX: Returning cookie email: ' . $stored_email );
			return $stored_email;
		}

		return $value;
	}

	/**
	 * Clear stored email after successful order.
	 *
	 * Hooked to 'woocommerce_thankyou' action.
	 *
	 * @since    2.2.0
	 * @param int $order_id The order ID.
	 */
	public function clear_stored_email( $order_id ) {
		error_log( 'OpenEdX: Clearing stored email after order #' . $order_id );
		$this->ensure_session();

		// Clear from PHP session.
		unset( $_SESSION[ self::SESSION_KEY ] );

		// Clear cookie.
		setcookie( self::SESSION_KEY, '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
		unset( $_COOKIE[ self::SESSION_KEY ] );

		error_log( 'OpenEdX: Email cleared from session and cookie' );
	}
}
