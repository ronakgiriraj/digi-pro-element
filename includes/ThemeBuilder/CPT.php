<?php
/**
 * Theme builder post type.
 *
 * @package DigiPro
 */

namespace DigiPro\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Class CPT
 *
 * Registers the private digi_templates post type and its admin menu.
 */
final class CPT {

	/**
	 * Post type slug.
	 */
	const POST_TYPE = 'digi_templates';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'admin_menu', array( $this, 'register_menu' ), 8 );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'maybe_set_canvas_template' ), 10, 3 );
		add_action( 'template_redirect', array( $this, 'block_frontend' ) );
		add_filter( 'template_include', array( $this, 'template_include' ), 98 );
	}

	/**
	 * Register the private, Elementor-enabled post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		$labels = array(
			'name'               => __( 'Theme Templates', 'digi-pro-element' ),
			'singular_name'      => __( 'Theme Template', 'digi-pro-element' ),
			'menu_name'          => __( 'Theme Templates', 'digi-pro-element' ),
			'name_admin_bar'     => __( 'Theme Template', 'digi-pro-element' ),
			'add_new'            => __( 'Add New', 'digi-pro-element' ),
			'add_new_item'       => __( 'Add New Theme Template', 'digi-pro-element' ),
			'new_item'           => __( 'New Theme Template', 'digi-pro-element' ),
			'edit_item'          => __( 'Edit Theme Template', 'digi-pro-element' ),
			'view_item'          => __( 'View Theme Template', 'digi-pro-element' ),
			'all_items'          => __( 'Theme Templates', 'digi-pro-element' ),
			'search_items'       => __( 'Search Theme Templates', 'digi-pro-element' ),
			'not_found'          => __( 'No theme templates found.', 'digi-pro-element' ),
			'not_found_in_trash' => __( 'No theme templates found in Trash.', 'digi-pro-element' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'description'         => __( 'Elementor templates used for headers, footers, single, archive, and 404 pages.', 'digi-pro-element' ),
				'public'              => false,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => 'digi-pro',
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'query_var'           => false,
				'rewrite'             => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'hierarchical'        => false,
				'has_archive'         => false,
				'exclude_from_search' => true,
				'can_export'          => true,
				'supports'            => array( 'title', 'editor', 'thumbnail', 'elementor' ),
				'menu_icon'           => 'dashicons-layout',
				'menu_position'       => 58,
			)
		);

		// Elementor must know that this post type is editable with its builder.
		add_post_type_support( self::POST_TYPE, 'elementor' );
	}

	/**
	 * Register the top-level "Digi Pro" admin menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Digi Pro', 'digi-pro-element' ),
			__( 'Digi Pro', 'digi-pro-element' ),
			'edit_posts',
			'digi-pro',
			array( $this, 'render_menu_page' ),
			'dashicons-layout',
			58
		);
	}

	/**
	 * Render the Digi Pro admin landing page.
	 *
	 * @return void
	 */
	public function render_menu_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$new_url  = admin_url( 'post-new.php?post_type=' . self::POST_TYPE );
		$list_url = admin_url( 'edit.php?post_type=' . self::POST_TYPE );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Digi Pro', 'digi-pro-element' ); ?></h1>
			<p><?php echo esc_html__( 'Create Elementor-powered headers, footers, single, archive, and 404 templates. Assign display conditions in the Template Conditions panel while editing a template.', 'digi-pro-element' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $new_url ); ?>"><?php echo esc_html__( 'Add New Template', 'digi-pro-element' ); ?></a>
				<a class="button" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Manage Templates', 'digi-pro-element' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Block direct frontend access to theme templates for visitors.
	 *
	 * The post type is publicly queryable only so Elementor can generate a
	 * preview permalink. Visitors are redirected away from template URLs.
	 *
	 * @return void
	 */
	public function block_frontend() {
		if ( is_singular( self::POST_TYPE ) && ! current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Ensure templates default to Elementor's full-width canvas.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an update.
	 * @return void
	 */
	public function maybe_set_canvas_template( $post_id, $post, $update ) {
		unset( $post, $update );

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( get_post_meta( $post_id, '_wp_page_template', true ) ) {
			return;
		}

		update_post_meta( $post_id, '_wp_page_template', 'elementor_canvas' );
	}

	/**
	 * Load Elementor's canvas when a theme template is previewed directly.
	 *
	 * @param string $template Current template path.
	 * @return string
	 */
	public function template_include( $template ) {
		if ( ! is_singular( self::POST_TYPE ) || is_admin() ) {
			return $template;
		}

		$canvas = defined( 'ELEMENTOR_PATH' ) ? ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php' : '';

		return $canvas && is_readable( $canvas ) ? $canvas : $template;
	}
}
