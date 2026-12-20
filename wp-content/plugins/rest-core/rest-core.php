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
	'plugins_loaded',
	static function () {
		do_action( 'rest_core_init', Registry::instance() );
	},
	20
);

add_action( 'init', array( Registry::instance(), 'register' ), 5 );
add_action( 'init', array( Registry::instance(), 'seed_default_terms' ), 20 );
add_action( 'admin_init', array( Registry::instance(), 'maybe_flush_rewrites' ) );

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
