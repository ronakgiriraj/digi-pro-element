<?php
/**
 * Secure Custom Fields helper.
 *
 * @package DigiPro
 */

namespace DigiPro\DynamicTags;

defined( 'ABSPATH' ) || exit;

/**
 * Class Field_Helper
 *
 * Collects SCF/ACF fields into grouped options for Elementor controls and
 * resolves field values for dynamic tags.
 */
final class Field_Helper {

	/**
	 * Cached grouped fields.
	 *
	 * @var array|null
	 */
	private static $grouped = null;

	/**
	 * Cached field metadata keyed by field key.
	 *
	 * @var array
	 */
	private static $fields_by_key = array();

	/**
	 * Get all SCF fields grouped by field group.
	 *
	 * @return array
	 */
	public static function get_grouped_fields() {
		if ( null !== self::$grouped ) {
			return self::$grouped;
		}

		self::$grouped = array();

		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return self::$grouped;
		}

		$groups = acf_get_field_groups();

		if ( ! is_array( $groups ) ) {
			return self::$grouped;
		}

		foreach ( $groups as $group ) {
			if ( empty( $group['key'] ) ) {
				continue;
			}

			$fields = acf_get_fields( $group );

			if ( empty( $fields ) || ! is_array( $fields ) ) {
				continue;
			}

			$group_title = ! empty( $group['title'] ) ? (string) $group['title'] : __( 'Untitled group', 'digi-pro-element' );
			$group_key   = sanitize_key( (string) $group['key'] );

			self::$grouped[ $group_key ] = array(
				'title'  => $group_title,
				'fields' => array(),
			);

			foreach ( $fields as $field ) {
				if ( empty( $field['key'] ) || empty( $field['type'] ) ) {
					continue;
				}

				$label = ! empty( $field['label'] ) ? (string) $field['label'] : (string) $field['name'];

				self::$grouped[ $group_key ]['fields'][ $field['key'] ] = array(
					'label' => $label,
					'type'  => (string) $field['type'],
					'name'  => ! empty( $field['name'] ) ? (string) $field['name'] : '',
				);

				self::$fields_by_key[ $field['key'] ] = self::$grouped[ $group_key ]['fields'][ $field['key'] ];
			}
		}

		return self::$grouped;
	}

	/**
	 * Whether at least one SCF field exists.
	 *
	 * @return bool
	 */
	public static function has_fields() {
		$grouped = self::get_grouped_fields();

		foreach ( $grouped as $group ) {
			if ( ! empty( $group['fields'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Build grouped options for Elementor's SELECT control.
	 *
	 * Elementor renders the `groups` setting as <optgroup> elements. A flat
	 * `options` fallback is also provided by get_select_options().
	 *
	 * @param array $allowed_types Optional field type whitelist.
	 * @return array
	 */
	public static function get_select_groups( array $allowed_types = array() ) {
		$grouped = self::get_grouped_fields();
		$groups  = array(
			array(
				'label'   => __( 'Select a field', 'digi-pro-element' ),
				'options' => array(
					'' => __( '— Select a field —', 'digi-pro-element' ),
				),
			),
		);

		foreach ( $grouped as $group ) {
			$options = array();

			foreach ( $group['fields'] as $field_key => $field ) {
				if ( ! empty( $allowed_types ) && ! in_array( $field['type'], $allowed_types, true ) ) {
					continue;
				}

				$options[ $field_key ] = $field['label'];
			}

			if ( ! empty( $options ) ) {
				$groups[] = array(
					'label'   => esc_html( $group['title'] ),
					'options' => array_map( 'esc_html', $options ),
				);
			}
		}

		return $groups;
	}

	/**
	 * Build flat Elementor SELECT options with group-prefixed labels.
	 *
	 * Field keys are unique, so they are safe to use as option values. This is
	 * also a fallback if an Elementor version does not render optgroups.
	 *
	 * @param array $allowed_types Optional field type whitelist.
	 * @return array
	 */
	public static function get_select_options( array $allowed_types = array() ) {
		$grouped = self::get_grouped_fields();
		$options = array(
			'' => __( '— Select a field —', 'digi-pro-element' ),
		);

		foreach ( $grouped as $group ) {
			foreach ( $group['fields'] as $field_key => $field ) {
				if ( ! empty( $allowed_types ) && ! in_array( $field['type'], $allowed_types, true ) ) {
					continue;
				}

				$options[ $field_key ] = sprintf(
					/* translators: 1: field group title, 2: field label. */
					__( '%1$s — %2$s', 'digi-pro-element' ),
					esc_html( $group['title'] ),
					esc_html( $field['label'] )
				);
			}
		}

		return $options;
	}

	/**
	 * Get field metadata by key.
	 *
	 * @param string $field_key SCF field key.
	 * @return array
	 */
	public static function get_field( $field_key ) {
		self::get_grouped_fields();

		return isset( self::$fields_by_key[ $field_key ] ) ? self::$fields_by_key[ $field_key ] : array();
	}

	/**
	 * Get field type by key.
	 *
	 * @param string $field_key SCF field key.
	 * @return string
	 */
	public static function get_field_type( $field_key ) {
		$field = self::get_field( $field_key );

		return isset( $field['type'] ) ? $field['type'] : '';
	}

	/**
	 * Resolve an SCF field value.
	 *
	 * @param string   $field_key SCF field key or name.
	 * @param int|null $post_id   Optional post ID.
	 * @param bool     $format    Whether to return formatted values.
	 * @return mixed
	 */
	public static function get_value( $field_key, $post_id = null, $format = true ) {
		if ( ! function_exists( 'get_field' ) ) {
			return null;
		}

		if ( null === $post_id ) {
			$post_id = self::get_post_id();
		}

		return get_field( $field_key, $post_id, $format );
	}

	/**
	 * Get the current post ID for field resolution.
	 *
	 * @return int
	 */
	public static function get_post_id() {
		$post_id = get_the_ID();

		if ( ! $post_id ) {
			$post_id = get_queried_object_id();
		}

		return absint( $post_id );
	}
}
