<?php
/**
 * Shared base widget.
 *
 * @package DigiPro
 */

namespace DigiPro\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Class Widget_Base
 *
 * Base class for all Digi Pro and client addon widgets.
 */
abstract class Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Default widget category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'digi-pro-widgets' );
	}

	/**
	 * Get the current post ID safely.
	 *
	 * Works inside Elementor template previews, singular views, and loops.
	 *
	 * @return int
	 */
	protected function get_current_post_id() {
		$post_id = get_the_ID();

		if ( ! $post_id ) {
			$post_id = get_queried_object_id();
		}

		return absint( $post_id );
	}

	/**
	 * Whether Elementor is currently in edit mode.
	 *
	 * @return bool
	 */
	protected function is_edit_mode() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->editor ) ) {
			return false;
		}

		return (bool) \Elementor\Plugin::$instance->editor->is_edit_mode();
	}

	/**
	 * Render a non-intrusive notice in the Elementor editor when data is empty.
	 *
	 * Nothing is printed on the frontend.
	 *
	 * @param string $message Notice text.
	 * @return void
	 */
	protected function render_empty_notice( $message ) {
		if ( ! $this->is_edit_mode() ) {
			return;
		}

		printf(
			'<div class="elementor-alert elementor-alert-info digi-pro-editor-notice">%s</div>',
			esc_html( $message )
		);
	}

	/**
	 * Build a safe WP_Query argument array for widget queries.
	 *
	 * @param array $args Custom query arguments.
	 * @return array
	 */
	protected function get_query_args( array $args = array() ) {
		$defaults = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 6,
			'paged'               => max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$args = wp_parse_args( $args, $defaults );

		$public_types = get_post_types( array( 'public' => true ), 'names' );

		if ( empty( $args['post_type'] ) || ! isset( $public_types[ $args['post_type'] ] ) ) {
			$args['post_type'] = 'post';
		}

		$args['post_status']    = 'publish';
		$args['posts_per_page'] = max( 1, min( 100, absint( $args['posts_per_page'] ) ) );
		$args['paged']          = max( 1, absint( $args['paged'] ) );

		$allowed_orderby = array( 'date', 'modified', 'title', 'ID', 'menu_order', 'rand', 'comment_count', 'author' );
		$orderby         = isset( $args['orderby'] ) ? (string) $args['orderby'] : 'date';

		$args['orderby'] = in_array( $orderby, $allowed_orderby, true ) ? $orderby : 'date';
		$args['order']   = isset( $args['order'] ) && 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';

		if ( ! empty( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
			$args['tax_query'] = $this->sanitize_tax_query( $args['tax_query'] );

			if ( empty( $args['tax_query'] ) ) {
				unset( $args['tax_query'] );
			}
		}

		return $args;
	}

	/**
	 * Sanitize a tax query before passing it to WP_Query.
	 *
	 * @param array $tax_query Raw tax query.
	 * @return array
	 */
	private function sanitize_tax_query( array $tax_query ) {
		$sanitized = array();

		foreach ( $tax_query as $clause ) {
			if ( ! is_array( $clause ) || empty( $clause['taxonomy'] ) ) {
				continue;
			}

			$taxonomy = sanitize_key( $clause['taxonomy'] );

			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$field = isset( $clause['field'] ) ? (string) $clause['field'] : 'slug';
			$field = in_array( $field, array( 'slug', 'term_id', 'id', 'name' ), true ) ? $field : 'slug';

			$terms = isset( $clause['terms'] ) ? $clause['terms'] : array();
			$terms = is_array( $terms ) ? $terms : array( $terms );
			$terms = array_filter( array_map( 'sanitize_text_field', $terms ) );

			if ( empty( $terms ) ) {
				continue;
			}

			$sanitized[] = array(
				'taxonomy' => $taxonomy,
				'field'    => $field,
				'terms'    => array_values( $terms ),
			);
		}

		if ( count( $sanitized ) > 1 ) {
			$sanitized['relation'] = 'AND';
		}

		return $sanitized;
	}

	/**
	 * Get public post type options.
	 *
	 * @return array
	 */
	protected function get_post_type_options() {
		$options = array();

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}

			$options[ $post_type->name ] = $post_type->labels->singular_name;
		}

		return $options;
	}

	/**
	 * Get registered image size options.
	 *
	 * @return array
	 */
	protected function get_image_size_options() {
		$options = array(
			'full' => __( 'Full', 'digi-pro-element' ),
		);

		foreach ( get_intermediate_image_sizes() as $size ) {
			$options[ $size ] = ucwords( str_replace( array( '-', '_' ), ' ', $size ) );
		}

		return $options;
	}

	/**
	 * Whitelist an HTML tag for safe dynamic rendering.
	 *
	 * @param string $tag      Requested tag.
	 * @param array  $allowed  Allowed tags.
	 * @param string $fallback Fallback tag.
	 * @return string
	 */
	protected function get_safe_tag( $tag, array $allowed, $fallback = 'div' ) {
		$tag = is_string( $tag ) ? strtolower( $tag ) : '';

		return in_array( $tag, $allowed, true ) ? $tag : $fallback;
	}
}
