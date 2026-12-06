<?php
/**
 * Theme builder frontend renderer.
 *
 * @package DigiPro
 */

namespace DigiPro\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Renderer
 *
 * Resolves matching theme templates and replaces the active theme's header,
 * footer, single, archive, and 404 output.
 */
final class Renderer {

	/**
	 * Active template IDs keyed by template type.
	 *
	 * @var array
	 */
	private $active = array(
		'header'  => 0,
		'footer'  => 0,
		'single'  => 0,
		'archive' => 0,
		'404'     => 0,
	);

	/**
	 * Whether templates have been resolved for this request.
	 *
	 * @var bool
	 */
	private $detected = false;

	/**
	 * Re-entry guard while loading a theme template silently.
	 *
	 * @var bool
	 */
	private $silent_loading = false;

	/**
	 * Current template type for filters.
	 *
	 * @var string
	 */
	private $current_type = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp', array( $this, 'detect' ), 20 );
		add_filter( 'template_include', array( $this, 'template_include' ), 99 );
		add_action( 'get_header', array( $this, 'override_header' ), 10 );
		add_action( 'get_footer', array( $this, 'override_footer' ), 10 );
		add_filter( 'render_block', array( $this, 'filter_block_template_part' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 20 );
	}

	/**
	 * Whether the active theme is a block theme (FSE).
	 *
	 * @return bool
	 */
	private function is_block_theme() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/**
	 * Resolve all matching templates for the current request.
	 *
	 * @return void
	 */
	public function detect() {
		if ( $this->detected ) {
			return;
		}

		$this->detected = true;

		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( is_embed() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		// Template editing/preview requests must never apply theme templates recursively.
		if ( is_singular( CPT::POST_TYPE ) ) {
			return;
		}

		$templates = $this->get_templates();

		if ( empty( $templates ) ) {
			return;
		}

		$matches = array(
			'header'  => array(),
			'footer'  => array(),
			'single'  => array(),
			'archive' => array(),
			'404'     => array(),
		);

		foreach ( $templates as $template ) {
			$type = $template['type'];

			if ( ! isset( $matches[ $type ] ) || $template['disabled'] ) {
				continue;
			}

			if ( $this->matches_request( $type, $template ) ) {
				$matches[ $type ][] = $template;
			}
		}

		foreach ( $matches as $type => $items ) {
			if ( empty( $items ) ) {
				continue;
			}

			usort(
				$items,
				static function ( $a, $b ) {
					if ( (int) $a['priority'] === (int) $b['priority'] ) {
						return (int) $b['id'] <=> (int) $a['id'];
					}

					return (int) $b['priority'] <=> (int) $a['priority'];
				}
			);

			/**
			 * Filter the winning template ID for a template type.
			 *
			 * @param int   $template_id Template post ID.
			 * @param string $type       Template type (header, footer, single, archive, 404).
			 * @param array $items       All matching templates, sorted by priority.
			 */
			$winning_id = apply_filters( 'digi_pro/theme_builder/template_id', $items[0]['id'], $type, $items );

			$this->active[ $type ] = is_scalar( $winning_id ) ? absint( $winning_id ) : 0;
		}

		/**
		 * Filter the complete active template map.
		 *
		 * @param array $active Active template IDs keyed by type.
		 */
		$filtered_active = apply_filters( 'digi_pro/theme_builder/active_templates', $this->active );

		if ( is_array( $filtered_active ) ) {
			$this->active = $filtered_active;
		}
	}

	/**
	 * Get all published theme templates.
	 *
	 * @return array
	 */
	private function get_templates() {
		$posts = get_posts(
			array(
				'post_type'        => CPT::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);

		$templates = array();

		foreach ( $posts as $post ) {
			$raw_type = get_post_meta( $post->ID, Conditions::META_TYPE, true );
			$type     = is_string( $raw_type ) ? sanitize_key( $raw_type ) : '';

			if ( ! in_array( $type, array( 'header', 'footer', 'single', 'archive', '404' ), true ) ) {
				continue;
			}

			$raw_location = get_post_meta( $post->ID, Conditions::META_LOCATION, true );
			$location     = is_string( $raw_location ) ? sanitize_key( $raw_location ) : '';
			$raw_post_type = get_post_meta( $post->ID, Conditions::META_POST_TYPE, true );
			$post_type     = is_string( $raw_post_type ) ? sanitize_key( $raw_post_type ) : '';
			$raw_priority  = get_post_meta( $post->ID, Conditions::META_PRIORITY, true );
			$priority      = is_scalar( $raw_priority ) && '' !== (string) $raw_priority ? absint( $raw_priority ) : 10;
			$raw_pages     = get_post_meta( $post->ID, Conditions::META_PAGES, true );
			$pages         = is_array( $raw_pages ) ? array_values( array_filter( array_map( 'absint', $raw_pages ) ) ) : array();
			$raw_layout    = get_post_meta( $post->ID, Conditions::META_PAGE_LAYOUT, true );
			$page_layout   = is_string( $raw_layout ) ? sanitize_key( $raw_layout ) : '';

			$templates[] = array(
				'id'          => (int) $post->ID,
				'type'        => $type,
				'location'    => $location ? $location : 'disabled',
				'post_type'   => $post_type,
				'pages'       => $pages,
				'page_layout' => $page_layout,
				'priority'    => $priority,
				'disabled'    => 'disabled' === $location || '' === $location,
			);
		}

		return $templates;
	}

	/**
	 * Check whether a template matches the current request.
	 *
	 * @param string $type     Template type.
	 * @param array  $template Template data.
	 * @return bool
	 */
	private function matches_request( $type, array $template ) {
		switch ( $type ) {
			case 'single':
				if ( ! is_singular() ) {
					return false;
				}
				break;

			case 'archive':
				if ( ! is_archive() && ! is_home() && ! is_search() ) {
					return false;
				}
				break;

			case '404':
				if ( ! is_404() ) {
					return false;
				}
				break;
		}

		return $this->location_matches( $template );
	}

	/**
	 * Check a template's display location.
	 *
	 * @param array $template Template data.
	 * @return bool
	 */
	private function location_matches( array $template ) {
		$location = $template['location'];

		switch ( $location ) {
			case 'entire_site':
				return true;

			case 'all_singular':
				return is_singular();

			case 'post_type':
				if ( empty( $template['post_type'] ) || ! post_type_exists( $template['post_type'] ) ) {
					return false;
				}

				if ( is_singular( $template['post_type'] ) || is_post_type_archive( $template['post_type'] ) ) {
					return true;
				}

				$term = get_queried_object();

				return $term instanceof \WP_Term && is_object_in_taxonomy( $template['post_type'], $term->taxonomy );

			case 'specific_pages':
				if ( ! is_singular( 'page' ) ) {
					return false;
				}

				$page_id = absint( get_queried_object_id() );

				return $page_id && in_array( $page_id, $template['pages'] ?? array(), true );

			case 'page_layout':
				if ( ! is_singular( 'page' ) || empty( $template['page_layout'] ) ) {
					return false;
				}

				$page_id     = absint( get_queried_object_id() );
				$page_layout = $page_id ? sanitize_key( (string) get_post_meta( $page_id, Conditions::META_PAGE_LAYOUT, true ) ) : '';
				$page_layout = $page_layout ? $page_layout : 'default';

				return $page_layout === $template['page_layout'];

			case 'all_archives':
				return is_archive() || is_home() || is_search();

			case 'page_404':
				return is_404();

			case 'disabled':
			default:
				return false;
		}
	}

	/**
	 * Get an active template ID by type.
	 *
	 * @param string $type Template type.
	 * @return int
	 */
	public function get_active_template( $type ) {
		return isset( $this->active[ $type ] ) ? absint( $this->active[ $type ] ) : 0;
	}

	/**
	 * Get the template ID that should replace the main template.
	 *
	 * @return int
	 */
	public function get_current_template_id() {
		if ( is_404() && $this->get_active_template( '404' ) ) {
			return $this->get_active_template( '404' );
		}

		if ( ( is_archive() || is_home() || is_search() ) && $this->get_active_template( 'archive' ) ) {
			return $this->get_active_template( 'archive' );
		}

		if ( is_singular() && $this->get_active_template( 'single' ) ) {
			return $this->get_active_template( 'single' );
		}

		return 0;
	}

	/**
	 * Get the current template type.
	 *
	 * @return string
	 */
	public function get_current_type() {
		return $this->current_type;
	}

	/**
	 * Swap the main template for the theme builder canvas.
	 *
	 * @param string $template Current template path.
	 * @return string
	 */
	public function template_include( $template ) {
		if ( is_admin() || is_embed() || is_feed() || wp_doing_ajax() ) {
			return $template;
		}

		if ( is_singular( CPT::POST_TYPE ) ) {
			return $template;
		}

		$template_id = $this->get_current_template_id();

		if ( ! $template_id ) {
			return $template;
		}

		if ( is_404() ) {
			$this->current_type = '404';
		} elseif ( is_archive() || is_home() || is_search() ) {
			$this->current_type = 'archive';
		} else {
			$this->current_type = 'single';
		}

		/**
		 * Filter the theme builder canvas path.
		 *
		 * @param string $path        Absolute path to the canvas template.
		 * @param string $type        Template type.
		 * @param int    $template_id Template post ID.
		 */
		$path = apply_filters(
			'digi_pro/theme_builder/template_path',
			DIGI_PRO_ELEMENT_PATH . 'templates/canvas.php',
			$this->current_type,
			$template_id
		);

		return is_string( $path ) && is_readable( $path ) ? $path : $template;
	}

	/**
	 * Replace the theme header via the get_header hook.
	 *
	 * The theme header template is loaded once and discarded so WordPress does
	 * not load it a second time, while wp_head() and wp_body_open() run exactly
	 * once from our replacement header.
	 *
	 * @param string|null $name Header name.
	 * @return void
	 */
	public function override_header( $name = null ) {
		if ( $this->silent_loading || is_admin() || wp_doing_ajax() || is_embed() || is_feed() || $this->is_block_theme() ) {
			return;
		}

		if ( is_singular( CPT::POST_TYPE ) ) {
			return;
		}

		$template_id = $this->get_active_template( 'header' );

		if ( ! $template_id ) {
			return;
		}

		$header_path = apply_filters(
			'digi_pro/theme_builder/header_path',
			DIGI_PRO_ELEMENT_PATH . 'templates/header.php',
			$template_id
		);

		if ( ! is_string( $header_path ) || ! is_readable( $header_path ) ) {
			return;
		}

		include $header_path;

		do_action( 'digi_pro/theme_builder/after_header', $template_id );

		// wp_head() and wp_body_open() already ran in our replacement header.
		remove_all_actions( 'wp_head' );
		remove_all_actions( 'wp_body_open' );

		$templates = array();
		$name      = (string) $name;

		if ( '' !== $name ) {
			$templates[] = "header-{$name}.php";
		}

		$templates[] = 'header.php';

		$this->silently_load_theme_template( $templates );
	}

	/**
	 * Replace the theme footer via the get_footer hook.
	 *
	 * @param string|null $name Footer name.
	 * @return void
	 */
	public function override_footer( $name = null ) {
		if ( $this->silent_loading || is_admin() || wp_doing_ajax() || is_embed() || is_feed() || $this->is_block_theme() ) {
			return;
		}

		if ( is_singular( CPT::POST_TYPE ) ) {
			return;
		}

		$template_id = $this->get_active_template( 'footer' );

		if ( ! $template_id ) {
			return;
		}

		$footer_path = apply_filters(
			'digi_pro/theme_builder/footer_path',
			DIGI_PRO_ELEMENT_PATH . 'templates/footer.php',
			$template_id
		);

		if ( ! is_string( $footer_path ) || ! is_readable( $footer_path ) ) {
			return;
		}

		do_action( 'digi_pro/theme_builder/before_footer', $template_id );

		include $footer_path;

		// wp_footer() already ran in our replacement footer.
		remove_all_actions( 'wp_footer' );

		$templates = array();
		$name      = (string) $name;

		if ( '' !== $name ) {
			$templates[] = "footer-{$name}.php";
		}

		$templates[] = 'footer.php';

		$this->silently_load_theme_template( $templates );
	}

	/**
	 * Replace header and footer template-part blocks in block themes.
	 *
	 * The block theme's own wp_head(), wp_body_open(), and wp_footer() calls
	 * stay intact because only the core/template-part block output is replaced.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Parsed block data.
	 * @return string
	 */
	public function filter_block_template_part( $block_content, $block ) {
		if ( is_admin() || wp_doing_ajax() || is_embed() || is_feed() ) {
			return $block_content;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $block_content;
		}

		if ( is_singular( CPT::POST_TYPE ) || ! $this->is_block_theme() ) {
			return $block_content;
		}

		if ( empty( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] ) {
			return $block_content;
		}

		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$area  = isset( $attrs['area'] ) && is_string( $attrs['area'] ) ? strtolower( $attrs['area'] ) : '';
		$slug  = isset( $attrs['slug'] ) && is_string( $attrs['slug'] ) ? strtolower( $attrs['slug'] ) : '';

		$is_header = 'header' === $area || $this->is_template_part_slug( $slug, 'header' );
		$is_footer = 'footer' === $area || $this->is_template_part_slug( $slug, 'footer' );

		if ( ! $is_header && ! $is_footer ) {
			return $block_content;
		}

		$type        = $is_header ? 'header' : 'footer';
		$template_id = $this->get_active_template( $type );

		if ( ! $template_id ) {
			return $block_content;
		}

		do_action( "digi_pro/theme_builder/before_{$type}", $template_id );

		$content = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id );

		do_action( "digi_pro/theme_builder/after_{$type}", $template_id );

		return $content;
	}

	/**
	 * Check whether a template-part slug represents a header/footer area.
	 *
	 * Supports slugs such as "header", "footer", "header-large", and
	 * "footer_alt" while avoiding accidental matches.
	 *
	 * @param string $slug Template-part slug.
	 * @param string $area Header or footer.
	 * @return bool
	 */
	private function is_template_part_slug( $slug, $area ) {
		if ( '' === $slug ) {
			return false;
		}

		if ( $slug === $area ) {
			return true;
		}

		return 0 === strpos( $slug, $area . '-' ) || 0 === strpos( $slug, $area . '_' );
	}

	/**
	 * Load a theme template while discarding its output.
	 *
	 * Loading the theme file once prevents WordPress's subsequent
	 * locate_template() call from loading it again, and cleaning all buffers
	 * prevents discarded theme markup from leaking into the page.
	 *
	 * @param array $templates Template file names to locate.
	 * @return void
	 */
	private function silently_load_theme_template( array $templates ) {
		if ( $this->silent_loading ) {
			return;
		}

		$this->silent_loading = true;
		$level                 = ob_get_level();

		ob_start();

		try {
			locate_template( $templates, true, true );
		} finally {
			while ( ob_get_level() > $level ) {
				$status = ob_get_status();

				if ( ! isset( $status['flags'] ) || ! ( $status['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE ) ) {
					break;
				}

				if ( ! ob_end_clean() ) {
					break;
				}
			}

			$this->silent_loading = false;
		}
	}

	/**
	 * Enqueue Elementor post CSS for every template used on this request.
	 *
	 * CSS is loaded as a stylesheet file, never as per-widget inline style tags.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		if ( is_admin() ) {
			return;
		}

		$template_ids = array_filter(
			array(
				$this->get_active_template( 'header' ),
				$this->get_active_template( 'footer' ),
				$this->get_current_template_id(),
			)
		);

		if ( empty( $template_ids ) ) {
			return;
		}

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->frontend ) && method_exists( \Elementor\Plugin::$instance->frontend, 'enqueue_styles' ) ) {
			\Elementor\Plugin::$instance->frontend->enqueue_styles();
		}

		foreach ( array_unique( array_map( 'absint', $template_ids ) ) as $template_id ) {
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				$css_file = new \Elementor\Core\Files\CSS\Post( $template_id );
				$css_file->enqueue();
			} elseif ( class_exists( '\Elementor\Post_CSS_File' ) ) {
				$css_file = new \Elementor\Post_CSS_File( $template_id );
				$css_file->enqueue();
			}
		}
	}
}
