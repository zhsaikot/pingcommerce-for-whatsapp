<?php
/**
 * Unified Storefront Archive Template (Classic & Block Theme compatible).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pingc_archive_settings = pingc_get_settings();
$pingc_archive_title    = ! empty( $pingc_archive_settings['store_name'] ) ? $pingc_archive_settings['store_name'] : __( 'Store', 'pingcommerce-for-whatsapp' );
$pingc_cat_slug         = '';
if ( is_tax( 'pingc_category' ) ) {
	$pingc_term = get_queried_object();
	if ( $pingc_term && ! empty( $pingc_term->name ) ) {
		$pingc_archive_title = $pingc_term->name;
		$pingc_cat_slug      = $pingc_term->slug;
	}
}

$pingc_is_block   = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
$pingc_el_archive = class_exists( 'PingC_Elementor' ) ? PingC_Elementor::get_assigned_template_id( 'archive' ) : 0;
$pingc_el_html    = $pingc_el_archive > 0 ? PingC_Elementor::render_elementor_template( $pingc_el_archive ) : '';

if ( $pingc_is_block ) :
	$pingc_header_html = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$pingc_footer_html = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	?><!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div class="wp-site-blocks">
		<?php echo $pingc_header_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<main id="pingc-archive-main" class="pingc-archive-wrap">
			<?php if ( '' !== $pingc_el_html ) : ?>
				<?php echo $pingc_el_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : ?>
				<h1 class="pingc-archive-title"><?php echo esc_html( $pingc_archive_title ); ?></h1>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo PingC_Frontend::render_shortcode(
					array(
						'limit'    => 24,
						'category' => $pingc_cat_slug,
					)
				);
				?>
			<?php endif; ?>
		</main>
		<?php echo $pingc_footer_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<?php wp_footer(); ?>
	</body>
	</html>
	<?php
else :
	get_header();
	?>
	<main id="pingc-archive-main" class="pingc-archive-wrap">
		<?php if ( '' !== $pingc_el_html ) : ?>
			<?php echo $pingc_el_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php else : ?>
			<h1 class="pingc-archive-title"><?php echo esc_html( $pingc_archive_title ); ?></h1>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo PingC_Frontend::render_shortcode(
				array(
					'limit'    => 24,
					'category' => $pingc_cat_slug,
				)
			);
			?>
		<?php endif; ?>
	</main>
	<?php
	get_footer();
endif;
