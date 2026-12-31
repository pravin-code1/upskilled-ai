<?php
/**
 * Asset Loader
 *
 * Scans the build/assets directory and resolves the hashed JS and CSS filenames
 * automatically — no hardcoding needed after each `npm run build`.
 *
 * @package Upskilled_React_Plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Upskilled_Asset_Loader {

	/**
	 * Cached JS filename once resolved.
	 *
	 * @var string|null
	 */
	private static $js_file = null;

	/**
	 * Cached CSS filename once resolved.
	 *
	 * @var string|null
	 */
	private static $css_file = null;

	/**
	 * Scan the build/assets directory and cache the first JS and CSS file found.
	 * Vite always outputs a single bundle (index-[hash].js / index-[hash].css),
	 * but this logic works even if the names or hash patterns change.
	 */
	private static function resolve() {
		if ( self::$js_file !== null ) {
			return; // Already resolved.
		}

		$assets_dir = UPSKILLED_BUILD_DIR;

		if ( ! is_dir( $assets_dir ) ) {
			return;
		}

		// Iterate every file in build/assets/ and pick up the first .js and .css.
		$files = scandir( $assets_dir );

		foreach ( $files as $file ) {
			if ( $file === '.' || $file === '..' ) {
				continue;
			}

			$ext = pathinfo( $file, PATHINFO_EXTENSION );

			if ( $ext === 'js' && self::$js_file === null ) {
				self::$js_file = $file;
			}

			if ( $ext === 'css' && self::$css_file === null ) {
				self::$css_file = $file;
			}

			// Stop once both are found.
			if ( self::$js_file !== null && self::$css_file !== null ) {
				break;
			}
		}
	}

	/**
	 * Return the full URL to the JS bundle, or null if not found.
	 *
	 * @return string|null
	 */
	public static function get_js_url() {
		self::resolve();
		return self::$js_file ? UPSKILLED_BUILD_URL . self::$js_file : null;
	}

	/**
	 * Return the full URL to the CSS bundle, or null if not found.
	 *
	 * @return string|null
	 */
	public static function get_css_url() {
		self::resolve();
		return self::$css_file ? UPSKILLED_BUILD_URL . self::$css_file : null;
	}

	/**
	 * Return a cache-busting version string derived from the asset filename
	 * (the hash IS the version), falling back to the plugin version.
	 *
	 * @return string
	 */
	public static function get_version() {
		self::resolve();

		// Extract the hash portion from the filename, e.g. "index-1wJ2wJOa.js" → "1wJ2wJOa".
		if ( self::$js_file ) {
			$base = pathinfo( self::$js_file, PATHINFO_FILENAME ); // e.g. "index-1wJ2wJOa"
			$parts = explode( '-', $base );
			if ( count( $parts ) >= 2 ) {
				return end( $parts );
			}
		}

		return UPSKILLED_VERSION;
	}
}
