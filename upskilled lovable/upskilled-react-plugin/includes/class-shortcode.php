<?php
/**
 * Shortcode Handler
 *
 * Registers [upskilled_landing] and enqueues React assets ONLY when
 * the shortcode is present on the current page.
 *
 * @package Upskilled_React_Plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Upskilled_Shortcode {

	private static $rendered = false;

	public static function init() {
		add_shortcode( 'upskilled_landing', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ), 10 );
		add_action( 'wp_head', array( __CLASS__, 'output_schema_markup' ), 5 );

		// Add type="module" to the React script tag (Vite ES module output).
		add_filter( 'script_loader_tag', array( __CLASS__, 'add_module_type' ), 10, 3 );
	}

	public static function maybe_enqueue_assets() {
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'upskilled_landing' ) ) {
			return;
		}
		self::enqueue_assets();
	}

	private static function enqueue_assets() {
		$version = Upskilled_Asset_Loader::get_version();

		// Google Fonts
		wp_enqueue_style(
			'upskilled-google-fonts',
			'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap',
			array(),
			null
		);

		// React CSS bundle
		$css_url = Upskilled_Asset_Loader::get_css_url();
		if ( $css_url ) {
			wp_enqueue_style(
				'upskilled-react-styles',
				$css_url,
				array( 'upskilled-google-fonts' ),
				$version
			);
		}

		// Late inline isolation style — fires after Elementor CSS
		add_action( 'wp_head', array( __CLASS__, 'output_isolation_style' ), 100 );

		// React JS bundle (loaded in footer)
		$js_url = Upskilled_Asset_Loader::get_js_url();
		if ( $js_url ) {
			wp_enqueue_script(
				'upskilled-react-app',
				$js_url,
				array(),
				$version,
				true
			);
		}
	}

	/**
	 * Add type="module" to the React script tag.
	 * Vite builds use ES modules — WordPress doesn't set this by default.
	 */
	public static function add_module_type( $tag, $handle, $src ) {
		if ( $handle !== 'upskilled-react-app' ) {
			return $tag;
		}
		return '<script type="module" src="' . esc_url( $src ) . '" id="upskilled-react-app-js"></script>' . "\n";
	}

	/**
	 * Inline <style> injected at wp_head priority 100 (after Elementor CSS).
	 * Locks React mount point colours and fixes Elementor z-index/click issues.
	 */
	public static function output_isolation_style() {
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'upskilled_landing' ) ) {
			return;
		}
		?>
<style id="upskilled-isolation">
/* Mount point styling */
#root {
	background-color: #000 !important;
	color: #fff !important;
	font-family: "Inter", ui-sans-serif, system-ui, sans-serif !important;
	min-height: 100vh;
	display: block !important;
	width: 100% !important;
	max-width: 100% !important;
	padding: 0 !important;
	margin: 0 !important;
	overflow: visible !important;
	transform: none !important;
	will-change: auto !important;
	contain: none !important;
}

/*
 * CRITICAL: WordPress themes define .sticky { position: relative } for "sticky posts".
 * This overrides Tailwind's .sticky { position: sticky }.
 * We must force position:sticky on all .sticky elements inside #root.
 */
#root .sticky {
	position: sticky !important;
}
#root .sticky.top-0 {
	top: 0 !important;
}

/*
 * CTA buttons — WordPress button reset strips display:inline-flex and align-items,
 * causing the icon and text to wrap onto separate lines.
 * Restore inline-flex layout for all pill-shaped CTA buttons inside #root.
 */
#root button.inline-flex,
#root button.inline-flex.items-center,
#root a.inline-flex,
#root a.inline-flex.items-center {
	display: inline-flex !important;
	align-items: center !important;
	flex-direction: row !important;
	white-space: nowrap !important;
}

/*
 * AdvancedAITools feature sections — ensure WP theme doesn't compress spacing.
 * Only reset properties that WP themes override; do NOT add extra padding.
 */
#root section[aria-label="AI Features"] .flex.min-h-screen {
	min-height: 100vh !important;
	display: flex !important;
	align-items: center !important;
	justify-content: center !important;
}
/* Ensure px-6 / md:px-12 / lg:px-20 are respected */
#root section[aria-label="AI Features"] .px-6 {
	padding-left: 1.5rem !important;
	padding-right: 1.5rem !important;
}
@media (min-width: 768px) {
	#root section[aria-label="AI Features"] .md\:px-12 {
		padding-left: 3rem !important;
		padding-right: 3rem !important;
	}
}
@media (min-width: 1024px) {
	#root section[aria-label="AI Features"] .lg\:px-20 {
		padding-left: 5rem !important;
		padding-right: 5rem !important;
	}
}
/* Ensure py-24 is respected */
#root section[aria-label="AI Features"] .py-24 {
	padding-top: 6rem !important;
	padding-bottom: 6rem !important;
}
/* Feature sections need enough height to show all content without clipping */
#root section[aria-label="AI Features"] .sticky.min-h-screen {
	min-height: 100vh !important;
	min-height: 100dvh !important;
	padding-bottom: 4rem !important;
}
#root section[aria-label="AI Features"] .sticky.min-h-screen > .flex.min-h-screen {
	min-height: calc(100vh - 25vh) !important;
	padding-top: 4rem !important;
	padding-bottom: 5rem !important;
}
/* Ensure gap-12 / lg:gap-20 between columns */
#root section[aria-label="AI Features"] .gap-12 {
	gap: 3rem !important;
}
@media (min-width: 1024px) {
	#root section[aria-label="AI Features"] .lg\:gap-20 {
		gap: 5rem !important;
	}
}
/* Ensure max-w-7xl is correct */
#root section[aria-label="AI Features"] .max-w-7xl {
	max-width: 80rem !important;
	width: 100% !important;
}
/* The curved divider height */
#root section[aria-label="AI Features"] .h-\[25vh\] {
	height: 25vh !important;
}

/*
 * Vertical spacing inside feature section text content.
 * The React version uses space-y-6 (1.5rem gap between heading, description, and list)
 * and pt-2 on the ul. WP themes strip margins from headings/paragraphs.
 */
#root section[aria-label="AI Features"] .space-y-6 > * + * {
	margin-top: 1.5rem !important;
}
#root section[aria-label="AI Features"] .space-y-3 > * + * {
	margin-top: 0.75rem !important;
}
#root section[aria-label="AI Features"] ul.pt-2 {
	padding-top: 0.5rem !important;
}

/*
 * Mockup card internal spacing — WP theme compresses margins inside glass cards.
 * The mockup components use space-y-2, space-y-3 for internal layout.
 */
#root section[aria-label="AI Features"] .rounded-3xl.glass .space-y-2 > * + * {
	margin-top: 0.5rem !important;
}
#root section[aria-label="AI Features"] .rounded-3xl.glass .space-y-3 > * + * {
	margin-top: 0.75rem !important;
}
#root section[aria-label="AI Features"] .rounded-3xl.glass .mb-4 {
	margin-bottom: 1rem !important;
}
#root section[aria-label="AI Features"] .rounded-3xl.glass .mb-5 {
	margin-bottom: 1.25rem !important;
}
#root section[aria-label="AI Features"] .rounded-3xl.glass .mt-3 {
	margin-top: 0.75rem !important;
}
#root section[aria-label="AI Features"] .rounded-3xl.glass .mt-4 {
	margin-top: 1rem !important;
}
/* Doubt Solver action buttons — WP button reset strips their styling */
#root section[aria-label="AI Features"] .rounded-3xl.glass .flex-wrap button {
	background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.01)) !important;
	backdrop-filter: blur(14px) saturate(140%) !important;
	-webkit-backdrop-filter: blur(14px) saturate(140%) !important;
	border: 1px solid rgba(255,255,255,0.20) !important;
	border-radius: 9999px !important;
	padding: 0.25rem 0.75rem !important;
	font-size: 0.75rem !important;
	color: rgba(255,255,255,0.72) !important;
}
#root section[aria-label="AI Features"] .rounded-3xl.glass .flex-wrap button:hover {
	background: rgba(255,255,255,0.08) !important;
}
/* Quiz grid options */
#root section[aria-label="AI Features"] .rounded-3xl.glass .grid-cols-2 {
	display: grid !important;
	grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
	gap: 0.5rem !important;
}
/* Analytics bar chart grid */
#root section[aria-label="AI Features"] .rounded-3xl.glass .grid-cols-3 {
	display: grid !important;
	grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
	gap: 0.75rem !important;
}
/* Ensure grid columns work */
@media (min-width: 1024px) {
	#root section[aria-label="AI Features"] .lg\:grid-cols-2 {
		grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
	}
}

/* Interactive elements */
#root button,
#root a,
#root [role="button"] {
	pointer-events: auto !important;
	cursor: pointer !important;
}

/* Glass utility restoration (beats #root button reset) */
#root .glass {
	background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.01)) !important;
	backdrop-filter: blur(14px) saturate(140%) !important;
	-webkit-backdrop-filter: blur(14px) saturate(140%) !important;
	border: 1px solid rgba(255,255,255,0.08) !important;
}
#root .glass-gold {
	background: linear-gradient(180deg, rgba(255,208,0,0.10), rgba(255,208,0,0.02)) !important;
	border: 1px solid rgba(255,208,0,0.25) !important;
}

/* AdvancedAITools feature grid buttons */
#root section[aria-label="AI Features"] .grid button {
	border-radius: 1rem !important;
	padding: 1rem 1.25rem !important;
	text-align: left !important;
	display: flex !important;
	align-items: center !important;
	justify-content: space-between !important;
	font-weight: 500 !important;
	color: #fff !important;
	transition: all 0.3s ease !important;
}
#root section[aria-label="AI Features"] .grid button.border-gold\/60 {
	border: 1px solid rgba(255,208,0,0.60) !important;
	background-color: rgba(255,208,0,0.10) !important;
	backdrop-filter: blur(12px) !important;
	-webkit-backdrop-filter: blur(12px) !important;
}
#root section[aria-label="AI Features"] .grid button.border-white\/20 {
	border: 1px solid rgba(255,255,255,0.20) !important;
	background-color: rgba(255,255,255,0.08) !important;
	backdrop-filter: blur(8px) !important;
	-webkit-backdrop-filter: blur(8px) !important;
}
#root section[aria-label="AI Features"] .grid button.border-white\/20:hover {
	background-color: rgba(255,255,255,0.12) !important;
}

