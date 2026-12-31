<?php
/**
 * Blank Canvas
 *
 * Suppresses the WordPress admin bar on pages that use [upskilled_landing].
 *
 * NOTE: Template override is intentionally disabled when Elementor is active.
 * When you build the page with Elementor, Elementor handles the full-page
 * template itself — UAE header/footer hooks fire through Elementor's pipeline.
 * Our blank-canvas.php template is only used on plain WordPress editor pages.
 *
 * @package Upskilled_React_Plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Upskilled_Blank_Canvas {

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'maybe_override_template' ), 99 );
		add_filter( 'show_admin_bar',   array( __CLASS__, 'maybe_hide_admin_bar' ) );
	}

	private static function is_react_page() {
		global $post;
		if ( ! is_singular() )              { return false; }
		if ( ! is_a( $post, 'WP_Post' ) )  { return false; }
		return has_shortcode( $post->post_content, 'upskilled_landing' );
	}

	public static function maybe_override_template( $template ) {
		if ( ! self::is_react_page() ) {
			return $template;
		}

		// If Elementor plugin is active at all, do NOT override the template.
		// Elementor manages its own canvas — overriding breaks UAE header/footer.
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			return $template;
		}

		// Only use blank-canvas on plain WP editor pages (no Elementor).
		$blank = UPSKILLED_PLUGIN_DIR . 'templates/blank-canvas.php';
		return file_exists( $blank ) ? $blank : $template;
	}

	public static function maybe_hide_admin_bar( $show ) {
		if ( self::is_react_page() ) {
			return false;
		}
		return $show;
	}
}
