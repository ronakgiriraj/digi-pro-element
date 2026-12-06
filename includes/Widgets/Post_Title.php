<?php
/**
 * Post title widget.
 *
 * @package DigiPro
 */

namespace DigiPro\Widgets;

use DigiPro\Base\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * Class Post_Title
 */
final class Post_Title extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-post-title';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post Title', 'digi-pro-element' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-heading';
	}

	/**
	 * Widget keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'post', 'title', 'heading', 'digi' );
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
			'title_override',
			array(
				'label'       => __( 'Title', 'digi-pro-element' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Leave empty to use the current post title', 'digi-pro-element' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML Tag', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h1',
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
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

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .digi-post-title, {{WRAPPER}} .digi-post-title a',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-title, {{WRAPPER}} .digi-post-title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_hover_color',
			array(
				'label'     => __( 'Link Hover Color', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-title a:hover' => 'color: {{VALUE}};',
				),
				'condition' => array(
					'link' => 'yes',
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
		$title    = isset( $settings['title_override'] ) && is_scalar( $settings['title_override'] ) ? trim( (string) $settings['title_override'] ) : '';

		if ( '' === $title && $post_id ) {
			$title = get_the_title( $post_id );
		}

		if ( '' === $title ) {
			$this->render_empty_notice( __( 'No post title is available for this view.', 'digi-pro-element' ) );
			return;
		}

		$tag  = $this->get_safe_tag( isset( $settings['tag'] ) ? $settings['tag'] : 'h1', array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), 'h1' );
		$link = ! empty( $settings['link'] ) && 'yes' === $settings['link'] && $post_id;

		echo '<' . tag_escape( $tag ) . ' class="digi-post-title">';

		if ( $link ) {
			printf(
				'<a href="%1$s">%2$s</a>',
				esc_url( get_permalink( $post_id ) ),
				wp_kses_post( $title )
			);
		} else {
			echo wp_kses_post( $title );
		}

		echo '</' . tag_escape( $tag ) . '>';
	}
}
