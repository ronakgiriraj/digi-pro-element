<?php
/**
 * Main plugin controller.
 *
 * @package DigiPro
 */

namespace DigiPro;

use DigiPro\Extensions\Custom_CSS;
use DigiPro\ThemeBuilder\CPT;
use DigiPro\ThemeBuilder\Conditions;
use DigiPro\ThemeBuilder\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 *
 * Singleton bootstrap for Digi Pro Element.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Theme builder renderer.
	 *
	 * @var Renderer|null
	 */
	private $renderer = null;

	/**
	 * Whether the Elementor dependency is missing.
	 *
	 * @var bool
	 */
	private $elementor_missing = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_textdomain();

		add_action( 'admin_notices', array( $this, 'maybe_render_dependency_notice' ) );
		add_action( 'network_admin_notices', array( $this, 'maybe_render_dependency_notice' ) );

		if ( ! $this->is_elementor_loaded() ) {
			$this->elementor_missing = true;
			return;
		}

		$this->define_hooks();
	}

	/**
	 * Prevent cloning.
	 *
	 * @return void
	 */
	public function __clone() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cloning is not allowed.', 'digi-pro-element' ), '1.0.0' );
	}

	/**
	 * Prevent unserializing.
	 *
	 * @return void
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing is not allowed.', 'digi-pro-element' ), '1.0.0' );
	}

	/**
	 * Check that Elementor is active.
	 *
	 * @return bool
	 */
	public function is_elementor_loaded() {
		return did_action( 'elementor/loaded' ) > 0 && class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Register all plugin hooks.
	 *
	 * @return void
	 */
	private function define_hooks() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_widget_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_dynamic_tags' ) );

		add_action( 'init', array( $this, 'register_assets' ), 7 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_theme_builder_styles' ), 20 );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'register_assets' ) );

		$this->init_theme_builder();
		$this->init_extensions();
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'digi-pro-element',
			false,
			dirname( plugin_basename( DIGI_PRO_ELEMENT_FILE ) ) . '/languages'
		);
	}

	/**
	 * Register the Digi Pro Elementor widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public function register_widget_category( $elements_manager ) {
		$elements_manager->add_category(
			'digi-pro-widgets',
			array(
				'title' => __( 'Digi Pro', 'digi-pro-element' ),
				'icon'  => 'eicon-nerd',
			)
		);
	}

	/**
	 * Register core widgets and fire the public addon hook.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widgets( $widgets_manager ) {
		$widgets = array(
			new Widgets\Post_Title(),
			new Widgets\Post_Content(),
			new Widgets\Featured_Image(),
			new Widgets\Post_Grid(),
		);

		foreach ( $widgets as $widget ) {
			$widgets_manager->register( $widget );
		}

		/**
		 * Fires after core widgets are registered.
		 *
		 * Client addon plugins should register their widgets here.
		 *
		 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
		 * @param Plugin                     $plugin          Digi Pro plugin instance.
		 */
		do_action( 'digi_pro/widgets/register', $widgets_manager, $this );
	}

	/**
	 * Register Secure Custom Fields dynamic tags when SCF/ACF is available.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $dynamic_tags Elementor dynamic tags manager.
	 * @return void
	 */
	public function register_dynamic_tags( $dynamic_tags ) {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return;
		}

		DynamicTags\Module::register( $dynamic_tags );
	}

	/**
	 * Register plugin styles. Actual loading is controlled by Elementor's
	 * get_style_depends() mechanism or by active theme builder templates.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style(
			'digi-pro-widgets',
			DIGI_PRO_ELEMENT_URL . 'assets/css/widgets.css',
			array(),
			DIGI_PRO_ELEMENT_VERSION
		);

		wp_register_style(
			'digi-pro-post-grid',
			DIGI_PRO_ELEMENT_URL . 'assets/css/post-grid.css',
			array(),
			DIGI_PRO_ELEMENT_VERSION
		);

		wp_register_style(
			'digi-pro-frontend',
			DIGI_PRO_ELEMENT_URL . 'assets/css/frontend.css',
			array(),
			DIGI_PRO_ELEMENT_VERSION
		);
	}

	/**
	 * Load the small frontend stylesheet only when a theme builder header or
	 * footer is replacing a theme template.
	 *
	 * @return void
	 */
	public function enqueue_theme_builder_styles() {
		if ( ! $this->renderer ) {
			return;
		}

		// Block themes use template-part replacement, not the classic skip-link wrapper.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return;
		}

		if ( $this->renderer->get_active_template( 'header' ) || $this->renderer->get_active_template( 'footer' ) ) {
			wp_enqueue_style( 'digi-pro-frontend' );
		}
	}

	/**
	 * Instantiate the theme builder engine.
	 *
	 * @return void
	 */
	public function init_theme_builder() {
		if ( null !== $this->renderer ) {
			return;
		}

		new CPT();
		new Conditions();
		$this->renderer = new Renderer();
	}

	/**
	 * Instantiate optional extensions.
	 *
	 * @return void
	 */
	public function init_extensions() {
		new Custom_CSS();
	}

	/**
	 * Get the theme builder renderer.
	 *
	 * @return Renderer|null
	 */
	public function get_renderer() {
		return $this->renderer;
	}

	/**
	 * Show a clean notice when Elementor is missing.
	 *
	 * @return void
	 */
	public function maybe_render_dependency_notice() {
		if ( ! $this->elementor_missing || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$plugin_file      = 'elementor/elementor.php';
		$is_installed     = file_exists( WP_PLUGIN_DIR . '/' . $plugin_file );
		$action_url       = $is_installed
			? wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin_file ) ), 'activate-plugin_' . $plugin_file )
			: wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=elementor' ), 'install-plugin_elementor' );
		$action_label     = $is_installed ? __( 'Activate Elementor', 'digi-pro-element' ) : __( 'Install Elementor', 'digi-pro-element' );
		$message          = sprintf(
			/* translators: 1: opening strong tag, 2: closing strong tag. */
			esc_html__( '%1$sDigi Pro Element%2$s requires Elementor to be installed and activated.', 'digi-pro-element' ),
			'<strong>',
			'</strong>'
		);

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%1$s</p><p><a class="button button-primary" href="%2$s">%3$s</a></p></div>',
			wp_kses_post( $message ),
			esc_url( $action_url ),
			esc_html( $action_label )
		);
	}
}
