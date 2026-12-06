<?php
/**
 * SCF text dynamic tag.
 *
 * @package DigiPro
 */

namespace DigiPro\DynamicTags\Tags;

use DigiPro\DynamicTags\Field_Helper;
use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as DynamicTags_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Class SCF_Text
 */
final class SCF_Text extends Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-scf-text';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'SCF Text', 'digi-pro-element' );
	}

	/**
	 * Tag group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'digi-scf';
	}

	/**
	 * Tag categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( DynamicTags_Module::TEXT_CATEGORY );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$allowed_types = array( 'text', 'textarea', 'wysiwyg', 'number', 'email', 'select', 'radio', 'date_picker' );

		$this->add_control(
			'digi_source',
			array(
				'label'   => __( 'Source', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'current' => __( 'Current Post / Page', 'digi-pro-element' ),
					'options' => __( 'Site Options', 'digi-pro-element' ),
				),
				'default' => 'current',
			)
		);

		$this->add_control(
			'digi_field',
			array(
				'label'       => __( 'Field', 'digi-pro-element' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => Field_Helper::get_select_options( $allowed_types ),
				'groups'      => Field_Helper::get_select_groups( $allowed_types ),
				'label_block' => true,
				'default'     => '',
			)
		);

		$this->add_control(
			'before',
			array(
				'label'   => __( 'Before', 'digi-pro-element' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => false ),
			)
		);

		$this->add_control(
			'after',
			array(
				'label'   => __( 'After', 'digi-pro-element' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => false ),
			)
		);

		$this->add_control(
			'fallback',
			array(
				'label'   => __( 'Fallback', 'digi-pro-element' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => false ),
			)
		);
	}

	/**
	 * Suppress Elementor's default advanced section because this tag already
	 * registers explicit before/after/fallback controls.
	 *
	 * @return void
	 */
	protected function register_advanced_section() {}

	/**
	 * Render the field value.
	 *
	 * Before, after, and fallback are handled by Elementor's Tag::get_content().
	 *
	 * @return void
	 */
	public function render() {
		$field_key = (string) $this->get_settings( 'digi_field' );

		if ( '' === $field_key ) {
			return;
		}

		$source    = (string) $this->get_settings( 'digi_source' );
		$post_id   = 'options' === $source ? 'option' : null;
		$value     = Field_Helper::get_value( $field_key, $post_id );

		if ( null === $value || '' === $value || false === $value || array() === $value ) {
			return;
		}

		$type = Field_Helper::get_field_type( $field_key );

		if ( is_array( $value ) ) {
			$value = $this->flatten_array( $value );
		} elseif ( is_object( $value ) ) {
			$value = wp_json_encode( $value );
		}

		$value = (string) $value;

		if ( '' === $value ) {
			return;
		}

		if ( 'wysiwyg' === $type ) {
			echo wp_kses_post( $value );
		} elseif ( 'textarea' === $type ) {
			echo nl2br( esc_html( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_html() output plus safe line breaks.
		} else {
			echo esc_html( $value );
		}
	}

	/**
	 * Flatten simple SCF arrays into readable text.
	 *
	 * @param array $value Field value.
	 * @return string
	 */
	private function flatten_array( array $value ) {
		if ( isset( $value['url'] ) && is_scalar( $value['url'] ) ) {
			return (string) $value['url'];
		}

		if ( isset( $value['title'] ) && is_scalar( $value['title'] ) ) {
			return (string) $value['title'];
		}

		$flat = array();

		array_walk_recursive(
			$value,
			static function ( $item ) use ( &$flat ) {
				if ( is_scalar( $item ) ) {
					$flat[] = (string) $item;
				}
			}
		);

		return implode( ', ', array_filter( $flat, 'strlen' ) );
	}
}
