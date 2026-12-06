<?php
/**
 * Theme builder footer wrapper.
 *
 * This file replaces the active theme's footer.php when a matching footer
 * template exists. It intentionally preserves wp_footer().
 *
 * @package DigiPro
 * @var int $template_id Elementor footer template ID.
 */

defined( 'ABSPATH' ) || exit;

$template_id = isset( $template_id ) ? absint( $template_id ) : 0;
?>
<footer class="digi-theme-footer" role="contentinfo">
	<?php
	if ( $template_id ) {
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders trusted builder HTML.
	}
	?>
</footer>

<?php do_action( 'digi_pro/theme_builder/after_footer', $template_id ); ?>
<?php wp_footer(); ?>
</body>
</html>
