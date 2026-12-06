<?php
/**
 * SCF image dynamic tag.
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
 * Class SCF_Image
 */
final class SCF_Image extends Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-scf-image';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'SCF Image', 'digi-pro-element' );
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
		return array( DynamicTags_Module::IMAGE_CATEGORY );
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
				'options'     => Field_Helper::get_select_options( array( 'image' ) ),
				'groups'      => Field_Helper::get_select_groups( array( 'image' ) ),
				'label_block' => true,
				'default'     => '',
			)
		);

		$this->add_control(
			'digi_fallback_image',
			array(
				'label' => __( 'Fallback Image', 'digi-pro-element' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	/**
	 * Get the image value.
	 *
	 * @param array $options Optional options.
	 * @return array|null
	 */
	protected function get_value( array $options = array() ) {
		unset( $options );

		$field_key = (string) $this->get_settings( 'digi_field' );
		$source    = (string) $this->get_settings( 'digi_source' );
		$post_id   = 'options' === $source ? 'option' : null;
		$value     = '' !== $field_key ? Field_Helper::get_value( $field_key, $post_id ) : null;
		$image     = $this->normalize_image( $value );

		if ( $image ) {
			return $image;
		}

		return $this->normalize_image( $this->get_settings( 'digi_fallback_image' ) );
	}

	/**
	 * Normalize Array, ID, and URL image formats to Elementor's image shape.
	 *
	 * @param mixed $value Raw SCF image value.
	 * @return array|null
	 */
	private function normalize_image( $value ) {
		$id  = 0;
		$url = '';

		if ( is_numeric( $value ) ) {
			$id  = absint( $value );
			$url = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
		} elseif ( is_string( $value ) ) {
			$url = esc_url_raw( $value );
			$id  = $url ? absint( attachment_url_to_postid( $url ) ) : 0;
		} elseif ( is_array( $value ) ) {
			$id = isset( $value['ID'] ) ? absint( $value['ID'] ) : ( isset( $value['id'] ) ? absint( $value['id'] ) : 0 );

			if ( ! empty( $value['url'] ) ) {
				$url = esc_url_raw( $value['url'] );
			}

			if ( ! $url && $id ) {
				$url = (string) wp_get_attachment_image_url( $id, 'full' );
			}

			if ( ! $id && $url ) {
				$id = absint( attachment_url_to_postid( $url ) );
			}
		}

		if ( ! $id && ! $url ) {
			return null;
		}

		return array(
			'id'  => $id,
			'url' => $url,
		);
	}
}
