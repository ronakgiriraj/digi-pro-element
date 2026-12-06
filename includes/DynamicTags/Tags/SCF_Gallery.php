<?php
/**
 * SCF gallery dynamic tag.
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
 * Class SCF_Gallery
 */
final class SCF_Gallery extends Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-scf-gallery';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'SCF Gallery', 'digi-pro-element' );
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
		return array( DynamicTags_Module::GALLERY_CATEGORY );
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
				'options'     => Field_Helper::get_select_options( array( 'gallery' ) ),
				'groups'      => Field_Helper::get_select_groups( array( 'gallery' ) ),
				'label_block' => true,
				'default'     => '',
			)
		);

		$this->add_control(
			'digi_fallback_gallery',
			array(
				'label' => __( 'Fallback Gallery', 'digi-pro-element' ),
				'type'  => Controls_Manager::GALLERY,
			)
		);
	}

	/**
	 * Get gallery images as Elementor-compatible ID items.
	 *
	 * @param array $options Optional options.
	 * @return array
	 */
	protected function get_value( array $options = array() ) {
		unset( $options );

		$field_key = (string) $this->get_settings( 'digi_field' );
		$source    = (string) $this->get_settings( 'digi_source' );
		$post_id   = 'options' === $source ? 'option' : null;
		$value     = '' !== $field_key ? Field_Helper::get_value( $field_key, $post_id ) : array();
		$images    = $this->normalize_gallery( $value );

		if ( empty( $images ) ) {
			$images = $this->normalize_gallery( $this->get_settings( 'digi_fallback_gallery' ) );
		}

		return $images;
	}

	/**
	 * Normalize gallery values to [ ['id' => 123], ... ].
	 *
	 * @param mixed $value Raw gallery value.
	 * @return array
	 */
	private function normalize_gallery( $value ) {
		if ( empty( $value ) ) {
			return array();
		}

		if ( ! is_array( $value ) ) {
			$value = array( $value );
		}

		$images = array();

		foreach ( $value as $item ) {
			$id = 0;

			if ( is_numeric( $item ) ) {
				$id = absint( $item );
			} elseif ( is_string( $item ) ) {
				$id = absint( attachment_url_to_postid( $item ) );
			} elseif ( is_array( $item ) ) {
				$id = isset( $item['ID'] ) ? absint( $item['ID'] ) : ( isset( $item['id'] ) ? absint( $item['id'] ) : 0 );

				if ( ! $id && ! empty( $item['url'] ) ) {
					$id = absint( attachment_url_to_postid( $item['url'] ) );
				}
			}

			if ( $id ) {
				$images[ $id ] = array( 'id' => $id );
			}
		}

		return array_values( $images );
	}
}
