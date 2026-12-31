<?php
/**
 * Blank Canvas Template
 *
 * Used when [upskilled_landing] shortcode is on a page BUT the user is NOT
 * using Elementor to build the page (i.e. plain WordPress editor).
 *
 * When Elementor is active, this template is NOT used — Elementor renders
 * its own full-page canvas and the UAE header/footer hooks fire normally.
 *
 * @package Upskilled_React_Plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<?php wp_head(); ?>
	<style>
		html, body {
			margin: 0 !important;
			padding: 0 !important;
			width: 100%;
			background: #000 !important;
			color: #fff !important;
		}
		/* IMPORTANT: Do NOT set overflow on html/body — it breaks position:sticky.
		   Use overflow-x:clip on the React <main> element instead (already done in React). */
		#wpadminbar { display: none !important; }
		html.wp-toolbar { padding-top: 0 !important; }
		.site, .site-inner, #page, #content, .content-area,
		.entry-content, .site-content, #main, .main-content {
			all: unset;
			display: block;
		}
		#root { display: block; width: 100%; min-height: 100vh; }
	</style>
</head>
<body <?php body_class( 'upskilled-react-page' ); ?>>
	<?php
	// Fire header hooks so UAE header still renders on blank-canvas pages too
	do_action( 'wp_body_open' );
	?>
	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); the_content(); endwhile; endif; ?>
	<?php wp_footer(); ?>
</body>
</html>