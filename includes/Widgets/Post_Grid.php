<?php
/**
 * Post grid widget.
 *
 * @package DigiPro
 */

namespace DigiPro\Widgets;

use DigiPro\Base\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * Class Post_Grid
 */
final class Post_Grid extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'digi-post-grid';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post Grid', 'digi-pro-element' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-posts-grid';
	}

	/**
	 * Widget keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'post', 'grid', 'loop', 'archive', 'cpt', 'digi' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'digi-pro-post-grid' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Query', 'digi-pro-element' ),
			)
		);

		$this->add_control(
			'post_type',
			array(
				'label'   => __( 'Post Type', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => $this->get_post_type_options(),
			)
		);

		$this->add_control(
			'posts_per_page',
			array(
				'label'   => __( 'Posts Per Page', 'digi-pro-element' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 6,
				'min'     => 1,
				'max'     => 50,
				'step'    => 1,
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order By', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'          => __( 'Date', 'digi-pro-element' ),
					'title'         => __( 'Title', 'digi-pro-element' ),
					'menu_order'    => __( 'Menu Order', 'digi-pro-element' ),
					'modified'      => __( 'Modified', 'digi-pro-element' ),
					'comment_count' => __( 'Comment Count', 'digi-pro-element' ),
					'rand'          => __( 'Random', 'digi-pro-element' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'Order', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'DESC',
				'options' => array(
					'DESC' => __( 'Descending', 'digi-pro-element' ),
					'ASC'  => __( 'Ascending', 'digi-pro-element' ),
				),
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy Filter', 'digi-pro-element' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => $this->get_taxonomy_options(),
			)
		);

		$this->add_control(
			'terms',
			array(
				'label'       => __( 'Term Slugs or IDs', 'digi-pro-element' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'news, updates', 'digi-pro-element' ),
				'description' => __( 'Comma-separated term slugs or numeric term IDs. Leave empty for all terms.', 'digi-pro-element' ),
				'condition'   => array(
					'taxonomy!' => '',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'digi-pro-element' ),
				'tab'   => Controls_Manager::TAB_LAYOUT,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'     => __( 'Columns', 'digi-pro-element' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '3',
				'options'   => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors' => array(
					'{{WRAPPER}} .digi-post-grid' => '--digi-grid-columns: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Gap', 'digi-pro-element' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array(
						'min' => 0,
						'max' => 100,
					),
					'rem' => array(
						'min' => 0,
						'max' => 6,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array(
					'{{WRAPPER}} .digi-post-grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Card Content', 'digi-pro-element' ),
			)
		);

		$this->add_control(
			'show_image',
			array(
				'label'        => __( 'Featured Image', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image Size', 'digi-pro-element' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => $this->get_image_size_options(),
				'condition' => array(
					'show_image' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Title', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML Tag', 'digi-pro-element' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'div'  => 'div',
					'span' => 'span',
				),
				'condition' => array(
					'show_title' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_excerpt',
			array(
				'label'        => __( 'Excerpt', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'excerpt_length',
			array(
				'label'     => __( 'Excerpt Length (words)', 'digi-pro-element' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 20,
				'min'       => 0,
				'max'       => 100,
				'step'      => 1,
				'condition' => array(
					'show_excerpt' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_meta',
			array(
				'label'        => __( 'Meta', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_date',
			array(
				'label'        => __( 'Date', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_meta' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_author',
			array(
				'label'        => __( 'Author', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_meta' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_pagination',
			array(
				'label'        => __( 'Pagination', 'digi-pro-element' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card Style', 'digi-pro-element' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => __( 'Background', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-grid__item' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'digi-pro-element' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .digi-post-grid__item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Border Radius', 'digi-pro-element' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 50,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .digi-post-grid__item' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Color', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-grid__title, {{WRAPPER}} .digi-post-grid__title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .digi-post-grid__title',
			)
		);

		$this->add_control(
			'excerpt_color',
			array(
				'label'     => __( 'Excerpt Color', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-grid__excerpt' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'meta_color',
			array(
				'label'     => __( 'Meta Color', 'digi-pro-element' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .digi-post-grid__meta' => 'color: {{VALUE}};',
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
		$settings        = $this->get_settings_for_display();
		$post_type       = isset( $settings['post_type'] ) && is_string( $settings['post_type'] ) ? sanitize_key( $settings['post_type'] ) : 'post';
		$public_types    = get_post_types( array( 'public' => true ), 'names' );
		$show_pagination = ! empty( $settings['show_pagination'] ) && 'yes' === $settings['show_pagination'];
		$paged           = max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) );

		if ( ! isset( $public_types[ $post_type ] ) ) {
			$post_type = 'post';
		}

		$args = $this->get_query_args(
			array(
				'post_type'      => $post_type,
				'posts_per_page' => isset( $settings['posts_per_page'] ) && is_scalar( $settings['posts_per_page'] ) ? absint( $settings['posts_per_page'] ) : 6,
				'orderby'        => isset( $settings['orderby'] ) ? $settings['orderby'] : 'date',
				'order'          => isset( $settings['order'] ) ? $settings['order'] : 'DESC',
				'paged'          => $paged,
				'no_found_rows'  => ! $show_pagination,
			)
		);

		$taxonomy = isset( $settings['taxonomy'] ) && is_string( $settings['taxonomy'] ) ? sanitize_key( $settings['taxonomy'] ) : '';

		if ( $taxonomy && taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( $post_type, $taxonomy ) ) {
			$raw_terms = isset( $settings['terms'] ) && is_scalar( $settings['terms'] ) ? (string) $settings['terms'] : '';
			$terms     = array_filter( array_map( 'trim', explode( ',', $raw_terms ) ) );

			if ( ! empty( $terms ) ) {
				$numeric = true;

				foreach ( $terms as $term ) {
					if ( ! ctype_digit( (string) $term ) ) {
						$numeric = false;
						break;
					}
				}

				$args['tax_query'] = array(
					array(
						'taxonomy' => $taxonomy,
						'field'    => $numeric ? 'term_id' : 'slug',
						'terms'    => $numeric ? array_map( 'absint', $terms ) : array_map( 'sanitize_title', $terms ),
					),
				);
			}
		}

		$query = new \WP_Query( $args );

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();
			$this->render_empty_notice( __( 'No posts matched this query.', 'digi-pro-element' ) );
			return;
		}

		$image_size = isset( $settings['image_size'] ) && is_string( $settings['image_size'] ) ? sanitize_key( $settings['image_size'] ) : 'medium_large';

		if ( 'full' !== $image_size && ! in_array( $image_size, get_intermediate_image_sizes(), true ) ) {
			$image_size = 'large';
		}

		$show_image   = ! empty( $settings['show_image'] ) && 'yes' === $settings['show_image'];
		$show_title   = ! empty( $settings['show_title'] ) && 'yes' === $settings['show_title'];
		$show_excerpt = ! empty( $settings['show_excerpt'] ) && 'yes' === $settings['show_excerpt'];
		$show_meta    = ! empty( $settings['show_meta'] ) && 'yes' === $settings['show_meta'];
		$show_date    = ! empty( $settings['show_date'] ) && 'yes' === $settings['show_date'];
		$show_author  = ! empty( $settings['show_author'] ) && 'yes' === $settings['show_author'];
		$title_tag    = $this->get_safe_tag( isset( $settings['title_tag'] ) ? $settings['title_tag'] : 'h2', array( 'h2', 'h3', 'h4', 'div', 'span' ), 'h2' );

		echo '<div class="digi-post-grid">';

		while ( $query->have_posts() ) {
			$query->the_post();
			$item_id = get_the_ID();

			echo '<article class="digi-post-grid__item">';

			if ( $show_image && has_post_thumbnail( $item_id ) ) {
				printf(
					'<a class="digi-post-grid__image" href="%1$s" aria-hidden="true" tabindex="-1">%2$s</a>',
					esc_url( get_permalink( $item_id ) ),
					get_the_post_thumbnail( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-generated safe image HTML.
						$item_id,
						$image_size,
						array(
							'class'    => 'digi-post-grid__img',
							'loading'  => 'lazy',
							'decoding' => 'async',
						)
					)
				);
			}

			echo '<div class="digi-post-grid__body">';

			if ( $show_title ) {
				$title = get_the_title( $item_id );

				if ( '' !== trim( (string) $title ) ) {
					printf(
						'<%1$s class="digi-post-grid__title"><a href="%2$s">%3$s</a></%1$s>',
						tag_escape( $title_tag ),
						esc_url( get_permalink( $item_id ) ),
						esc_html( $title )
					);
				}
			}

			if ( $show_excerpt ) {
				$excerpt = wp_strip_all_tags( get_the_excerpt( $item_id ) );

				if ( '' !== trim( (string) $excerpt ) ) {
					$length = isset( $settings['excerpt_length'] ) && is_scalar( $settings['excerpt_length'] ) ? absint( $settings['excerpt_length'] ) : 20;

					if ( $length > 0 ) {
						$excerpt = wp_trim_words( $excerpt, $length, '…' );
					}

					printf(
						'<p class="digi-post-grid__excerpt">%s</p>',
						wp_kses_post( $excerpt )
					);
				}
			}

			if ( $show_meta && ( $show_date || $show_author ) ) {
				echo '<div class="digi-post-grid__meta">';

				if ( $show_date ) {
					printf(
						'<time datetime="%1$s">%2$s</time>',
						esc_attr( get_the_date( 'c', $item_id ) ),
						esc_html( get_the_date( '', $item_id ) )
					);
				}

				if ( $show_author ) {
					$author_id = (int) get_post_field( 'post_author', $item_id );

					printf(
						'<span class="digi-post-grid__author">%s</span>',
						esc_html( get_the_author_meta( 'display_name', $author_id ) )
					);
				}

				echo '</div>';
			}

			echo '</div></article>';
		}

		wp_reset_postdata();

		echo '</div>';

		if ( $show_pagination && (int) $query->max_num_pages > 1 ) {
			$links = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%' ),
					'total'     => (int) $query->max_num_pages,
					'current'   => $paged,
					'mid_size'  => 1,
					'type'      => 'array',
					'prev_text' => is_rtl() ? '&rarr;' : '&larr;',
					'next_text' => is_rtl() ? '&larr;' : '&rarr;',
				)
			);

			if ( ! empty( $links ) ) {
				printf(
					'<nav class="digi-post-grid__pagination" aria-label="%s">',
					esc_attr__( 'Posts pagination', 'digi-pro-element' )
				);

				foreach ( $links as $link ) {
					echo wp_kses_post( $link );
				}

				echo '</nav>';
			}
		}
	}

	/**
	 * Public taxonomy options.
	 *
	 * @return array
	 */
	private function get_taxonomy_options() {
		$options = array(
			'' => __( 'All Taxonomies', 'digi-pro-element' ),
		);

		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			$options[ $taxonomy->name ] = $taxonomy->labels->singular_name;
		}

		return $options;
	}
}
