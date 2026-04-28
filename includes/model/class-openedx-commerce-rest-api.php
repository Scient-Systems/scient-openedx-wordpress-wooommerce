<?php
/**
 * Register custom post meta fields for REST API
 *
 * Enables OpenEdX custom fields to be accessible and modifiable
 * via the WordPress and WooCommerce REST APIs.
 *
 * @category   Model
 * @package    WordPress
 * @subpackage Openedx_Commerce
 * @since      2.0.0
 */

namespace OpenedX_Commerce\model;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class for registering custom post meta with REST API support.
 */
class Openedx_Commerce_Rest_Api {

	/**
	 * Register all product meta fields for REST API access.
	 *
	 * This uses register_rest_field() to properly integrate with
	 * WooCommerce's custom REST controller, ensuring fields are
	 * accessible and modifiable via REST API requests.
	 *
	 * @return void
	 */
	public function register_product_meta() {
		// Register is_openedx_course field.
		register_rest_field(
			'product',
			'is_openedx_course',
			array(
				'get_callback'    => array( $this, 'get_openedx_course_meta' ),
				'update_callback' => array( $this, 'update_openedx_course_meta' ),
				'schema'          => array(
					'description' => 'Whether this product is an OpenEdX course',
					'type'        => 'string',
					'enum'        => array( 'yes', 'no' ),
					'context'     => array( 'view', 'edit' ),
				),
			)
		);

		// Register _course_id field.
		register_rest_field(
			'product',
			'_course_id',
			array(
				'get_callback'    => array( $this, 'get_course_id_meta' ),
				'update_callback' => array( $this, 'update_course_id_meta' ),
				'schema'          => array(
					'description' => 'OpenEdX course ID (e.g., course-v1:org+course+run)',
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
			)
		);

		// Register _mode field.
		register_rest_field(
			'product',
			'_mode',
			array(
				'get_callback'    => array( $this, 'get_mode_meta' ),
				'update_callback' => array( $this, 'update_mode_meta' ),
				'schema'          => array(
					'description' => 'OpenEdX enrollment mode (e.g., verified, audit, honor)',
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
			)
		);
	}

	/**
	 * Get is_openedx_course meta value.
	 *
	 * @param array $product Product array.
	 * @return string
	 */
	public function get_openedx_course_meta( $product ) {
		if ( isset( $product['id'] ) ) {
			return get_post_meta( $product['id'], 'is_openedx_course', true );
		}
		return '';
	}

	/**
	 * Update is_openedx_course meta value.
	 *
	 * @param string $value Meta value.
	 * @param object $product Product object.
	 * @param string $field_name Field name.
	 * @return bool
	 */
	public function update_openedx_course_meta( $value, $product, $field_name ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return false;
		}
		$product_id = $this->get_product_id( $product );
		if ( $product_id ) {
			return update_post_meta( $product_id, 'is_openedx_course', sanitize_text_field( $value ) );
		}
		return false;
	}

	/**
	 * Get _course_id meta value.
	 *
	 * @param array $product Product array.
	 * @return string
	 */
	public function get_course_id_meta( $product ) {
		if ( isset( $product['id'] ) ) {
			return get_post_meta( $product['id'], '_course_id', true );
		}
		return '';
	}

	/**
	 * Update _course_id meta value.
	 *
	 * @param string $value Meta value.
	 * @param object $product Product object.
	 * @param string $field_name Field name.
	 * @return bool
	 */
	public function update_course_id_meta( $value, $product, $field_name ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return false;
		}
		$product_id = $this->get_product_id( $product );
		if ( $product_id ) {
			return update_post_meta( $product_id, '_course_id', sanitize_text_field( $value ) );
		}
		return false;
	}

	/**
	 * Get _mode meta value.
	 *
	 * @param array $product Product array.
	 * @return string
	 */
	public function get_mode_meta( $product ) {
		if ( isset( $product['id'] ) ) {
			return get_post_meta( $product['id'], '_mode', true );
		}
		return '';
	}

	/**
	 * Update _mode meta value.
	 *
	 * @param string $value Meta value.
	 * @param object $product Product object.
	 * @param string $field_name Field name.
	 * @return bool
	 */
	public function update_mode_meta( $value, $product, $field_name ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return false;
		}
		$product_id = $this->get_product_id( $product );
		if ( $product_id ) {
			return update_post_meta( $product_id, '_mode', sanitize_text_field( $value ) );
		}
		return false;
	}

	/**
	 * Helper function to get product ID from various object types.
	 *
	 * @param mixed $product Product object or WC_Product instance.
	 * @return int|false Product ID or false if not found.
	 */
	private function get_product_id( $product ) {
		if ( is_object( $product ) && isset( $product->ID ) ) {
			return $product->ID;
		} elseif ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
			return $product->get_id();
		} elseif ( is_array( $product ) && isset( $product['id'] ) ) {
			return $product['id'];
		}
		return false;
	}

	/**
	 * Register enrollment custom post type meta fields for REST API.
	 *
	 * Makes enrollment request metadata accessible via REST API,
	 * allowing external systems to query and manage enrollments.
	 *
	 * @return void
	 */
	public function register_enrollment_meta() {
		$enrollment_fields = array(
			'course_id'               => 'OpenEdX course ID',
			'email'                   => 'Student email address for enrollment',
			'mode'                    => 'Enrollment mode (e.g., verified, audit, honor)',
			'order_id'                => 'Associated WooCommerce order ID',
			'enrollment_request_type' => 'Type of request: enroll or unenroll',
			'is_active'               => 'Whether the enrollment is currently active',
		);

		foreach ( $enrollment_fields as $field_name => $description ) {
			register_rest_field(
				'openedx_enrollment',
				$field_name,
				array(
					'get_callback'    => function( $post ) use ( $field_name ) {
						if ( isset( $post['id'] ) ) {
							$value = get_post_meta( $post['id'], $field_name, true );
							return 'is_active' === $field_name ? (bool) $value : $value;
						}
						return '';
					},
					'update_callback' => function( $value, $post ) use ( $field_name ) {
						if ( current_user_can( 'edit_posts' ) ) {
							$post_id = $this->get_product_id( $post );
							if ( $post_id ) {
								return update_post_meta( $post_id, $field_name, $value );
							}
						}
						return false;
					},
					'schema'          => array(
						'description' => $description,
						'type'        => 'is_active' === $field_name ? 'boolean' : 'string',
						'context'     => array( 'view', 'edit' ),
					),
				)
			);
		}
	}
}