/* CRITICAL: Fix sticky positioning inside Elementor
 * position:sticky breaks if ANY ancestor has overflow:hidden/auto or transform set.
 * Elementor's containers (.e-con, .elementor-section) often set these.
 */
.elementor-widget-shortcode .elementor-widget-container,
.elementor-section .elementor-container,
.elementor-section,
.e-con,
.e-con-inner,
.elementor-element.elementor-widget-shortcode,
.elementor-top-section,
.elementor-inner-section {
	overflow: visible !important;
	transform: none !important;
	will-change: auto !important;
	contain: none !important;
}

/* Ensure the Elementor page wrapper doesn't break sticky either */
.elementor-page #content,
.elementor-page .site-content,
.elementor-page .page-content,
.elementor .elementor-element {
	overflow: visible !important;
}

/* Remove Elementor section/column padding constraints */
.elementor-widget-shortcode .elementor-widget-container {
	padding: 0 !important;
	margin: 0 !important;
}
.elementor-column .elementor-widget-shortcode {
	width: 100% !important;
	max-width: 100% !important;
}
/* Elementor containers can add default padding that shifts content inward */
.e-con:has(#root),
.e-con-inner:has(#root),
.elementor-widget-shortcode:has(#root),
.elementor-section:has(#root) {
	padding: 0 !important;
	margin: 0 !important;
	max-width: 100% !important;
	width: 100% !important;
}

/*
 * CRITICAL: html/body overflow kills sticky.
 * Elementor and many WP themes set overflow:hidden on html or body.
 * We MUST reset this on pages using our shortcode.
 */
html.elementor-page,
html.elementor-page body,
body.elementor-page,
body.upskilled-react-page {
	overflow-x: clip !important;
	overflow-y: visible !important;
}
/*
 * ═══════════════════════════════════════════════════════════════════════════
 * WHO THIS IS FOR — Education/Corporate tab buttons
 * Must override WP button resets with exact React styling
 * ═══════════════════════════════════════════════════════════════════════════
 */
/* Both tabs — shared base styling */
#root #who .flex.gap-3 button {
	display: inline-flex !important;
	align-items: center !important;
	gap: 0.75rem !important;
	border-radius: 9999px !important;
	padding: 0.75rem 1.25rem !important;
	border-width: 1px !important;
	border-style: solid !important;
	font-weight: 500 !important;
	font-size: 0.875rem !important;
	font-family: "Inter", ui-sans-serif, system-ui, sans-serif !important;
	cursor: pointer !important;
	transition: all 0.3s ease !important;
	line-height: 1.4 !important;
}
/* Active tab (Education Sector) — gold bg, black text */
#root #who .flex.gap-3 button.bg-gold {
	background-color: #FFD000 !important;
	color: #000000 !important;
	border-color: #FFD000 !important;
	box-shadow: 0 0 24px -4px rgba(255,208,0,0.6),
		0 0 0 1px rgba(255,208,0,0.30),
		0 10px 40px -10px rgba(255,208,0,0.50),
		0 0 80px -20px rgba(255,208,0,0.60) !important;
}
#root #who .flex.gap-3 button.bg-gold svg {
	color: #000000 !important;
	width: 1rem !important;
	height: 1rem !important;
	flex-shrink: 0 !important;
}
/* Inactive tab (Corporate Sector) — glass bg, muted text */
#root #who .flex.gap-3 button.glass {
	background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.01)) !important;
	backdrop-filter: blur(14px) saturate(140%) !important;
	-webkit-backdrop-filter: blur(14px) saturate(140%) !important;
	border-color: rgba(255,255,255,0.15) !important;
	color: rgba(255,255,255,0.72) !important;
}
#root #who .flex.gap-3 button.glass:hover {
	border-color: rgba(255,255,255,0.30) !important;
	color: #ffffff !important;
}
#root #who .flex.gap-3 button.glass svg {
	color: #FFD000 !important;
	width: 1rem !important;
	height: 1rem !important;
	flex-shrink: 0 !important;
}
/* Gap between tab buttons */
#root #who .flex.gap-3 {
	display: flex !important;
	gap: 0.75rem !important;
	margin-bottom: 4rem !important;
}

/*
 * THE PROBLEM card — bullet list spacing
 * React uses space-y-2.5 (0.625rem between items).
 * Tailwind v4 space-y applies margin-block-end on :not(:last-child).
 * WP theme or specificity issues cause excessive gaps.
 */
#root #who .space-y-2\.5 > * {
	margin-top: 0 !important;
	margin-bottom: 0 !important;
	margin-block-start: 0 !important;
	margin-block-end: 0 !important;
}
#root #who .space-y-2\.5 > * + * {
	margin-top: 0.625rem !important;
	margin-block-start: 0.625rem !important;
}
/* Pain point items — compact flex layout */
#root #who .space-y-2\.5 .flex.items-start {
	display: flex !important;
	align-items: flex-start !important;
	gap: 0.75rem !important;
	padding: 0 !important;
}
#root #who .space-y-2\.5 .flex.items-start span {
	font-size: 0.875rem !important;
	line-height: 1.4 !important;
	color: rgba(255,255,255,0.72) !important;
}
/* THE PROBLEM card internal spacing */
#root #who .rounded-3xl.glass .mb-4 {
	margin-bottom: 1rem !important;
}
#root #who .rounded-3xl.glass .mb-5 {
	margin-bottom: 1.25rem !important;
}
#root #who .rounded-3xl.glass .mb-6 {
	margin-bottom: 1.5rem !important;
}
/*
 * CRITICAL: WordPress theme content wrappers apply max-width (often 1200px or less)
 * which constrains #root and makes all sections narrower than full-width.
 * We must remove max-width, padding, and margin from every theme wrapper
 * that sits between the viewport and #root.
 *
 * We do NOT touch overflow here — that is handled separately above to preserve sticky.
 */
.site-main,
.entry-content,
.page .entry-content,
.type-page .entry-content,
#page,
#content,
.site-content,
.ast-container,
.ast-page-builder-template,
.post-content,
.page-content,
.content-area,
.main-content,
#main,
.site,
.site-inner,
.wp-site-blocks,
.is-layout-flow,
.is-layout-constrained,
.entry,
.hentry,
.single-post-content,
.container,
.container-fluid {
	overflow: visible !important;
	transform: none !important;
	will-change: auto !important;
	contain: none !important;
	max-width: none !important;
	width: 100% !important;
	padding-left: 0 !important;
	padding-right: 0 !important;
	margin-left: 0 !important;
	margin-right: 0 !important;
	box-sizing: border-box !important;
}

/*
 * ═══════════════════════════════════════════════════════════════════════════
 * JOURNEY SECTION — progress dots & card transitions
 * ═══════════════════════════════════════════════════════════════════════════
 */
/* Progress dot buttons — WP theme forces them to relative/block */
#root section .h-1\.5.rounded-full.bg-gold {
	height: 0.375rem !important;
	border-radius: 9999px !important;
	background-color: #FFD000 !important;
	border: none !important;
	padding: 0 !important;
	display: inline-block !important;
	min-width: 0.5rem !important;
}
/* Gap between dots */
#root section .gap-2\.5 {
	gap: 0.625rem !important;
}
/* Journey grid */
@media (min-width: 1024px) {
	#root section .lg\:grid-cols-\[1fr_1\.15fr\] {
		grid-template-columns: 1fr 1.15fr !important;
	}
}
#root section .gap-16 {
	gap: 4rem !important;
}

/*
 * ═══════════════════════════════════════════════════════════════════════════
 * CAREERS / JOBS PORTAL SECTION — spacing
 * ═══════════════════════════════════════════════════════════════════════════
 */
/* Section padding */
#root #careers.py-28 {
	padding-top: 7rem !important;
	padding-bottom: 7rem !important;
}
/* Grid gap between left copy and right card */
#root #careers .gap-12 {
	gap: 3rem !important;
}
/* mt-3 after label */
#root #careers .mt-3 {
	margin-top: 0.75rem !important;
}
/* mt-5 after heading */
#root #careers .mt-5 {
	margin-top: 1.25rem !important;
}
/* mt-6 for the benefit list */
#root #careers .mt-6 {
	margin-top: 1.5rem !important;
}
/* mt-8 for "See the Jobs Portal" CTA */
#root #careers .mt-8 {
	margin-top: 2rem !important;
}
/* space-y-3 between benefit cards */
#root #careers .space-y-3 > * + * {
	margin-top: 0.75rem !important;
}
/* Benefit card padding */
#root #careers li.rounded-2xl.glass-gold {
	padding: 1rem !important;
	border-radius: 1rem !important;
}
/* Jobs card internal spacing */
#root #careers .rounded-3xl.glass .space-y-3 > * + * {
	margin-top: 0.75rem !important;
}
#root #careers .rounded-3xl.glass .mb-5 {
	margin-bottom: 1.25rem !important;
}

/*
 * ═══════════════════════════════════════════════════════════════════════════
 * FAQ SECTION — accordion behavior & icon placement
 * ═══════════════════════════════════════════════════════════════════════════
 */
