<?php
/**
 * Plugin Name:       Rest Core
 * Plugin URI:        https://github.com/grepic/rest-wordpress
 * Description:       Shared framework for the restaurant feature plugins: declarative content model, feature switchboard and site profiles.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-core
 *
 * @package Grepic\RestCore
 */

namespace Grepic\RestCore;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const DIR     = __DIR__;

require_once __DIR__ . '/includes/Market.php';
require_once __DIR__ . '/includes/Sanitizer.php';
require_once __DIR__ . '/includes/Registry.php';
require_once __DIR__ . '/includes/MetaBox.php';
require_once __DIR__ . '/includes/FieldDisplay.php';
require_once __DIR__ . '/includes/JsonLd.php';
require_once __DIR__ . '/includes/Features.php';
require_once __DIR__ . '/includes/Profiles.php';
require_once __DIR__ . '/includes/Admin.php';

/**
 * Feature plugins hook into `rest_core_init` to declare their content types,
 * taxonomies and fields. Everything is registered on `init`.
 */
add_action(
	// Late enough for translated labels (WordPress 6.7+), early enough for Polylang and WPML,
	// which read the list of translatable types before `init`.
	'after_setup_theme',
	static function () {
		do_action( 'rest_core_init', Registry::instance() );
	},
	1
);

add_action( 'init', array( Registry::instance(), 'register' ), 5 );
add_action( 'init', array( Registry::instance(), 'seed_default_terms' ), 20 );
add_action( 'admin_init', array( Registry::instance(), 'maybe_flush_rewrites' ) );

/*
 * Every restaurant content type keeps a manual order ("Order" in the editor),
 * so staff can sort the menu, notices and events, and the REST API accepts
 * orderby=menu_order, which the Next.js front end asks for.
 */
add_action(
	'init',
	static function () {
		foreach ( get_post_types( array( 'show_in_rest' => true ) ) as $type ) {
			if ( str_starts_with( $type, 'rest_' ) && ! post_type_supports( $type, 'page-attributes' ) ) {
				add_post_type_support( $type, 'page-attributes' );
			}
		}
	},
	99
);

MetaBox::boot();
FieldDisplay::boot();
JsonLd::boot();
Admin::boot();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/includes/Cli.php';
	\WP_CLI::add_command( 'restaurant', Cli::class );
}

/**
 * Convenience accessor for templates and other plugins.
 */
function registry(): Registry {
	return Registry::instance();
}

/**
 * The market the site serves: "us" (default), "eu" or "cz". Settings → General.
 *
 * @return array{code:string,currency:string,allergens:string,clock:int,locale:string}
 */
function market(): array {
	$code = (string) apply_filters( 'rest_market', get_option( 'rest_market', 'us' ) );
	return array( 'code' => isset( Market::MARKETS[ $code ] ) ? $code : 'us' ) + Market::get( $code );
}

add_filter( 'rest_currency', static fn() => market()['currency'], 5 );

add_action(
	'admin_init',
	static function () {
		register_setting(
			'general',
			'rest_market',
			array(
				'type'              => 'string',
				'default'           => 'us',
				'sanitize_callback' => static fn( $v ) => isset( Market::MARKETS[ $v ] ) ? $v : 'us',
			)
		);
		add_settings_field(
			'rest_market',
			__( 'Restaurant market', 'rest-core' ),
			static function () {
				$v = get_option( 'rest_market', 'us' );
				echo '<select name="rest_market">';
				foreach ( array(
					'us' => __( 'United States: USD, the 9 major allergens, 12-hour clock', 'rest-core' ),
					'eu' => __( 'Europe: EUR, the 14 EU allergens, 24-hour clock', 'rest-core' ),
					'cz' => __( 'Czech Republic: CZK, the 14 EU allergens, 24-hour clock', 'rest-core' ),
				) as $k => $label ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( $v, $k, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
			},
			'general'
		);
	}
);
