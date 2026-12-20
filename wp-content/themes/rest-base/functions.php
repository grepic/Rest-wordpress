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
		foreach ( array( 'rest-venues', 'rest-menus', 'rest-vouchers', 'rest-spaces', 'rest-apartments', 'rest-reservations' ) as $domain ) {
			$file = get_template_directory() . '/languages/' . $domain . '-' . determine_locale() . '.mo';
			if ( is_readable( $file ) ) {
				load_textdomain( $domain, $file );
			}
		}
	},
	1
);