/* FAQ item button — ensure flex justify-between layout (icon on right) */
#root #faq .rounded-2xl.glass button {
	width: 100% !important;
	display: flex !important;
	align-items: center !important;
	justify-content: space-between !important;
	gap: 1rem !important;
	padding: 1.25rem 1.5rem !important;
	text-align: left !important;
	border: none !important;
	background: transparent !important;
	border-radius: 0 !important;
}
/* FAQ question text */
#root #faq .rounded-2xl.glass button .font-display {
	font-family: "Space Grotesk", ui-sans-serif, system-ui, sans-serif !important;
	font-weight: 600 !important;
	font-size: 1rem !important;
	color: #fff !important;
	flex: 1 !important;
}
@media (min-width: 640px) {
	#root #faq .rounded-2xl.glass button .font-display {
		font-size: 1.125rem !important;
	}
}
/* +/× icon circle — always on the right */
#root #faq .rounded-2xl.glass button .size-8 {
	width: 2rem !important;
	height: 2rem !important;
	min-width: 2rem !important;
	flex-shrink: 0 !important;
	display: grid !important;
	place-items: center !important;
	border-radius: 9999px !important;
	background: linear-gradient(180deg, rgba(255,208,0,0.10), rgba(255,208,0,0.02)) !important;
	border: 1px solid rgba(255,208,0,0.25) !important;
	color: #FFD000 !important;
	order: 2 !important;
}
/* FAQ answer area */
#root #faq .rounded-2xl.glass .text-muted-foreground.text-sm {
	padding: 0 1.5rem 1.5rem !important;
	color: rgba(255,255,255,0.72) !important;
	font-size: 0.875rem !important;
	line-height: 1.6 !important;
}
/* FAQ items spacing */
#root #faq .space-y-2 > * + * {
	margin-top: 0.5rem !important;
}
/* FAQ section heading spacing */
#root #faq .mt-12 {
	margin-top: 3rem !important;
}

/*
 * ═══════════════════════════════════════════════════════════════════════════
 * MOBILE RESPONSIVENESS FIXES — ALL scoped inside media queries.
 * Desktop (≥1024px) is 100% untouched.
 * ═══════════════════════════════════════════════════════════════════════════
 */

/* Mobile-specific fixes (< 768px) */
@media (max-width: 767px) {
	/* Prevent horizontal scroll */
	#root, #root main { max-width: 100vw !important; overflow-x: clip !important; }
	#root section { max-width: 100% !important; box-sizing: border-box !important; }
	/* Word wrap */
	#root h1, #root h2, #root h3, #root h4,
	#root p, #root li { word-wrap: break-word !important; overflow-wrap: break-word !important; }

	/* Reduce section padding on mobile */
	#root .py-28 {
		padding-top: 3.5rem !important;
		padding-bottom: 3.5rem !important;
	}
	#root .pt-36 {
		padding-top: 5rem !important;
	}
	#root .pt-44 {
		padding-top: 6rem !important;
	}

	/* Headings: scale down for mobile */
	#root h1 {
		font-size: 1.75rem !important;
		line-height: 1.15 !important;
	}
	#root h2 {
		font-size: 1.5rem !important;
		line-height: 1.15 !important;
	}

	/* Containers: proper mobile padding */
	#root .px-4 {
		padding-left: 1rem !important;
		padding-right: 1rem !important;
	}
	#root .px-6 {
		padding-left: 1.25rem !important;
		padding-right: 1.25rem !important;
	}

	/* Grid: force single column on mobile */
	#root .grid[class*="lg:grid-cols"] {
		grid-template-columns: 1fr !important;
	}
	#root .grid.sm\:grid-cols-2 {
		grid-template-columns: 1fr !important;
	}
	#root .grid.lg\:grid-cols-3 {
		grid-template-columns: 1fr !important;
	}

	/* ── AI FEATURES SECTION (mobile) ── */
	/* Disable sticky behavior on mobile — it causes overlapping */
	#root section[aria-label="AI Features"] .sticky {
		position: relative !important;
	}
	#root section[aria-label="AI Features"] .sticky.top-0.h-screen {
		height: auto !important;
		min-height: auto !important;
	}
	#root section[aria-label="AI Features"] .sticky.min-h-screen {
		min-height: auto !important;
		padding-bottom: 1rem !important;
	}
	#root section[aria-label="AI Features"] .sticky.min-h-screen > .flex.min-h-screen {
		min-height: auto !important;
		padding-top: 2rem !important;
		padding-bottom: 2rem !important;
	}
	#root section[aria-label="AI Features"] .flex.min-h-screen {
		min-height: auto !important;
	}
	/* Hero section height on mobile */
	#root section[aria-label="AI Features"] .h-screen {
		height: auto !important;
		min-height: 80vh !important;
	}
	/* AI Features grid buttons: single column */
	#root section[aria-label="AI Features"] .grid.gap-3 {
		grid-template-columns: 1fr !important;
		gap: 0.5rem !important;
	}
	#root section[aria-label="AI Features"] .grid button {
		padding: 0.75rem 1rem !important;
		font-size: 0.8125rem !important;
	}
	/* Reduce AI Features gap */
	#root section[aria-label="AI Features"] .gap-12 {
		gap: 1.5rem !important;
	}
	/* Curved divider: reduce height on mobile */
	#root section[aria-label="AI Features"] .h-\[25vh\] {
		height: 12vh !important;
	}

	/* ── JOURNEY SECTION (mobile) ── */
	/* Disable sticky on mobile to prevent overlap */
	#root section[style*="height"] {
		height: auto !important;
	}
	#root section .sticky[style*="height: 100dvh"] {
		height: auto !important;
		min-height: auto !important;
		position: relative !important;
	}
	#root section .gap-16 {
		gap: 1.5rem !important;
	}
	/* Journey card grid */
	#root section .lg\:grid-cols-\[1fr_1\.15fr\] {
		grid-template-columns: 1fr !important;
	}
	/* Journey visual panel */
	#root section .pt-24 {
		padding-top: 4rem !important;
	}

	/* ── WHO THIS IS FOR — COMPARISON TABLE REDESIGN (mobile) ── */
	/* Tab buttons: stack vertically */
	#root #who .flex.gap-3 {
		flex-direction: column !important;
		margin-bottom: 2rem !important;
	}
	#root #who .flex.gap-3 button {
		width: 100% !important;
		justify-content: center !important;
		font-size: 0.8125rem !important;
		padding: 0.625rem 1rem !important;
	}
	/* Problem card padding */
	#root #who .p-8 {
		padding: 1.25rem !important;
	}
	/* Stats cards */
	#root #who .text-5xl {
		font-size: 2rem !important;
	}
	#root #who .p-6 {
		padding: 1.25rem !important;
	}
	/*
	 * Comparison table → convert to grouped card layout on mobile.
	 * Each row of 3 cells (need | theirs | ours) becomes a visible card.
	 * The table header row is hidden.
	 */
	/* Container: remove table border/radius, let cards breathe */
	#root #who .rounded-3xl.glass.overflow-hidden.border {
		background: transparent !important;
		border: none !important;
		backdrop-filter: none !important;
		-webkit-backdrop-filter: none !important;
		border-radius: 0 !important;
		overflow: visible !important;
	}
	/* The grid itself: single column */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] {
		grid-template-columns: 1fr !important;
		gap: 0 !important;
		border: none !important;
	}
	/* Hide the header row — first 3 children (WHAT'S NEEDED, MOST PLATFORMS, UPSKILLED) */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] > .border-b:first-child,
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] > .border-b:first-child ~ .border-b .px-6.py-5 {
		/* These are kept but styled as labels */
	}
	/* ALL cells: basic mobile styling */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] > * {
		border-left: none !important;
		border-right: none !important;
		padding: 0.75rem 1rem !important;
		font-size: 0.8125rem !important;
		line-height: 1.5 !important;
		border-bottom: 1px solid rgba(255,255,255,0.05) !important;
	}
	/* "WHAT'S NEEDED" items — make them stand out as category headers */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] > *:nth-child(3n+1) {
		background: rgba(255,255,255,0.03) !important;
		border-top: 1px solid rgba(255,255,255,0.08) !important;
		margin-top: 0.75rem !important;
		border-radius: 0.5rem 0.5rem 0 0 !important;
		font-weight: 600 !important;
		color: #fff !important;
	}
	/* "MOST PLATFORMS" items — red/negative with ✗ icon visible */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] > *:nth-child(3n+2) {
		padding-left: 1.5rem !important;
		opacity: 0.7 !important;
	}
	/* "UPSKILLED" items — gold accent, positive */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] > *:nth-child(3n) {
		border-left: 3px solid #FFD000 !important;
		background: rgba(255,208,0,0.04) !important;
		border-radius: 0 0 0.5rem 0.5rem !important;
		border-bottom: none !important;
		margin-bottom: 0.25rem !important;
	}
	/* First 3 items (header row): compact labels */
	#root #who .grid-cols-\[1\.5fr_1fr_1\.3fr\] .border-b:first-child {
		display: none !important;
	}

	/* ── JOURNEY SECTION MOBILE REDESIGN ── */
	/* Remove the extreme height used for scroll-driven animation */
	#root section[style*="height:"] {
		height: auto !important;
	}
	/* Make the sticky container flow normally */
	#root section .sticky.overflow-hidden[style*="height: 100dvh"],
	#root section .sticky.overflow-hidden[style*="height:100dvh"] {
		height: auto !important;
		min-height: auto !important;
		position: relative !important;
		overflow: visible !important;
		padding-top: 3rem !important;
		padding-bottom: 2rem !important;
	}
	/* Journey grid: stack vertically */
	#root section .lg\:grid-cols-\[1fr_1\.15fr\] {
		grid-template-columns: 1fr !important;
		gap: 1.5rem !important;
		height: auto !important;
	}
	/* Left text panel */
	#root section .lg\:grid-cols-\[1fr_1\.15fr\] > .flex.flex-col.justify-start {
		padding-top: 0 !important;
	}
	/* Right card panel — show cards stacked, not absolutely positioned */
	#root section .lg\:grid-cols-\[1fr_1\.15fr\] > .relative.flex.flex-col.overflow-hidden {
		position: relative !important;
		overflow: visible !important;
		min-height: 300px !important;
	}
	/* Journey cards — make only active one visible */
	#root section .lg\:grid-cols-\[1fr_1\.15fr\] > .relative [style*="position: absolute"] {
		position: relative !important;
		top: auto !important;
		left: auto !important;
		right: auto !important;
	}
	/* Progress dots area — proper spacing */
	#root section .mt-10.flex.items-center.gap-2\.5 {
		margin-top: 1.5rem !important;
	}

	/* ── SECURITY SECTION MOBILE REDESIGN ── */
	/*
	 * On mobile: HIDE the entire shield/orbit visual completely.
	 * It's a decorative element that doesn't work on small screens.
	 * The compliance cards below carry all the meaningful information.
	 */
	#root #security .lg\:grid-cols-\[1fr_1\.4fr\] {
		grid-template-columns: 1fr !important;
	}
	/* Hide the shield visual panel entirely on mobile */
	#root #security .lg\:grid-cols-\[1fr_1\.4fr\] > .rounded-3xl.glass {
		display: none !important;
	}
	/* Standards cards (SOC 2, HIPAA, ISO): single column */
	#root #security .sm\:grid-cols-3 {
		grid-template-columns: 1fr !important;
		gap: 0.625rem !important;
	}
	/* Feature cards: single column */
	#root #security .sm\:grid-cols-2 {
		grid-template-columns: 1fr !important;
		gap: 0.625rem !important;
	}
	/* Card padding: comfortable for mobile */
	#root #security .rounded-2xl.glass.p-5,
	#root #security .rounded-2xl.glass-gold.p-5 {
		padding: 1rem 1.25rem !important;
	}
	/* Reduce spacing between card groups */
	#root #security .space-y-6 > * + * {
		margin-top: 1rem !important;
	}
	/* Feature cards: compact icon + text layout */
	#root #security .rounded-2xl.glass.p-5.flex.gap-4 {
		gap: 0.75rem !important;
	}
	#root #security .rounded-2xl.glass .size-10 {
		width: 2rem !important;
		height: 2rem !important;
		min-width: 2rem !important;
		border-radius: 0.5rem !important;
	}
	#root #security .rounded-2xl.glass .size-10 svg {
		width: 1rem !important;
		height: 1rem !important;
	}

	/* ── CAREERS / JOBS PORTAL (mobile) ── */
	#root #careers .gap-12 {
		gap: 1.5rem !important;
	}
	#root #careers .grid[class*="lg:grid-cols"] {
		grid-template-columns: 1fr !important;
	}
	#root #careers .rounded-3xl.glass.p-6 {
		padding: 1.25rem !important;
	}
	#root #careers .gap-12 {
		gap: 1.5rem !important;
	}
	#root #careers .grid[class*="lg:grid-cols"] {
		grid-template-columns: 1fr !important;
	}
	#root #careers .rounded-3xl.glass.p-6 {
		padding: 1.25rem !important;
	}

	/* ── FAQ SECTION (mobile) ── */
	/* Prevent text overflow */
	#root #faq .rounded-2xl.glass {
		max-width: 100% !important;
		overflow: hidden !important;
	}
	#root #faq .rounded-2xl.glass button {
		padding: 0.875rem 1rem !important;
		gap: 0.5rem !important;
	}
	#root #faq .rounded-2xl.glass button .font-display {
		font-size: 0.875rem !important;
		white-space: normal !important;
		word-break: break-word !important;
	}
	#root #faq .rounded-2xl.glass .text-muted-foreground.text-sm {
		padding: 0 1rem 1rem !important;
		font-size: 0.8125rem !important;
	}
	/* FAQ container padding */
	#root #faq .max-w-5xl {
		padding-left: 0.75rem !important;
		padding-right: 0.75rem !important;
	}

	/* ── IMPACT SECTION (mobile) ── */
	#root #impact .grid-cols-2 {
		grid-template-columns: 1fr !important;
	}

	/* ── SECURITY SECTION (mobile) ── */
	#root #security .grid[class*="grid-cols"] {
		grid-template-columns: 1fr !important;
	}

	/* ── CTA SECTION (mobile) ── */
	#root .flex.flex-col.sm\:flex-row {
		flex-direction: column !important;
		align-items: stretch !important;
		gap: 0.75rem !important;
	}
	#root .flex.flex-col.sm\:flex-row a,
	#root .flex.flex-col.sm\:flex-row button {
		text-align: center !important;
		justify-content: center !important;
		width: 100% !important;
	}

	/* ── GENERAL MOBILE FIXES ── */
	/* Reduce all gap values on mobile */
	#root .gap-8 { gap: 1.5rem !important; }
	#root .gap-10 { gap: 2rem !important; }
	#root .gap-12 { gap: 2rem !important; }

	/* Mockup cards: ensure they fit */
	#root .max-w-md,
	#root .max-w-lg {
		max-width: 100% !important;
	}

	/* Reduce large decorative blobs */
	#root [class*="size-\[32rem\]"],
	#root [class*="size-\[36rem\]"],
	#root [class*="size-\[40rem\]"] {
		width: 14rem !important;
		height: 14rem !important;
	}

	/* Reduce margin-top values that are too large on mobile */
	#root .mt-14 { margin-top: 2rem !important; }
	#root .mt-16 { margin-top: 2.5rem !important; }
	#root .mb-14 { margin-bottom: 2rem !important; }
	#root .mb-16 { margin-bottom: 2.5rem !important; }
}

