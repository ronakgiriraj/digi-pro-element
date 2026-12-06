<?php
/**
 * Featured image widget.
 *
 * @package DigiPro
 */

namespace DigiPro\Widgets;

use DigiPro\Base\Widget_Base;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Featured_Image
 */
final class Featured_Image extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-featured-image';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Featured Image', 'digi-pro-element' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image';
	}

	/**
	 * Widget keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'post', 'image', 'thumbnail', 'featured', 'digi' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'digi-pro-widgets' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Image', 'digi-pro-element' ),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image Size', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => $this->get_image_size_options(),
			)
		);

		$this->add_control(
			'link',
			array(
				'label'        => __( 'Link to Post', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'digi-pro-element' ),
				'label_off'    => __( 'No', 'digi-pro-element' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'digi-pro-element' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'aspect_ratio',
			array(
				'label'     => __( 'Aspect Ratio', 'digi-pro-element' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => array(
					'auto'  => __( 'Auto', 'digi-pro-element' ),
					'1 / 1' => __( '1:1 (Square)', 'digi-pro-element' ),
					'4 / 3' => __( '4:3', 'digi-pro-element' ),
					'3 / 2' => __( '3:2', 'digi-pro-element' ),
					'16 / 9' => __( '16:9', 'digi-pro-element' ),
					'21 / 9' => __( '21:9', 'digi-pro-element' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .digi-featured-image__media' => 'aspect-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'border_radius',
			array(
				'label'      => __( 'Border Radius', 'digi-pro-element' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 0,
				),
				'selectors'  => array(
					'{{WRAPPER}} .digi-featured-image__media' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$post_id  = $this->get_current_post_id();

		if ( ! $post_id ) {
			$this->render_empty_notice( __( 'No post is available for this view.', 'digi-pro-element' ) );
			return;
		}

		$attachment_id = get_post_thumbnail_id( $post_id );

		if ( ! $attachment_id ) {
			$this->render_empty_notice( __( 'This post has no featured image.', 'digi-pro-element' ) );
			return;
		}

		$size = isset( $settings['image_size'] ) && is_string( $settings['image_size'] ) ? sanitize_key( $settings['image_size'] ) : 'large';

		if ( 'full' !== $size && ! in_array( $size, get_intermediate_image_sizes(), true ) ) {
			$size = 'large';
		}

		$image = wp_get_attachment_image(
			$attachment_id,
			$size,
			false,
			array(
				'class'    => 'digi-featured-image__img',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);

		if ( ! $image ) {
			$this->render_empty_notice( __( 'The featured image could not be loaded.', 'digi-pro-element' ) );
			return;
		}

		$link  = ! empty( $settings['link'] ) && 'yes' === $settings['link'];
		$class = 'digi-featured-image';

		if ( ! empty( $settings['aspect_ratio'] ) && 'auto' !== $settings['aspect_ratio'] ) {
			$class .= ' digi-featured-image--fixed';
		}

		printf( '<figure class="%s">', esc_attr( $class ) );

		if ( $link ) {
			printf( '<a class="digi-featured-image__link" href="%s">', esc_url( get_permalink( $post_id ) ) );
		}

		echo '<span class="digi-featured-image__media">' . $image . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image returns safe HTML.

		if ( $link ) {
			echo '</a>';
		}

		echo '</figure>';
	}
}
