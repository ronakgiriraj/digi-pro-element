<?php
/**
 * Per-element custom CSS extension.
 *
 * @package DigiPro
 */

namespace DigiPro\Extensions;

use Elementor\Controls_Manager;
use Elementor\Element_Base;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Class Custom_CSS
 *
 * Adds a "Digi Custom CSS" control to widgets, sections, and containers and
 * compiles the CSS into Elementor's generated stylesheet.
 */
final class Custom_CSS {

	/**
	 * Elements already processed in this request.
	 *
	 * @var array
	 */
	private $processed = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'elementor/element/after_section_end', array( $this, 'add_controls' ), 10, 2 );
		add_action( 'elementor/element/parse_css', array( $this, 'parse_css' ), 10, 2 );
	}

	/**
	 * Add the custom CSS section under the Advanced tab.
	 *
	 * @param Element_Base $element    Element instance.
	 * @param string       $section_id Closed section ID.
	 * @return void
	 */
	public function add_controls( $element, $section_id ) {
		unset( $section_id );

		if ( ! $element instanceof Element_Base ) {
			return;
		}

		$is_widget = $element instanceof Widget_Base;
		$name      = $element->get_name();

		// Skip Elementor's shared common-controls stacks.
		if ( in_array( $name, array( 'common', 'common-optimized', 'common-base' ), true ) ) {
			return;
		}

		if ( ! $is_widget && ! in_array( $name, array( 'section', 'container' ), true ) ) {
			return;
		}

		$object_key = spl_object_hash( $element );

		if ( isset( $this->processed[ $object_key ] ) ) {
			return;
		}

		$this->processed[ $object_key ] = true;

		$element->start_controls_section(
			'digi_custom_css_section',
			array(
				'label' => __( 'Digi Custom CSS', 'digi-pro-element' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			'digi_custom_css',
			array(
				'label'       => __( 'Custom CSS', 'digi-pro-element' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'css',
				'label_block' => true,
				'description' => __( 'Use the selector keyword to target this element. Example: selector { color: red; }', 'digi-pro-element' ),
			)
		);

		$element->end_controls_section();
	}

	/**
	 * Compile custom CSS into Elementor's generated stylesheet.
	 *
	 * @param \Elementor\Core\Files\CSS\Base $post_css CSS file object.
	 * @param Element_Base                   $element  Element instance.
	 * @return void
	 */
	public function parse_css( $post_css, $element ) {
		if ( ! $element instanceof Element_Base || ! method_exists( $post_css, 'get_stylesheet' ) ) {
			return;
		}

		$css = $element->get_settings_for_display( 'digi_custom_css' );

		if ( ! is_string( $css ) || '' === trim( $css ) ) {
			return;
		}

		$selector = $element->get_unique_selector();

		if ( ! $selector ) {
			return;
		}

		$css = str_replace( 'selector', $selector, $css );
		$css = preg_replace( '/<\/?style\b[^>]*>/i', '', $css );

		if ( ! is_string( $css ) || '' === trim( $css ) ) {
			return;
		}

		$post_css->get_stylesheet()->add_raw_css( trim( $css ) );
	}
}