/* Very small mobile (< 380px) — e.g. iPhone SE, Galaxy S small */
@media (max-width: 379px) {
	#root h1 {
		font-size: 1.5rem !important;
	}
	#root h2 {
		font-size: 1.25rem !important;
	}
	#root .px-4 {
		padding-left: 0.75rem !important;
		padding-right: 0.75rem !important;
	}
	#root .px-6 {
		padding-left: 1rem !important;
		padding-right: 1rem !important;
	}
	/* FAQ even smaller text */
	#root #faq .rounded-2xl.glass button .font-display {
		font-size: 0.8125rem !important;
	}
}

	/* Tablet (768px - 1023px) */
	@media (min-width: 768px) and (max-width: 1023px) {
		#root section[aria-label="AI Features"] .grid.sm\:grid-cols-2 {
			grid-template-columns: repeat(2, 1fr) !important;
		}
		#root section[aria-label="AI Features"] .gap-12 {
			gap: 2.5rem !important;
		}
	}

	/* ── CTA SECTION ALIGNMENT FIXES (Global - Desktop, Tablet, Mobile) ── */
	#root #cta,
	#root #cta .text-center,
	#root #cta p,
	#root #cta h2,
	#root #cta div {
		text-align: center !important;
	}
	#root #cta p {
		text-align: center !important;
		margin-left: auto !important;
		margin-right: auto !important;
		display: block !important;
		max-width: 42rem !important;
		width: 100% !important;
	}
</style>
		<?php
	}

	/**
	 * Output JSON-LD Schema Markup in <head> for 100% SEO Rich Snippets.
	 */
	public static function output_schema_markup() {
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'upskilled_landing' ) ) {
			return;
		}
		$js_url = Upskilled_Asset_Loader::get_js_url();
		?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<?php if ( $js_url ) : ?>
