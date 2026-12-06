<?php
/**
 * Theme template display conditions.
 *
 * @package DigiPro
 */

namespace DigiPro\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Conditions
 *
 * Adds and saves the Template Type, Display Location, and Priority meta box.
 */
final class Conditions {

	const META_TYPE        = '_digi_template_type';
	const META_LOCATION    = '_digi_display_location';
	const META_POST_TYPE   = '_digi_post_type';
	const META_PRIORITY    = '_digi_priority';
	const META_PAGES       = '_digi_pages';
	const META_PAGE_LAYOUT = '_digi_page_layout';

	const NONCE_ACTION = 'digi_pro_save_template_conditions';
	const NONCE_NAME   = 'digi_pro_template_conditions_nonce';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes_' . CPT::POST_TYPE, array( $this, 'add_meta_box' ) );
		add_action( 'add_meta_boxes_page', array( $this, 'add_page_layout_meta_box' ) );
		add_action( 'save_post_' . CPT::POST_TYPE, array( $this, 'save' ), 10, 3 );
		add_action( 'save_post_page', array( $this, 'save_page_layout' ), 10, 3 );
		add_filter( 'manage_' . CPT::POST_TYPE . '_posts_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_' . CPT::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/**
	 * Register the conditions meta box.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		add_meta_box(
			'digi-pro-template-conditions',
			__( 'Template Conditions', 'digi-pro-element' ),
			array( $this, 'render_meta_box' ),
			CPT::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Register the page layout meta box on standard pages.
	 *
	 * @return void
	 */
	public function add_page_layout_meta_box() {
		add_meta_box(
			'digi-pro-page-layout',
			__( 'Digi Page Layout', 'digi-pro-element' ),
			array( $this, 'render_page_layout_meta_box' ),
			'page',
			'side',
			'default'
		);
	}

	/**
	 * Render the page layout meta box.
	 *
	 * @param \WP_Post $post Current page.
	 * @return void
	 */
	public function render_page_layout_meta_box( $post ) {
		$layout = $this->get_meta( $post->ID, self::META_PAGE_LAYOUT, 'default' );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p>
			<label for="digi-page-layout"><strong><?php esc_html_e( 'Layout', 'digi-pro-element' ); ?></strong></label>
			<select id="digi-page-layout" name="digi_page_layout" class="widefat">
				<?php foreach ( $this->get_page_layout_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $layout, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="description">
			<?php esc_html_e( 'Assign a shared Elementor single template to this page through its page layout. The page keeps its own slug and SCF content.', 'digi-pro-element' ); ?>
		</p>
		<?php
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		$type        = $this->get_meta( $post->ID, self::META_TYPE, 'single' );
		$location    = $this->get_meta( $post->ID, self::META_LOCATION, 'entire_site' );
		$post_type   = $this->get_meta( $post->ID, self::META_POST_TYPE, '' );
		$priority    = $this->get_meta( $post->ID, self::META_PRIORITY, '10' );
		$page_layout = $this->get_meta( $post->ID, self::META_PAGE_LAYOUT, 'default' );
		$pages       = get_post_meta( $post->ID, self::META_PAGES, true );
		$pages       = is_array( $pages ) ? array_map( 'absint', $pages ) : array();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p>
			<label for="digi-template-type"><strong><?php esc_html_e( 'Template Type', 'digi-pro-element' ); ?></strong></label>
			<select id="digi-template-type" name="digi_template_type" class="widefat">
				<?php foreach ( $this->get_type_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="digi-display-location"><strong><?php esc_html_e( 'Display Location', 'digi-pro-element' ); ?></strong></label>
			<select id="digi-display-location" name="digi_display_location" class="widefat">
				<?php foreach ( $this->get_location_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $location, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="digi-post-type"><strong><?php esc_html_e( 'Post Type (for Post Type location)', 'digi-pro-element' ); ?></strong></label>
			<select id="digi-post-type" name="digi_post_type" class="widefat">
				<option value=""><?php esc_html_e( 'Select a post type', 'digi-pro-element' ); ?></option>
				<?php foreach ( $this->get_post_type_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $post_type, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="digi-pages"><strong><?php esc_html_e( 'Specific Pages', 'digi-pro-element' ); ?></strong></label>
			<select id="digi-pages" name="digi_pages[]" class="widefat" multiple size="8">
				<?php foreach ( $this->get_page_options() as $page_id => $page_label ) : ?>
					<option value="<?php echo esc_attr( $page_id ); ?>" <?php echo in_array( (int) $page_id, $pages, true ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $page_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description"><?php esc_html_e( 'Used when Display Location is set to Specific Pages. Use Ctrl/Cmd to select multiple pages.', 'digi-pro-element' ); ?></span>
		</p>

		<p>
			<label for="digi-page-layout-condition"><strong><?php esc_html_e( 'Page Layout', 'digi-pro-element' ); ?></strong></label>
			<select id="digi-page-layout-condition" name="digi_page_layout" class="widefat">
				<?php foreach ( $this->get_page_layout_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $page_layout, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description"><?php esc_html_e( 'Used when Display Location is set to Page Layout.', 'digi-pro-element' ); ?></span>
		</p>

		<p>
			<label for="digi-priority"><strong><?php esc_html_e( 'Priority', 'digi-pro-element' ); ?></strong></label>
			<input id="digi-priority" name="digi_priority" type="number" min="0" step="1" value="<?php echo esc_attr( $priority ); ?>" class="small-text" />
		</p>
		<p class="description">
			<?php esc_html_e( 'Higher priority values win when multiple templates match. Default: 10.', 'digi-pro-element' ); ?>
		</p>
		<?php
	}

	/**
	 * Save conditions.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an update.
	 * @return void
	 */
	public function save( $post_id, $post, $update ) {
		unset( $post, $update );

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$type_options     = $this->get_type_options();
		$location_options = $this->get_location_options();

		$type = isset( $_POST['digi_template_type'] ) && is_string( $_POST['digi_template_type'] ) ? sanitize_key( wp_unslash( $_POST['digi_template_type'] ) ) : 'single';
		$type = isset( $type_options[ $type ] ) ? $type : 'single';

		$location = isset( $_POST['digi_display_location'] ) && is_string( $_POST['digi_display_location'] ) ? sanitize_key( wp_unslash( $_POST['digi_display_location'] ) ) : 'entire_site';
		$location = isset( $location_options[ $location ] ) ? $location : 'entire_site';

		$post_type = isset( $_POST['digi_post_type'] ) && is_string( $_POST['digi_post_type'] ) ? sanitize_key( wp_unslash( $_POST['digi_post_type'] ) ) : '';
		$post_type = $post_type && post_type_exists( $post_type ) ? $post_type : '';

		$raw_priority = isset( $_POST['digi_priority'] ) && is_scalar( $_POST['digi_priority'] ) ? sanitize_text_field( wp_unslash( $_POST['digi_priority'] ) ) : '';
		$priority     = '' === $raw_priority ? 10 : absint( $raw_priority );

		$pages = array();

		if ( isset( $_POST['digi_pages'] ) && is_array( $_POST['digi_pages'] ) ) {
			$pages = array_values( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['digi_pages'] ) ) ) ) );
		}

		$layout_options = $this->get_page_layout_options();
		$page_layout    = isset( $_POST['digi_page_layout'] ) && is_string( $_POST['digi_page_layout'] ) ? sanitize_key( wp_unslash( $_POST['digi_page_layout'] ) ) : 'default';
		$page_layout    = isset( $layout_options[ $page_layout ] ) ? $page_layout : 'default';

		update_post_meta( $post_id, self::META_TYPE, $type );
		update_post_meta( $post_id, self::META_LOCATION, $location );
		update_post_meta( $post_id, self::META_POST_TYPE, $post_type );
		update_post_meta( $post_id, self::META_PRIORITY, $priority );
		update_post_meta( $post_id, self::META_PAGES, $pages );
		update_post_meta( $post_id, self::META_PAGE_LAYOUT, $page_layout );
	}

	/**
	 * Save the page layout selector.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an update.
	 * @return void
	 */
	public function save_page_layout( $post_id, $post, $update ) {
		unset( $post, $update );

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$layout_options = $this->get_page_layout_options();
		$layout         = isset( $_POST['digi_page_layout'] ) && is_string( $_POST['digi_page_layout'] ) ? sanitize_key( wp_unslash( $_POST['digi_page_layout'] ) ) : 'default';
		$layout         = isset( $layout_options[ $layout ] ) ? $layout : 'default';

		update_post_meta( $post_id, self::META_PAGE_LAYOUT, $layout );
	}

	/**
	 * Add admin list columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_columns( $columns ) {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'title' === $key ) {
				$new['digi_type']     = __( 'Type', 'digi-pro-element' );
				$new['digi_location'] = __( 'Location', 'digi-pro-element' );
				$new['digi_priority'] = __( 'Priority', 'digi-pro-element' );
			}
		}

		return $new;
	}

	/**
	 * Render admin list columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( 'digi_type' === $column ) {
			$types = $this->get_type_options();
			$value = $this->get_meta( $post_id, self::META_TYPE, '' );
			echo esc_html( isset( $types[ $value ] ) ? $types[ $value ] : '—' );
		}

		if ( 'digi_location' === $column ) {
			$locations = $this->get_location_options();
			$value     = $this->get_meta( $post_id, self::META_LOCATION, '' );
			echo esc_html( isset( $locations[ $value ] ) ? $locations[ $value ] : '—' );
		}

		if ( 'digi_priority' === $column ) {
			echo esc_html( $this->get_meta( $post_id, self::META_PRIORITY, '10' ) );
		}
	}

	/**
	 * Get a meta value with a fallback.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $default Default value.
	 * @return string
	 */
	private function get_meta( $post_id, $key, $default ) {
		$value = get_post_meta( $post_id, $key, true );

		return is_scalar( $value ) && '' !== (string) $value ? (string) $value : $default;
	}

	/**
	 * Template type options.
	 *
	 * @return array
	 */
	private function get_type_options() {
		return array(
			'header'  => __( 'Header', 'digi-pro-element' ),
			'footer'  => __( 'Footer', 'digi-pro-element' ),
			'single'  => __( 'Single', 'digi-pro-element' ),
			'archive' => __( 'Archive', 'digi-pro-element' ),
			'404'     => __( '404', 'digi-pro-element' ),
		);
	}

	/**
	 * Display location options.
	 *
	 * @return array
	 */
	private function get_location_options() {
		return array(
			'entire_site'    => __( 'Entire Site', 'digi-pro-element' ),
			'all_singular'   => __( 'All Singular', 'digi-pro-element' ),
			'post_type'      => __( 'Post Type', 'digi-pro-element' ),
			'specific_pages' => __( 'Specific Pages', 'digi-pro-element' ),
			'page_layout'    => __( 'Page Layout', 'digi-pro-element' ),
			'all_archives'   => __( 'All Archives', 'digi-pro-element' ),
			'page_404'       => __( '404 Page', 'digi-pro-element' ),
			'disabled'       => __( 'Disabled', 'digi-pro-element' ),
		);
	}

	/**
	 * Page layout options.
	 *
	 * Client addons can add layouts with the digi_pro/page_layouts filter.
	 *
	 * @return array
	 */
	private function get_page_layout_options() {
		$layouts = array(
			'default' => __( 'Default', 'digi-pro-element' ),
		);

		return apply_filters( 'digi_pro/page_layouts', $layouts );
	}

	/**
	 * Page options for the specific-page selector.
	 *
	 * @return array
	 */
	private function get_page_options() {
		$options = array();
		$pages   = get_pages(
			array(
				'sort_column' => 'post_title',
				'sort_order'  => 'ASC',
			)
		);

		foreach ( $pages as $page ) {
			$options[ $page->ID ] = $page->post_title . ' (/' . $page->post_name . ')';
		}

		return $options;
	}

	/**
	 * Public post type options for the dynamic dropdown.
	 *
	 * @return array
	 */
	private function get_post_type_options() {
		$options = array();

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}

			$options[ $post_type->name ] = $post_type->labels->singular_name;
		}

		return $options;
	}
}
