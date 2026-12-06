<?php
/**
 * Post content widget.
 *
 * @package DigiPro
 */

namespace DigiPro\Widgets;

use DigiPro\Base\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * Class Post_Content
 */
final class Post_Content extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-post-content';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post Content', 'digi-pro-element' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-content';
	}

	/**
	 * Widget keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'post', 'content', 'excerpt', 'digi' );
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
				'label' => __( 'Content', 'digi-pro-element' ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'content',
				'options' => array(
					'content' => __( 'Full Content', 'digi-pro-element' ),
					'excerpt' => __( 'Excerpt', 'digi-pro-element' ),
				),
			)
		);

		$this->add_control(
			'excerpt_length',
			array(
				'label'       => __( 'Excerpt Length (words)', 'digi-pro-element' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 200,
				'step'        => 1,
				'description' => __( 'Set to 0 to use the theme excerpt length.', 'digi-pro-element' ),
				'condition'   => array(
					'source' => 'excerpt',
				),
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

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'content_typography',
				'selector' => '{{WRAPPER}} .digi-post-content',
			)
		);

		$this->add_control(
			'content_color',
			array(
				'label'     => __( 'Color', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-content' => 'color: {{VALUE}};',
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

		$source = isset( $settings['source'] ) ? $settings['source'] : 'content';

		if ( 'excerpt' === $source ) {
			$excerpt = get_the_excerpt( $post_id );

			if ( '' === trim( (string) $excerpt ) ) {
				$this->render_empty_notice( __( 'This post has no excerpt.', 'digi-pro-element' ) );
				return;
			}

			$length = isset( $settings['excerpt_length'] ) && is_scalar( $settings['excerpt_length'] ) ? absint( $settings['excerpt_length'] ) : 0;

			if ( $length > 0 ) {
				$excerpt = wp_trim_words( $excerpt, $length, '&hellip;' );
			}

			printf(
				'<div class="digi-post-content digi-post-content--excerpt">%s</div>',
				wp_kses_post( wpautop( $excerpt ) )
			);
			return;
		}

		$content = get_post_field( 'post_content', $post_id );

		// Run the full content pipeline even when post_content is empty so
		// Elementor can inject builder data stored only in its own meta.
		$content = apply_filters( 'the_content', $content );

		if ( '' === trim( (string) $content ) ) {
			$this->render_empty_notice( __( 'This post has no content.', 'digi-pro-element' ) );
			return;
		}

		$content = str_replace( ']]>', ']]&gt;', $content );

		echo '<div class="digi-post-content">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content is a trusted WordPress filter pipeline.
	}
}
