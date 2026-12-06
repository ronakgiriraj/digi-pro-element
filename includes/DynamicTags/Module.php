<?php
/**
 * SCF dynamic tags module.
 *
 * @package DigiPro
 */

namespace DigiPro\DynamicTags;

defined( 'ABSPATH' ) || exit;

/**
 * Class Module
 *
 * Registers the SCF dynamic tag group and tag types.
 */
final class Module {

	/**
	 * Register dynamic tags.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $dynamic_tags Elementor dynamic tags manager.
	 * @return void
	 */
	public static function register( $dynamic_tags ) {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return;
		}

		$dynamic_tags->register_group(
			'digi-scf',
			array(
				'title' => __( 'SCF Dynamic Fields', 'digi-pro-element' ),
			)
		);

		$tags = array(
			new Tags\SCF_Text(),
			new Tags\SCF_Image(),
			new Tags\SCF_URL(),
			new Tags\SCF_Gallery(),
		);

		foreach ( $tags as $tag ) {
			$dynamic_tags->register( $tag );
		}
	}
}