<link rel="modulepreload" href="<?php echo esc_url( $js_url ); ?>">
<?php endif; ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "SoftwareApplication",
  "name": "Upskilled AI",
  "applicationCategory": "EducationalApplication",
  "operatingSystem": "Web",
  "description": "AI-powered learning platform with personalized AI tutors, real-time doubt solving, automated grading, and Jupyter labs for higher ed, K-12, and corporate enterprise.",
  "url": "<?php echo esc_url( get_permalink() ); ?>"
}
</script>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {
      "@type": "Question",
      "name": "What is Upskilled?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Upskilled is an enterprise learning platform that pairs hands-on courses with a live AI tutor, instructor-reviewed discussions, and AI-drafted grading, supporting courses, live cohorts, certified learning paths, and team deployment."
      }
    },
    {
      "@type": "Question",
      "name": "How is Upskilled different from traditional LMS platforms?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Upskilled adds an instructor-controlled AI layer. Learners get instant cited answers while instructors review AI-supported discussions and grading before outputs reach students."
      }
    },
    {
      "@type": "Question",
      "name": "Does Upskilled support hands-on technical learning?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Yes. Upskilled includes native Jupyter Labs, machine learning, data science, deep learning, and structured course examples with live cohorts and certificates."
      }
    },
    {
      "@type": "Question",
      "name": "Can organizations post job opportunities on Upskilled?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Yes. The platform includes a Jobs Portal matching learners to roles based on demonstrated competency."
      }
    },
    {
      "@type": "Question",
      "name": "Can educational institutions use Upskilled?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Yes. Educational institutions can deliver courses, run live cohorts, organize learning paths, and issue certificates on completion."
      }
    }
  ]
}
</script>
		<?php
	}

	public static function render() {
		if ( self::$rendered ) {
			return '<!-- Upskilled: already rendered -->';
		}
		self::$rendered = true;

		// Raw HTML content served directly by PHP for 100% SEO visibility in View Page Source & search engine crawlers.
		// Exact 1:1 text match with all React components in upskilledaidesign/src/components/site/.
		// React mounts seamlessly over #root upon JS execution.
		$html  = '<div id="root">
	<main class="relative min-h-screen overflow-x-clip">
		<!-- HERO SECTION -->
		<section id="top" class="relative isolate overflow-hidden pt-36 sm:pt-44 pb-24">
			<div class="relative mx-auto max-w-7xl px-4">
				<div class="mx-auto inline-flex items-center gap-2 rounded-full glass px-3 py-1 text-xs text-muted-foreground">
					<span class="relative inline-flex">
						<span class="size-1.5 rounded-full bg-gold"></span>
					</span>
					AI-POWERED LEARNING PLATFORM
				</div>
				<div class="mt-8 grid lg:grid-cols-[1.05fr_1fr] gap-10 lg:gap-14 items-center">
					<div>
						<h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-bold leading-[1.05] tracking-tight">
							<span class="block">AI-Powered learning</span>
							<span class="block">management</span>
							<span class="block">software for <span class="text-gold text-glow-gold">Modern</span></span>
							<span class="block text-gold text-glow-gold">Learning</span>
						</h1>
						<div class="mt-6 max-w-xl space-y-4 text-base sm:text-lg text-muted-foreground">
							<p>
								Upskilled is an AI-powered <strong class="text-foreground font-semibold">Learning Management System</strong> for educational institutions and enterprises, combining AI tutors, integrated coding labs, automated assessments, career pathways, and learning intelligence to build real-world skills with measurable impact.
							</p>
						</div>
						<div class="mt-8 flex flex-wrap items-center gap-3">
							<button onclick="openPopup(event)" class="popmake-234602 inline-flex items-center gap-2 rounded-full glass px-5 py-3 text-sm text-foreground hover:bg-white/5 transition-colors">
								<span class="text-gold">💬</span> Book a Demo
							</button>
						</div>
					</div>
					<div class="relative h-[420px] sm:h-[520px] lg:h-[600px] rounded-3xl glass overflow-hidden">
						<div class="absolute top-4 left-4 flex items-center gap-2 text-[10px] tracking-widest text-muted-foreground font-mono">
							<span class="size-1.5 rounded-full bg-gold animate-pulse"></span>
							LIVE · AI LEARNING GRAPH
						</div>
						<div class="absolute bottom-4 right-4 rounded-lg glass-gold px-3 py-2 text-xs">
							<div class="font-mono text-gold">capability.score</div>
							<div class="font-display text-lg font-bold">98.4</div>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- TRUST MARQUEE -->
		<section class="py-12 border-y border-white/5 bg-black/40">
			<div class="mx-auto max-w-7xl px-4 text-center">
				<p class="text-xs uppercase tracking-widest text-muted-foreground font-mono">
					TRUSTED BY LEADING UNIVERSITIES, BOOTCAMPS & GLOBAL ENTERPRISES
				</p>
			</div>
		</section>

		<!-- WHO IT IS FOR -->
		<section id="who" class="relative py-28 overflow-hidden">
			<div class="mx-auto max-w-7xl px-4">
				<div class="text-center max-w-3xl mx-auto">
					<div class="text-xs tracking-[0.25em] text-gold font-mono uppercase">TARGET AUDIENCE</div>
					<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold">
						Built for <span class="text-gold text-glow-gold">Education & Corporate Enterprise</span>
					</h2>
					<p class="mt-5 text-muted-foreground">
						Whether you are a university updating curriculum for the AI era or an enterprise onboarding thousands of employees, Upskilled provides the intelligent infrastructure you need.
					</p>
				</div>
				<div class="mt-14 grid md:grid-cols-2 gap-8">
					<!-- Education Sector -->
					<div class="rounded-3xl glass p-8 border border-gold/40">
						<h3 class="text-2xl font-bold text-white flex items-center gap-3">
							<span>🎓</span> Education Sector
						</h3>
						<p class="mt-3 text-gold font-medium">Every 72 hours, students graduate into jobs that don\'t exist anymore.</p>
						<p class="mt-2 text-sm text-muted-foreground">
							While you\'re teaching last year\'s curriculum, companies are hiring for skills that didn\'t exist 6 months ago. Your students aren\'t just competing for jobs — they\'re competing against AI. Static LMS platforms lock you into outdated content delivery.
						</p>
						<div class="mt-6 grid grid-cols-3 gap-2 text-center">
							<div class="glass p-3 rounded-xl">
								<div class="text-lg font-bold text-gold">40%</div>
								<div class="text-[10px] text-muted-foreground">of job skills obsolete by 2027</div>
							</div>
							<div class="glass p-3 rounded-xl">
								<div class="text-lg font-bold text-gold">8 hrs</div>
								<div class="text-[10px] text-muted-foreground">avg learner wait for doubt resolution</div>
							</div>
							<div class="glass p-3 rounded-xl">
								<div class="text-lg font-bold text-gold">12 wks</div>
								<div class="text-[10px] text-muted-foreground">early dropout detection by AI</div>
							</div>
						</div>
						<ul class="mt-6 space-y-2 text-xs text-white/80">
							<li>✖ Students demand relevance, not just credentials</li>
							<li>✖ Your current LMS can\'t keep pace with industry change</li>
							<li>✖ Employers are rejecting graduates with outdated skill sets</li>
							<li>✖ No career outcomes after certification</li>
						</ul>
					</div>
					<!-- Corporate Sector -->
					<div class="rounded-3xl glass p-8 border border-white/20">
						<h3 class="text-2xl font-bold text-white flex items-center gap-3">
							<span>🏢</span> Corporate Sector
						</h3>
						<p class="mt-3 text-white/90 font-medium">New hires are costing you more and delivering value later than they should.</p>
						<p class="mt-2 text-sm text-muted-foreground">
							Without a structured LMS-driven onboarding program, new hires take significantly longer to reach full productivity. They ask the same questions repeatedly. They make avoidable errors. First-year turnover in many industries runs above 30%.
						</p>
						<div class="mt-6 grid grid-cols-3 gap-2 text-center">
							<div class="glass p-3 rounded-xl">
								<div class="text-lg font-bold text-gold">1.5×</div>
								<div class="text-[10px] text-muted-foreground">longer time-to-productivity without onboarding</div>
							</div>
							<div class="glass p-3 rounded-xl">
								<div class="text-lg font-bold text-gold">30%+</div>
								<div class="text-[10px] text-muted-foreground">first-year employee turnover</div>
							</div>
							<div class="glass p-3 rounded-xl">
								<div class="text-lg font-bold text-gold">80%</div>
								<div class="text-[10px] text-muted-foreground">reduction in grading time with AI</div>
							</div>
						</div>
						<ul class="mt-6 space-y-2 text-xs text-white/80">
							<li>✖ Inconsistent onboarding = inconsistent performance at scale</li>
							<li>✖ Static learning paths don\'t adapt to individual skill gaps</li>
							<li>✖ Manual compliance reporting creates audit risk</li>
							<li>✖ Proprietary platforms mean vendor lock-in forever</li>
						</ul>
					</div>
				</div>
			</div>
		</section>

		<!-- LEARNING GAP -->
		<section id="platform" class="relative py-28">
			<div class="mx-auto max-w-7xl px-4">
				<div class="max-w-3xl">
					<div class="text-xs tracking-[0.25em] text-gold font-mono">WHY UPSKILLED EXISTS</div>
					<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold leading-[1.05]">
						Every other platform delivers content. <span class="text-gold text-glow-gold">Upskilled builds capability.</span>
					</h2>
					<div class="mt-6 space-y-4 text-muted-foreground max-w-2xl">
						<p>The difference is not a feature list. The difference is architecture. Traditional LMS software was built to host and deliver content.</p>
						<p>These platforms measure whether someone <span class="text-foreground font-medium">clicked through a course</span> — not whether that person can actually do the job. Upskilled was built around a fundamentally different belief.</p>
					</div>
				</div>
				<div class="mt-14 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<div class="font-display text-4xl font-bold text-gold/30">01</div>
						<h3 class="mt-3 font-display text-lg font-semibold text-white">Integrated JupyterHub Labs</h3>
						<p class="mt-2 text-sm text-muted-foreground">Learners write real code, analyze real datasets, build real models — inside the lesson. No separate tools. No environment setup. The AI Tutor is embedded in every notebook. This is the capability gap that no other LMS has closed.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<div class="font-display text-4xl font-bold text-gold/30">02</div>
						<h3 class="mt-3 font-display text-lg font-semibold text-white">Six AI Tools, All Native</h3>
						<p class="mt-2 text-sm text-muted-foreground">AI Tutor · AI Quiz Generator · AI Auto-Grading · AI Doubt Solver · AI Content Assistant · AI Learning Intelligence. Not bolted on. Not behind a premium tier. Built into every interaction across every lesson, lab, and assessment.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<div class="font-display text-4xl font-bold text-gold/30">03</div>
						<h3 class="mt-3 font-display text-lg font-semibold text-white">Measurable Skill Outcomes</h3>
						<p class="mt-2 text-sm text-muted-foreground">Every assessment, lab completion, and course progression generates evidence of actual competency. Not just attendance. Evidence that holds up to accreditation review, regulatory audit, and L&D budget defense.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<div class="font-display text-4xl font-bold text-gold/30">04</div>
						<h3 class="mt-3 font-display text-lg font-semibold text-white">Integrated Jobs Portal</h3>
						<p class="mt-2 text-sm text-muted-foreground">Learning connects directly to career outcomes. Learners are matched to opportunities based on demonstrated skills. Universities prove graduate employability. Companies build internal succession pipelines. The learning-to-career loop finally closes.</p>
					</div>
				</div>
			</div>
		</section>

		<!-- JUPYTER LABS -->
		<section class="relative py-28">
			<div class="mx-auto max-w-7xl px-4 grid lg:grid-cols-2 gap-12 items-center">
				<div>
					<div class="text-xs tracking-[0.25em] text-gold font-mono">BUILT-IN JUPYTER LABS</div>
					<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold">
						Stop Switching Between <br />
						<span class="text-gold text-glow-gold">Learning and Doing.</span>
					</h2>
					<p class="mt-6 text-muted-foreground max-w-xl">
						Most platforms teach coding. <span class="text-foreground font-medium">Upskilled lets learners code.</span> Integrated Jupyter Labs allow learners to write code, run programs, analyze data, build projects, and experiment with ideas without leaving the learning experience.
					</p>
					<p class="mt-4 text-muted-foreground max-w-xl">
						No separate tools. No setup headaches. No disconnected workflows. Just seamless learning and practical application in a single environment.
					</p>
					<div class="mt-8 flex flex-wrap gap-2">
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">Python</span>
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">R</span>
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">SQL</span>
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">PyTorch</span>
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">TensorFlow</span>
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">pandas</span>
						<span class="text-xs font-mono px-3 py-1 rounded-full glass text-gold">scikit-learn</span>
					</div>
				</div>
				<div class="relative rounded-2xl glass overflow-hidden shadow-2xl">
					<div class="flex items-center justify-between px-4 py-3 border-b border-white/5 bg-black/40">
						<div class="text-[10px] font-mono text-muted-foreground">capability_lab.ipynb</div>
						<div class="text-[10px] font-mono text-gold">STATUS: RUNNING</div>
					</div>
					<div class="p-5 font-mono text-[12.5px] space-y-2 min-h-[300px]">
						<div class="text-gold">import upskilled as us</div>
						<div class="text-gold">from upskilled.ai import Tutor</div>
						<div class="text-white">tutor = Tutor(course=\'ML-101\')</div>
						<div class="text-muted-foreground"># Hands-on lab — no setup required</div>
						<div class="text-white">model = tutor.suggest_model(data)</div>
						<div class="text-white">score = model.fit(X, y).evaluate()</div>
						<div class="text-gold">print(f\'Capability: {score:.2%}\')</div>
					</div>
				</div>
			</div>
		</section>

		<!-- ADVANCED AI TOOLS -->
		<section id="ai-features" class="relative" aria-label="AI Features">
			<div class="sticky top-0 h-screen w-full overflow-hidden">
				<div class="relative z-10 flex h-full flex-col justify-between px-6 py-16 md:px-12 lg:px-20">
					<div class="pt-16 md:pt-24 lg:pt-32">
						<h2 class="max-w-5xl font-bold text-3xl leading-[1.05] tracking-tight text-white sm:text-4xl lg:text-5xl">
							AI Features
						</h2>
						<p class="mt-6 max-w-xl text-lg leading-relaxed text-white/80 md:text-xl">
							Powerful AI built into every step of the learning experience — so educators and learners move faster, smarter, and together.
						</p>
					</div>
				</div>
			</div>
			<div class="mx-auto max-w-7xl px-4 py-28">
				<div class="space-y-24">
					<!-- 1. Personal AI Tutor -->
					<div id="personal-ai-tutor" class="grid lg:grid-cols-2 gap-12 items-center">
						<div>
							<span class="text-xs font-mono text-gold tracking-widest uppercase">Personal AI Tutor</span>
							<h3 class="mt-2 text-3xl font-bold text-white">Personal AI Tutor <span class="text-gold text-glow-gold">for every learner</span></h3>
							<p class="mt-4 text-muted-foreground">Get instant, context-aware support inside lessons, assignments, and learning activities. Available 24/7 to explain concepts, guide learners, and provide help exactly when it\'s needed.</p>
							<ul class="mt-6 space-y-2 text-sm text-white/80">
								<li>✔ Personalized learning support</li>
								<li>✔ Instant explanations and guidance</li>
								<li>✔ Context-aware assistance</li>
								<li>✔ Available 24/7</li>
								<li>✔ Keeps learners progressing without delays</li>
							</ul>
						</div>
						<div class="w-full max-w-md rounded-3xl glass p-6 shadow-2xl">
							<div class="mb-4 flex items-center gap-3 border-b border-white/10 pb-4">
								<div class="flex h-10 w-10 items-center justify-center rounded-full bg-gold/20">
									<span class="text-gold">✨</span>
								</div>
								<div>
									<p class="text-sm font-semibold text-white">AI Tutor</p>
									<p class="text-xs text-muted-foreground">Online now</p>
								</div>
							</div>
							<div class="space-y-3">
								<div class="ml-auto w-3/4 rounded-2xl rounded-br-md bg-gold/20 px-4 py-3 text-sm text-white border border-gold/30">Explain this concept in a simpler way</div>
								<div class="mr-auto w-[90%] rounded-2xl rounded-bl-md glass px-4 py-3 text-sm text-muted-foreground border border-white/10">Sure! Think of it like a filter that only keeps the most important patterns from the data.</div>
								<div class="mx-auto flex w-fit items-center gap-1 rounded-full bg-gold/10 px-3 py-1 text-xs text-gold border border-gold/20">✨ AI suggested follow-up</div>
							</div>
						</div>
					</div>

					<!-- 2. AI Quiz Generator -->
					<div id="ai-quiz-generator" class="grid lg:grid-cols-2 gap-12 items-center">
						<div>
							<span class="text-xs font-mono text-gold tracking-widest uppercase">AI Quiz Generator</span>
							<h3 class="mt-2 text-3xl font-bold text-white">AI Quiz Generator <span class="text-gold text-glow-gold">for smarter assessments</span></h3>
							<p class="mt-4 text-muted-foreground">Create high-quality quizzes aligned to learning objectives in seconds. If the generated questions don\'t meet your expectations, simply regenerate them until they\'re right for your learners.</p>
							<ul class="mt-6 space-y-2 text-sm text-white/80">
								<li>✔ Generate quizzes from learning objectives</li>
								<li>✔ Multiple question formats</li>
								<li>✔ Regenerate questions instantly</li>
								<li>✔ Refine assessments with a single click</li>
								<li>✔ Save hours of manual quiz creation</li>
							</ul>
						</div>
						<div class="w-full max-w-md rounded-3xl glass p-6 shadow-2xl">
							<div class="mb-5 flex items-center justify-between">
								<div>
									<p class="text-sm font-semibold text-white">AI Quiz Generator</p>
									<p class="text-xs text-muted-foreground">From learning objective</p>
								</div>
								<div class="rounded-full bg-gold/20 px-3 py-1 text-xs font-medium text-gold border border-gold/30">5 questions</div>
							</div>
							<div class="space-y-3">
								<div class="rounded-xl border border-white/10 glass p-4">
									<p class="text-sm font-medium text-white">What is the primary goal of supervised learning?</p>
									<div class="mt-3 grid grid-cols-2 gap-2">
										<div class="rounded-lg px-3 py-2 text-xs bg-gold/20 text-gold border border-gold/30">Predict labels</div>
										<div class="rounded-lg px-3 py-2 text-xs glass text-muted-foreground border border-white/10">Cluster data</div>
										<div class="rounded-lg px-3 py-2 text-xs glass text-muted-foreground border border-white/10">Reduce dimensions</div>
										<div class="rounded-lg px-3 py-2 text-xs glass text-muted-foreground border border-white/10">Explore data</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- 3. AI Auto-Grading -->
					<div id="ai-auto-grading" class="grid lg:grid-cols-2 gap-12 items-center">
						<div>
							<span class="text-xs font-mono text-gold tracking-widest uppercase">AI Auto-Grading</span>
							<h3 class="mt-2 text-3xl font-bold text-white">AI Auto-Grading <span class="text-gold text-glow-gold">for faster feedback</span></h3>
							<p class="mt-4 text-muted-foreground">Reduce grading effort and deliver feedback faster. AI evaluates submissions using predefined criteria, allowing instructors to focus on mentoring rather than manual review.</p>
							<ul class="mt-6 space-y-2 text-sm text-white/80">
								<li>✔ Automate grading workflows</li>
								<li>✔ Generate instant feedback</li>
								<li>✔ Improve evaluation consistency</li>
								<li>✔ Reduce instructor workload</li>
								<li>✔ Accelerate learning cycles</li>
							</ul>
						</div>
						<div class="w-full max-w-md rounded-3xl glass p-6 shadow-2xl">
							<div class="mb-5 flex items-center justify-between">
								<p class="text-sm font-semibold text-white">AI Auto-Grading</p>
								<div class="flex items-center gap-1 rounded-full bg-emerald-500/20 px-2.5 py-1 text-xs font-medium text-emerald-300 border border-emerald-500/30">✔ 94% scored</div>
							</div>
							<div class="space-y-3">
								<div class="flex items-center justify-between rounded-xl border border-white/10 glass p-3"><span class="text-sm text-white">Emma R.</span><span class="text-sm font-medium text-gold">92/100</span></div>
								<div class="flex items-center justify-between rounded-xl border border-white/10 glass p-3"><span class="text-sm text-white">Liam K.</span><span class="text-sm font-medium text-gold">88/100</span></div>
								<div class="flex items-center justify-between rounded-xl border border-white/10 glass p-3"><span class="text-sm text-white">Sophia M.</span><span class="text-sm font-medium text-amber-300">Pending</span></div>
							</div>
						</div>
					</div>

					<!-- 4. AI Doubt Solver -->
					<div id="ai-doubt-solver" class="grid lg:grid-cols-2 gap-12 items-center">
						<div>
							<span class="text-xs font-mono text-gold tracking-widest uppercase">AI Doubt Solver</span>
							<h3 class="mt-2 text-3xl font-bold text-white">AI Doubt Solver <span class="text-gold text-glow-gold">for instant support</span></h3>
							<p class="mt-4 text-muted-foreground">Help learners get answers when they need them. Resolve common questions instantly and keep learning moving without unnecessary interruptions.</p>
							<ul class="mt-6 space-y-2 text-sm text-white/80">
								<li>✔ Immediate learner assistance</li>
								<li>✔ Faster doubt resolution</li>
								<li>✔ Contextual responses</li>
								<li>✔ Reduce support dependency</li>
								<li>✔ Improve learner engagement</li>
							</ul>
						</div>
						<div class="w-full max-w-md rounded-3xl glass p-6 shadow-2xl">
							<p class="mb-4 text-sm font-semibold text-white">Instant Doubt Solver</p>
							<div class="space-y-3">
								<div class="rounded-xl glass border border-white/10 p-4"><p class="text-sm font-medium text-white">How do I solve x² + 5x + 6 = 0?</p></div>
								<div class="rounded-xl border-l-4 border-gold glass p-4"><p class="text-sm text-muted-foreground">Factor it as <span class="font-semibold text-white">(x + 2)(x + 3) = 0</span>, so x = -2 or x = -3.</p></div>
							</div>
						</div>
					</div>

					<!-- 5. AI Content Assistant -->
					<div id="ai-content-assistant" class="grid lg:grid-cols-2 gap-12 items-center">
						<div>
							<span class="text-xs font-mono text-gold tracking-widest uppercase">AI Content Assistant</span>
							<h3 class="mt-2 text-3xl font-bold text-white">AI Content Assistant <span class="text-gold text-glow-gold">for course creation</span></h3>
							<p class="mt-4 text-muted-foreground">Create learning content faster with AI-powered assistance. Generate outlines, lesson structures, quizzes, and learning materials from simple prompts.</p>
							<ul class="mt-6 space-y-2 text-sm text-white/80">
								<li>✔ Generate course outlines</li>
								<li>✔ Create lesson summaries</li>
								<li>✔ Build assessment banks</li>
								<li>✔ Develop learning materials faster</li>
								<li>✔ Reduce content creation time</li>
							</ul>
						</div>
						<div class="w-full max-w-md rounded-3xl glass p-6 shadow-2xl">
							<div class="mb-4 flex items-center gap-2">
								<span class="text-gold">✨</span>
								<p class="text-sm font-semibold text-white">AI Content Assistant</p>
							</div>
							<div class="mt-4 flex items-center gap-2 rounded-xl glass border border-gold/30 px-4 py-3">
								<p class="text-xs text-muted-foreground">Generate outline, lesson summary, and quiz from this prompt.</p>
							</div>
						</div>
					</div>

					<!-- 6. AI Learning Intelligence -->
					<div id="ai-learning-intelligence" class="grid lg:grid-cols-2 gap-12 items-center">
						<div>
							<span class="text-xs font-mono text-gold tracking-widest uppercase">AI Learning Intelligence</span>
							<h3 class="mt-2 text-3xl font-bold text-white">AI Learning Intelligence <span class="text-gold text-glow-gold">for actionable insights</span></h3>
							<p class="mt-4 text-muted-foreground">Transform learning data into meaningful decisions. Track engagement, identify skill gaps, and measure program effectiveness across learners and teams.</p>
							<ul class="mt-6 space-y-2 text-sm text-white/80">
								<li>✔ Identify skill gaps</li>
								<li>✔ Detect learning risks early</li>
								<li>✔ Track learner engagement</li>
								<li>✔ Measure training effectiveness</li>
								<li>✔ Support data-driven decisions</li>
							</ul>
						</div>
						<div class="w-full max-w-md rounded-3xl glass p-6 shadow-2xl">
							<p class="mb-5 text-sm font-semibold text-white">AI Learning Intelligence</p>
							<div class="grid grid-cols-3 gap-3">
								<div class="rounded-xl border border-white/10 glass p-3 text-center"><p class="text-lg font-bold text-gold">87%</p><p class="text-[10px] uppercase text-muted-foreground">Engagement</p></div>
								<div class="rounded-xl border border-white/10 glass p-3 text-center"><p class="text-lg font-bold text-gold">12</p><p class="text-[10px] uppercase text-muted-foreground">At Risk</p></div>
								<div class="rounded-xl border border-white/10 glass p-3 text-center"><p class="text-lg font-bold text-gold">94%</p><p class="text-[10px] uppercase text-muted-foreground">Completion</p></div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- IMPACT SECTION -->
		<section id="impact" class="relative py-28">
			<div class="mx-auto max-w-7xl px-4">
				<div class="max-w-3xl">
					<div class="text-xs tracking-[0.25em] text-gold font-mono">THE NUMBERS THAT MATTER</div>
					<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold">
						Measured Outcomes. <br />
						<span class="text-gold text-glow-gold">Not Measured Completions.</span>
					</h2>
					<p class="mt-5 text-muted-foreground">
						Learning initiatives should deliver more than course completions. They should improve capability, readiness, performance, and growth.
					</p>
				</div>
				<div class="mt-16 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">80%</div>
						<div class="mt-2 font-semibold text-white">Grading Time Reduced</div>
						<div class="mt-2 text-xs text-muted-foreground">From 60% of instructor time on grading to under 10%</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">40%</div>
						<div class="mt-2 font-semibold text-white">Faster Onboarding</div>
						<div class="mt-2 text-xs text-muted-foreground">New hires reach productivity faster with AI-guided onboarding paths</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">3×</div>
						<div class="mt-2 font-semibold text-white">Faster Time-to-Skill</div>
						<div class="mt-2 text-xs text-muted-foreground">Hands-on labs drive 3× faster skill acquisition than video-only learning</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">5 min</div>
						<div class="mt-2 font-semibold text-white">Doubt Resolution</div>
						<div class="mt-2 text-xs text-muted-foreground">Down from 8 hours — AI answers learner questions in under 5 minutes</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">10×</div>
						<div class="mt-2 font-semibold text-white">Faster Course Creation</div>
						<div class="mt-2 text-xs text-muted-foreground">AI Content Assistant — what takes weeks now takes a morning</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">97%</div>
						<div class="mt-2 font-semibold text-white">Higher Job Confidence</div>
						<div class="mt-2 text-xs text-muted-foreground">Learners who report stronger job readiness after completing labs</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">12 wks</div>
						<div class="mt-2 font-semibold text-white">Early Dropout Detection</div>
						<div class="mt-2 text-xs text-muted-foreground">AI flags disengagement risk up to 12 weeks before dropout happens</div>
					</div>
					<div class="rounded-2xl glass p-6">
						<div class="font-display text-4xl font-bold text-gold">$43.5B</div>
						<div class="mt-2 font-semibold text-white">LMS Market — 2026</div>
						<div class="mt-2 text-xs text-muted-foreground">Your competitors are investing in better learning infrastructure right now</div>
					</div>
				</div>
			</div>
		</section>

		<!-- SOLUTIONS SECTION -->
		<section class="relative py-28">
			<div class="mx-auto max-w-7xl px-4">
				<div class="max-w-4xl">
					<div class="text-xs tracking-[0.25em] text-gold font-mono">SOLUTIONS</div>
					<h2 class="mt-3 text-4xl sm:text-5xl lg:text-6xl font-bold leading-[1.02]">
						Built for every organization that <span class="text-gold text-glow-gold">can\'t afford to fall behind.</span>
					</h2>
				</div>
				<p class="mt-6 text-xl sm:text-2xl font-semibold text-gold">
					50 learners or 50,000 — Upskilled scales to every organization.
				</p>
				<div class="mt-14 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Employee Onboarding</h3>
						<p class="mt-2 text-sm text-muted-foreground">Accelerate readiness through structured onboarding journeys. 40% faster time-to-productivity — every new hire, every time, at any scale.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Corporate Training</h3>
						<p class="mt-2 text-sm text-muted-foreground">Deliver scalable learning programs that support workforce development and employee growth across any size organization.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Compliance Training</h3>
						<p class="mt-2 text-sm text-muted-foreground">Maintain audit readiness through certifications, assessments, automated reporting, and compliance tracking. One missed gap can cost more than your entire L&D budget.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Workforce Upskilling</h3>
						<p class="mt-2 text-sm text-muted-foreground">Develop future-ready teams through practical learning experiences and skill-based development pathways. The teams that don\'t upskill are the ones that get left behind.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Higher Education</h3>
						<p class="mt-2 text-sm text-muted-foreground">Deliver engaging academic learning experiences that combine theory with hands-on coding lab practice. Graduates who can\'t perform reflect on the institution that trained them.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Technical Training</h3>
						<p class="mt-2 text-sm text-muted-foreground">Enable learners to develop programming, data science, AI, cloud, and tech skills through integrated coding labs. Not video. Not theory. Practice.</p>
					</div>
					<div class="rounded-2xl p-6 glass border-2 border-white/8">
						<h3 class="font-display text-lg font-semibold text-white">Certification Programs</h3>
						<p class="mt-2 text-sm text-muted-foreground">Create structured certification pathways with assessments, competency validation, and credential management that employers actually recognize.</p>
					</div>
				</div>
			</div>
		</section>

		<!-- CAREERS SECTION -->
		<section id="careers" class="relative py-28">
			<div class="mx-auto max-w-7xl px-4">
				<div class="grid lg:grid-cols-[1fr_1.1fr] gap-12 items-center">
					<div>
						<div class="text-xs tracking-[0.25em] text-gold font-mono">INTEGRATED JOBS PORTAL</div>
						<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold leading-[1.05]">
							Universities prove graduate employability. <br />
							<span class="text-gold text-glow-gold">Learners find careers that match what they can actually do.</span>
						</h2>
						<p class="mt-5 text-muted-foreground max-w-xl">
							Most platforms end at certification. Upskilled closes the loop. The integrated Jobs Portal matches learners to real career opportunities based on skills they\'ve actually demonstrated — not just courses they\'ve completed.
						</p>
					</div>
					<div class="rounded-3xl glass p-6">
						<div class="text-sm font-display font-semibold text-white mb-4">Jobs Portal — Skill-Matched Opportunities</div>
						<div class="space-y-3 text-xs">
							<div class="rounded-xl glass p-4">
								<div class="font-semibold text-white">Senior Data Analyst <span class="text-gold float-right">94% match</span></div>
								<div class="text-muted-foreground mt-1">Singapore · Full-Time · Remote-Eligible · Global Tech</div>
								<div class="text-muted-foreground/80 mt-1">Based on completed labs and data science certification</div>
							</div>
							<div class="rounded-xl glass p-4">
								<div class="font-semibold text-white">AI/ML Engineer <span class="text-gold float-right">88% match</span></div>
								<div class="text-muted-foreground mt-1">London · Hybrid · AI-first startup · High growth</div>
								<div class="text-muted-foreground/80 mt-1">Based on Python and ML assessments</div>
							</div>
							<div class="rounded-xl glass p-4">
								<div class="font-semibold text-white">Cloud Infrastructure Specialist <span class="text-gold float-right">91% match</span></div>
								<div class="text-muted-foreground mt-1">Dubai · Contract · Enterprise · Remote-eligible</div>
								<div class="text-muted-foreground/80 mt-1">Based on cloud certification track</div>
							</div>
							<div class="rounded-xl glass p-4">
								<div class="font-semibold text-white">Data Science Lead <span class="text-gold float-right">96% match</span></div>
								<div class="text-muted-foreground mt-1">Toronto · Full-Time · Senior · Relocation supported</div>
								<div class="text-muted-foreground/80 mt-1">Based on capstone project scores</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- SECURITY & COMPLIANCE -->
		<section id="security" class="relative py-28">
			<div class="mx-auto max-w-7xl px-4">
				<div class="max-w-3xl">
					<div class="text-xs tracking-[0.25em] text-gold font-mono">SECURITY & COMPLIANCE</div>
					<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold">
						Built for the institutions <span class="text-gold text-glow-gold">regulators actually audit.</span>
					</h2>
					<p class="mt-5 text-muted-foreground">
						Universities face accreditation inspections. Hospitals face HIPAA audits. Financial institutions face regulatory reviews. In every one of these environments, your training management system is a compliance asset — or a compliance liability. Upskilled is built to be an asset. SOC 2 verified. HIPAA compliant. ISO 27001 certified. Open-source and self-hostable for institutions requiring complete data sovereignty.
					</p>
				</div>
				<div class="mt-14 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
					<div class="rounded-2xl glass p-6">
						<h3 class="font-semibold text-white">Role-Based Access Control</h3>
						<p class="mt-1 text-xs text-muted-foreground">Granular permissions by role, department, program.</p>
					</div>
					<div class="rounded-2xl glass p-6">
						<h3 class="font-semibold text-white">Audit Logging</h3>
						<p class="mt-1 text-xs text-muted-foreground">Tamper-evident records for every regulatory requirement.</p>
					</div>
					<div class="rounded-2xl glass p-6">
						<h3 class="font-semibold text-white">MFA + SSO</h3>
						<p class="mt-1 text-xs text-muted-foreground">SAML 2.0 & OAuth 2.0 at enterprise scale.</p>
					</div>
					<div class="rounded-2xl glass p-6">
						<h3 class="font-semibold text-white">Multi-Tenant Architecture</h3>
						<p class="mt-1 text-xs text-muted-foreground">Full data isolation per organization at row level.</p>
					</div>
					<div class="rounded-2xl glass p-6">
						<h3 class="font-semibold text-white">Private Cloud / On-Premises</h3>
						<p class="mt-1 text-xs text-muted-foreground">For institutions requiring data residency compliance.</p>
					</div>
					<div class="rounded-2xl glass p-6">
						<h3 class="font-semibold text-white">Enterprise Governance</h3>
						<p class="mt-1 text-xs text-muted-foreground">Policy controls, compliance tracking, full reporting.</p>
					</div>
				</div>
			</div>
		</section>

		<!-- FAQ SECTION -->
		<section id="faq" class="relative py-28">
			<div class="mx-auto max-w-5xl px-4">
				<div class="text-center max-w-3xl mx-auto">
					<div class="text-xs tracking-[0.25em] text-gold font-mono">FAQ</div>
					<h2 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold">
						Have questions? <span class="text-gold text-glow-gold">We have answers.</span>
					</h2>
					<p class="mt-5 text-muted-foreground">
						Everything you need to know about Upskilled — platform capabilities, AI features, deployment options, and integrations.
					</p>
				</div>
				<div class="mt-12 space-y-4">
					<details class="rounded-2xl glass p-6 group" open>
						<summary class="font-display font-semibold text-lg cursor-pointer text-white list-none flex justify-between items-center">
							<span>What is Upskilled?</span>
							<span class="text-gold">+</span>
						</summary>
						<p class="mt-4 text-sm text-muted-foreground leading-relaxed">
							Upskilled is an enterprise learning platform that helps teams learn at the speed of AI without sacrificing rigor. It pairs hands-on courses with a live AI tutor, instructor-reviewed discussions, and AI-drafted grading, so learners can get help when they are stuck while instructors stay in control of what reaches the learner. The platform supports courses, live cohorts, certified learning paths, and structured team deployment.
						</p>
					</details>
					<details class="rounded-2xl glass p-6 group">
						<summary class="font-display font-semibold text-lg cursor-pointer text-white list-none flex justify-between items-center">
							<span>How is Upskilled different from traditional LMS platforms?</span>
							<span class="text-gold">+</span>
						</summary>
						<p class="mt-4 text-sm text-muted-foreground leading-relaxed">
							Upskilled goes beyond basic course delivery by adding an instructor-controlled AI layer to the learning experience. Learners can ask questions inside lessons and receive cited answers grounded in course material, while instructors can review AI-supported discussions and grading before outputs reach students. This gives organizations faster learner support, stronger oversight, and a more auditable learning process than a content-only LMS.
						</p>
					</details>
					<details class="rounded-2xl glass p-6 group">
						<summary class="font-display font-semibold text-lg cursor-pointer text-white list-none flex justify-between items-center">
							<span>Does Upskilled support hands-on technical learning?</span>
							<span class="text-gold">+</span>
						</summary>
						<p class="mt-4 text-sm text-muted-foreground leading-relaxed">
							Yes. Upskilled is built around hands-on courses and includes AI, machine learning, data science, probability, statistics, deep learning, and Frappe Learning course examples on the public platform. Learners can study through structured courses, join scheduled live cohorts, and follow certified learning paths that guide them from learning to completion.
						</p>
					</details>
					<details class="rounded-2xl glass p-6 group">
						<summary class="font-display font-semibold text-lg cursor-pointer text-white list-none flex justify-between items-center">
							<span>Can organizations post job opportunities on Upskilled?</span>
							<span class="text-gold">+</span>
						</summary>
						<p class="mt-4 text-sm text-muted-foreground leading-relaxed">
							Yes. The platform includes a Jobs Portal, allowing career opportunities to be surfaced inside the Upskilled ecosystem. This supports the connection between learning, skills development, and employment outcomes — matching learners to roles based on demonstrated competency, not just course completion.
						</p>
					</details>
					<details class="rounded-2xl glass p-6 group">
						<summary class="font-display font-semibold text-lg cursor-pointer text-white list-none flex justify-between items-center">
							<span>Can educational institutions use Upskilled?</span>
							<span class="text-gold">+</span>
						</summary>
						<p class="mt-4 text-sm text-muted-foreground leading-relaxed">
							Yes. Educational institutions can use Upskilled to deliver courses, run live cohorts, organize learning paths, and issue certificates on completion. The platform supports scheduled batches where learners study alongside peers, instructors host live classes, and questions can be answered in-thread. This makes it suitable for colleges, universities, bootcamps, and training providers that need structured, mentor-supported learning.
						</p>
					</details>
				</div>
			</div>
		</section>

		<!-- CALL TO ACTION (CTA) -->
		<section id="cta" class="relative py-28">
			<div class="mx-auto max-w-6xl px-4">
				<div class="relative overflow-hidden rounded-[2rem] glass-gold p-10 sm:p-16 text-center">
					<div class="absolute inset-0 grid-bg opacity-30"></div>
					<div class="absolute -top-20 left-1/2 -translate-x-1/2 size-[28rem] rounded-full bg-gold/20 blur-3xl"></div>
					<div class="relative">
						<div class="text-xs tracking-[0.25em] text-gold font-mono uppercase">THE COST OF WAITING</div>
						<h2 class="mt-4 text-3xl sm:text-4xl lg:text-5xl font-bold leading-[1.05]">
							Build skills. Prove growth. <br />
							<span class="text-gold text-glow-gold">Or watch someone else do it faster.</span>
						</h2>
						<p class="mt-6 max-w-2xl mx-auto text-center text-muted-foreground leading-relaxed" style="text-align: center !important; margin-left: auto !important; margin-right: auto !important; display: block !important; max-width: 42rem !important;">
							Every day your organization runs on a platform that can\'t prove capability is a day the gap between you and the competition quietly grows. Upskilled turns learning into something your organization can measure, defend, and build on.
						</p>
						<div class="mt-8 flex flex-wrap justify-center gap-3">
							<button onclick="openPopup(event)" class="popmake-234602 inline-flex items-center justify-center gap-2 rounded-full glass px-6 py-3 text-sm text-foreground hover:bg-white/5 transition">
								<span class="text-gold">💬</span> Book a Demo
							</button>
						</div>
					</div>
				</div>
			</div>
		</section>
	</main>
</div>';

		$html .= '<script>
(function(){
  function fixAncestors() {
    var el = document.getElementById("root");
    if (!el) return;
    var ancestor = el.parentElement;
    while (ancestor) {
      if (ancestor === document.documentElement || ancestor === document.body) {
        ancestor.style.setProperty("overflow-x","clip","important");
        ancestor.style.setProperty("overflow-y","visible","important");
      } else {
        var cs = window.getComputedStyle(ancestor);
        // Fix overflow for sticky positioning
        if (cs.overflow !== "visible") ancestor.style.setProperty("overflow","visible","important");
        if (cs.overflowX !== "visible" && cs.overflowX !== "clip") ancestor.style.setProperty("overflow-x","visible","important");
        if (cs.overflowY !== "visible") ancestor.style.setProperty("overflow-y","visible","important");
        if (cs.transform !== "none") ancestor.style.setProperty("transform","none","important");
        if (cs.willChange !== "auto") ancestor.style.setProperty("will-change","auto","important");
        if (cs.contain && cs.contain !== "none" && cs.contain !== "style") ancestor.style.setProperty("contain","none","important");
        // Fix full-width: remove theme max-width constraints
        ancestor.style.setProperty("max-width","none","important");
        ancestor.style.setProperty("width","100%","important");
        ancestor.style.setProperty("padding-left","0","important");
        ancestor.style.setProperty("padding-right","0","important");
        ancestor.style.setProperty("margin-left","0","important");
        ancestor.style.setProperty("margin-right","0","important");
        ancestor.style.setProperty("box-sizing","border-box","important");
      }
      ancestor = ancestor.parentElement;
    }
  }
  // Run immediately
  fixAncestors();
  // Also force position:sticky on .sticky elements (WP theme overrides it to relative)
  function fixStickyElements() {
    var els = document.querySelectorAll("#root .sticky");
    for (var i = 0; i < els.length; i++) {
      els[i].style.setProperty("position","sticky","important");
    }
  }
  fixStickyElements();
  // Run again after DOM is fully loaded (Elementor adds styles late)
  document.addEventListener("DOMContentLoaded", function(){ fixAncestors(); fixStickyElements(); });
  // Run once more after a short delay (Elementor JS can apply styles post-load)
  window.addEventListener("load", function(){ setTimeout(function(){ fixAncestors(); fixStickyElements(); }, 500); });
  // MutationObserver to catch any dynamic style changes on ancestors
  var root = document.getElementById("root");
  if (root && window.MutationObserver) {
    var mo = new MutationObserver(function(mutations) {
      mutations.forEach(function(m) {
        if (m.type === "attributes" && m.attributeName === "style") {
          fixAncestors();
        }
      });
    });
    var anc = root.parentElement;
    while (anc) {
      mo.observe(anc, { attributes: true, attributeFilter: ["style","class"] });
      anc = anc.parentElement;
    }
  }
})();
</script>';
		return $html;
	}
}
