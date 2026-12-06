<?php
/**
 * Theme builder canvas.
 *
 * A lightweight wrapper used by template_include for matching single, archive,
 * and 404 templates.
 *
 * Classic themes keep using get_header()/get_footer(). Block themes need a
 * complete document because they do not ship header.php/footer.php, so this
 * file prints wp_head(), wp_body_open(), wp_footer(), and the active block
 * theme template parts around the Elementor template content.
 *
 * @package DigiPro
 */

defined( 'ABSPATH' ) || exit;

$renderer    = \DigiPro\Plugin::instance()->get_renderer();
$template_id = $renderer ? $renderer->get_current_template_id() : 0;
$header_id   = $renderer ? $renderer->get_active_template( 'header' ) : 0;
$footer_id   = $renderer ? $renderer->get_active_template( 'footer' ) : 0;
$is_block    = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

if ( $is_block ) :
	?><!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<?php wp_head(); ?>
	</head>

	<body <?php body_class( 'digi-pro-block-canvas' ); ?>>
	<?php wp_body_open(); ?>

	<div class="wp-site-blocks">
	<?php
	if ( $header_id ) {
		do_action( 'digi_pro/theme_builder/before_header', $header_id );
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $header_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders trusted builder HTML.
		do_action( 'digi_pro/theme_builder/after_header', $header_id );
	} elseif ( function_exists( 'block_template_part' ) ) {
		block_template_part( 'header' );
	}
	?>

	<main id="content" class="digi-block-canvas-content">
		<?php
		if ( $template_id ) {
			echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders trusted builder HTML.
		}
		?>
	</main>

	<?php
	if ( $footer_id ) {
		do_action( 'digi_pro/theme_builder/before_footer', $footer_id );
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $footer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders trusted builder HTML.
		do_action( 'digi_pro/theme_builder/after_footer', $footer_id );
	} elseif ( function_exists( 'block_template_part' ) ) {
		block_template_part( 'footer' );
	}
	?>
	</div>

	<?php
	wp_footer();
	?>
	</body>
	</html>
	<?php
	return;
endif;

get_header();

if ( is_singular() && have_posts() ) {
	the_post();
}

if ( $template_id ) {
	echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders trusted builder HTML.
}

get_footer();
