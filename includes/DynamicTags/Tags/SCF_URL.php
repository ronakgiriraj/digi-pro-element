<?php
/**
 * SCF URL dynamic tag.
 *
 * @package DigiPro
 */

namespace DigiPro\DynamicTags\Tags;

use DigiPro\DynamicTags\Field_Helper;
use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module as DynamicTags_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Class SCF_URL
 */
final class SCF_URL extends Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-scf-url';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'SCF URL', 'digi-pro-element' );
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
		return array( DynamicTags_Module::URL_CATEGORY );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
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
				'options'     => Field_Helper::get_select_options( array( 'url', 'link', 'file', 'page_link' ) ),
				'groups'      => Field_Helper::get_select_groups( array( 'url', 'link', 'file', 'page_link' ) ),
				'label_block' => true,
				'default'     => '',
			)
		);
	}

	/**
	 * Get a clean URL string.
	 *
	 * @param array $options Optional options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		unset( $options );

		$field_key = (string) $this->get_settings( 'digi_field' );

		if ( '' === $field_key ) {
			return '';
		}

		$source  = (string) $this->get_settings( 'digi_source' );
		$post_id = 'options' === $source ? 'option' : null;
		$url     = $this->extract_url( Field_Helper::get_value( $field_key, $post_id ) );

		return $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * Extract a URL from SCF url, link, file, and page_link values.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	private function extract_url( $value ) {
		if ( is_numeric( $value ) ) {
			$url = wp_get_attachment_url( absint( $value ) );

			return $url ? (string) $url : '';
		}

		if ( is_string( $value ) ) {
			return $value;
		}

		if ( is_array( $value ) ) {
			if ( ! empty( $value['url'] ) && is_scalar( $value['url'] ) ) {
				return (string) $value['url'];
			}

			if ( ! empty( $value['ID'] ) ) {
				$url = wp_get_attachment_url( absint( $value['ID'] ) );

				if ( $url ) {
					return (string) $url;
				}
			}

			if ( isset( $value[0] ) ) {
				return $this->extract_url( $value[0] );
			}
		}

		return '';
	}
}
