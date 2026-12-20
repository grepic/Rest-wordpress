<?php
/**
 * Rest Base theme.
 *
 * @package Grepic\RestBase
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'rest-base', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'rest-base', get_template_directory() . '/languages' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'style.css' );
		register_nav_menus( array( 'primary' => __( 'Primary', 'rest-base' ) ) );
	}
);

/** Czech translations for the restaurant plugins ship with the theme. */
add_action(
	'init',
	static function () {
		foreach ( glob( get_template_directory() . '/languages/rest-*-' . determine_locale() . '.mo' ) ?: array() as $file ) {
			$domain = substr( basename( $file ), 0, - strlen( '-' . determine_locale() . '.mo' ) );
			if ( 'rest-base' !== $domain ) {
				load_textdomain( $domain, $file );
			}
		}
	},
	1
);

/**
 * Feature plugins can be switched off. Their shortcodes in the theme's
 * templates then print nothing instead of showing as raw text.
 */
add_action(
	'init',
	static function () {
		$tags = array( 'rest_venue_info', 'rest_other_venues', 'rest_menus', 'rest_dishes', 'rest_reservation', 'rest_vouchers', 'rest_spaces', 'rest_apartments', 'rest_events', 'rest_today', 'rest_order', 'rest_newsletter', 'rest_languages', 'rest_catering', 'rest_reviews', 'rest_loyalty' );
		foreach ( $tags as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, '__return_empty_string' );
			}
		}
	},
	99
);
