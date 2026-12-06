<?php
/**
 * Plugin Name:       Digi Pro Element
 * Plugin URI:        https://digi-pro-element.digirocket.online
 * Description:       A lightweight, modular Elementor toolkit with theme builder templates, SCF dynamic tags, and essential post widgets.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            DigiRocket.Online
 * Author URI:        https://digirocket.online
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digi-pro-element
 * Domain Path:       /languages
 * Requires Plugins:  elementor
 *
 * @package DigiPro
 */

defined( 'ABSPATH' ) || exit;

define( 'DIGI_PRO_ELEMENT_VERSION', '1.0.0' );
define( 'DIGI_PRO_ELEMENT_FILE', __FILE__ );
define( 'DIGI_PRO_ELEMENT_PATH', plugin_dir_path( __FILE__ ) );
define( 'DIGI_PRO_ELEMENT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Lightweight PSR-4 autoloader for the DigiPro namespace.
 *
 * The namespace DigiPro\ maps to the /includes/ directory. No Composer
 * dependency is required on production sites.
 *
 * @param string $class_name Fully qualified class name.
 * @return void
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'DigiPro\\';
		$length = strlen( $prefix );

		if ( 0 !== strncmp( $class_name, $prefix, $length ) ) {
			return;
		}

		$relative = substr( $class_name, $length );

		if ( '' === $relative ) {
			return;
		}

		$file = DIGI_PRO_ELEMENT_PATH . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Boot the plugin after all plugins have loaded.
 *
 * Elementor fires elementor/loaded while its main plugin file is included,
 * so the dependency check is reliable at this point.
 */
add_action(
	'plugins_loaded',
	static function () {
		\DigiPro\Plugin::instance();
	},
	20
);
