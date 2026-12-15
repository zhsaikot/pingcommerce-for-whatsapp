<?php
/**
 * Unified Storefront Archive Template (replaces theme's blog-style CPT archive).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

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
?>
<main id="pingc-archive-main" class="pingc-archive-wrap">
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
</main>
<?php
get_footer();
