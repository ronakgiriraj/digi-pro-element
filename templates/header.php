<?php
/**
 * Theme builder header wrapper.
 *
 * This file replaces the active theme's header.php when a matching header
 * template exists. It intentionally preserves wp_head() and wp_body_open().
 *
 * @package DigiPro
 * @var int $template_id Elementor header template ID.
 */

defined( 'ABSPATH' ) || exit;

$template_id = isset( $template_id ) ? absint( $template_id ) : 0;
$skip_target = apply_filters( 'digi_pro/theme_builder/skip_link_target', '#content' );
$skip_text   = apply_filters( 'digi_pro/theme_builder/skip_link_text', __( 'Skip to content', 'digi-pro-element' ) );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo wp_get_document_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress-generated document title. ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'digi-pro-theme-header' ); ?>>
<?php wp_body_open(); ?>

<?php if ( $skip_target && $skip_text ) : ?>
	<a class="digi-skip-link" href="<?php echo esc_url( $skip_target ); ?>"><?php echo esc_html( $skip_text ); ?></a>
<?php endif; ?>

<?php do_action( 'digi_pro/theme_builder/before_header', $template_id ); ?>

<header class="digi-theme-header" role="banner">
	<?php
	if ( $template_id ) {
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders trusted builder HTML.
	}
	?>
</header>
