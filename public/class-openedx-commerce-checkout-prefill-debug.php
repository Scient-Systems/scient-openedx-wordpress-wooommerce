<?php
/**
 * Checkout prefill functionality with DEBUGGING.
 *
 * Handles capturing user_email from query string and prefilling
 * WooCommerce checkout form fields.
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
	 * Transfer email from cookie to WooCommerce session on add to cart.
	 *
	 * WooCommerce sessions are initialized when cart is used, so we transfer
	 * the cookie value to session at this point.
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
		// Check if email exists in cookie but not in session.
		if ( isset( $_COOKIE[ self::SESSION_KEY ] ) && function_exists( 'WC' ) && WC()->session ) {
			$cookie_email = sanitize_email( wp_unslash( $_COOKIE[ self::SESSION_KEY ] ) );
			$session_email = WC()->session->get( self::SESSION_KEY );

			// Only transfer if cookie has email and session doesn't.
			if ( ! empty( $cookie_email ) && empty( $session_email ) && is_email( $cookie_email ) ) {
				WC()->session->set( self::SESSION_KEY, $cookie_email );
				error_log( 'OpenEdX Debug: Transferred email from cookie to WC session on add to cart: ' . $cookie_email );
			}
		}
	}

	/**
	 * Capture user_email from query string and store in session.
	 *
	 * Hooked to 'wp' action to capture query parameters early.
	 *
	 * @since    2.2.0
	 */
	public function capture_user_email() {
		// DEBUG: Log that function was called.
		error_log( 'OpenEdX Debug: capture_user_email() called' );

		// Check if user_email parameter exists in URL.
		if ( isset( $_GET['user_email'] ) && ! empty( $_GET['user_email'] ) ) {
			$user_email = sanitize_email( wp_unslash( $_GET['user_email'] ) );

			error_log( 'OpenEdX Debug: user_email parameter found: ' . $user_email );

			// Validate email format.
			if ( is_email( $user_email ) ) {
				error_log( 'OpenEdX Debug: Email is valid, storing in cookie' );

				// Store in cookie (fallback method that always works).
				$cookie_set = setcookie( self::SESSION_KEY, $user_email, time() + ( 24 * 60 * 60 ), COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
				$_COOKIE[ self::SESSION_KEY ] = $user_email;

				error_log( 'OpenEdX Debug: Cookie set result: ' . ( $cookie_set ? 'SUCCESS' : 'FAILED' ) );
				error_log( 'OpenEdX Debug: COOKIEPATH=' . COOKIEPATH . ', COOKIE_DOMAIN=' . COOKIE_DOMAIN );

				// Also store in WooCommerce session if available.
				if ( function_exists( 'WC' ) && WC()->session ) {
					WC()->session->set( self::SESSION_KEY, $user_email );
					error_log( 'OpenEdX Debug: Stored in WooCommerce session' );
				} else {
					error_log( 'OpenEdX Debug: WooCommerce session not available' );
				}
			} else {
				error_log( 'OpenEdX Debug: Email validation failed for: ' . $user_email );
			}
		} else {
			error_log( 'OpenEdX Debug: No user_email parameter in URL' );
		}
	}

	/**
	 * Prefill checkout field values with stored email.
	 *
	 * Hooked to 'woocommerce_checkout_get_value' filter.
	 *
	 * @since    2.2.0
	 * @param mixed  $value The current field value.
	 * @param string $input The field key.
	 * @return mixed The prefilled value or original value.
	 */
	public function prefill_checkout_fields( $value, $input ) {
		// Only log for billing_email field to reduce noise.
		if ( 'billing_email' === $input ) {
			error_log( 'OpenEdX Debug: prefill_checkout_fields() called for billing_email' );
			error_log( 'OpenEdX Debug: Current value: ' . ( $value ? $value : 'EMPTY' ) );
		}

		// Only prefill if checkout is not being processed.
		if ( is_admin() || defined( 'DOING_AJAX' ) ) {
			return $value;
		}

		// Try to get stored email from multiple sources.
		$stored_email = '';

		// First, try WooCommerce session.
		if ( function_exists( 'WC' ) && WC()->session ) {
			$stored_email = WC()->session->get( self::SESSION_KEY );
			if ( 'billing_email' === $input ) {
				error_log( 'OpenEdX Debug: Email from WC session: ' . ( $stored_email ? $stored_email : 'EMPTY' ) );
			}
		}

		// Fallback to cookie if session doesn't have it.
		if ( empty( $stored_email ) && isset( $_COOKIE[ self::SESSION_KEY ] ) ) {
			$stored_email = sanitize_email( wp_unslash( $_COOKIE[ self::SESSION_KEY ] ) );
			if ( 'billing_email' === $input ) {
				error_log( 'OpenEdX Debug: Email from cookie: ' . $stored_email );
			}
		}

		// If no stored email, return original value.
		if ( empty( $stored_email ) ) {
			if ( 'billing_email' === $input ) {
				error_log( 'OpenEdX Debug: No stored email found' );
			}
			return $value;
		}

		// Prefill billing email field.
		if ( 'billing_email' === $input && empty( $value ) ) {
			error_log( 'OpenEdX Debug: PREFILLING email with: ' . $stored_email );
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
		error_log( 'OpenEdX Debug: Clearing stored email after order #' . $order_id );

		// Clear from WooCommerce session.
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->__unset( self::SESSION_KEY );
		}

		// Clear cookie.
		setcookie( self::SESSION_KEY, '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
		unset( $_COOKIE[ self::SESSION_KEY ] );

		error_log( 'OpenEdX Debug: Email cleared' );
	}
}
