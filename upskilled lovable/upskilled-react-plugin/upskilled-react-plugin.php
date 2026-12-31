<?php
/**
 * Plugin Name: Upskilled AI Landing Page
 * Plugin URI:  https://upskilled.ai
 * Description: Embeds the Upskilled.AI React landing page as a WordPress shortcode [upskilled_landing]. Renders on a blank-canvas page with no theme header, footer, or sidebar.
 * Version:     1.0.0
 * Author:      Upskilled AI
 * License:     GPL-2.0+
 * Text Domain: upskilled-react-plugin
 */

// Block direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─── Constants ────────────────────────────────────────────────────────────────

define( 'UPSKILLED_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UPSKILLED_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'UPSKILLED_BUILD_DIR', UPSKILLED_PLUGIN_DIR . 'build/assets/' );
define( 'UPSKILLED_BUILD_URL', UPSKILLED_PLUGIN_URL . 'build/assets/' );
define( 'UPSKILLED_VERSION',   '1.0.0' );

// ─── Load includes ────────────────────────────────────────────────────────────

require_once UPSKILLED_PLUGIN_DIR . 'includes/class-asset-loader.php';
require_once UPSKILLED_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once UPSKILLED_PLUGIN_DIR . 'includes/class-blank-canvas.php';

// ─── Bootstrap ────────────────────────────────────────────────────────────────

Upskilled_Shortcode::init();
Upskilled_Blank_Canvas::init();
