<?php
/**
 * Test bootstrap. The unit suite runs without WordPress; the integration
 * suite boots the WordPress test library (needs a MySQL/MariaDB database,
 * see tests/wp-tests-config.php).
 */

$root = dirname( __DIR__ );
require_once $root . '/vendor/autoload.php';

$argv_str    = implode( ' ', $_SERVER['argv'] ?? array() );
$integration = false !== strpos( $argv_str, 'integration' ) || getenv( 'REST_INTEGRATION' );

if ( ! $integration ) {
	define( 'ABSPATH', $root . '/vendor/wordpress/wordpress/' );
	$p = $root . '/wp-content/plugins';
	require_once $p . '/rest-core/includes/Market.php';
	require_once $p . '/rest-core/includes/Sanitizer.php';
	require_once $p . '/rest-reviews/includes/Reviews.php';
	require_once $p . '/rest-core/includes/Profiles.php';
	require_once $p . '/rest-reservations/includes/Request.php';
	require_once $p . '/rest-dishes/includes/Allergens.php';
	require_once $p . '/rest-seo/includes/OpeningHours.php';
	require_once $p . '/rest-newsletter/includes/Newsletter.php';
	require_once $p . '/rest-ordering/includes/Embed.php';
	return;
}

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
$tests_dir = getenv( 'WP_PHPUNIT__DIR' ) ?: $root . '/vendor/wp-phpunit/wp-phpunit';
require_once $tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $root ) {
		$plugins = $root . '/wp-content/plugins';
		require_once $plugins . '/rest-core/rest-core.php';
		foreach ( glob( $plugins . '/rest-*/rest-*.php' ) as $file ) {
			if ( false === strpos( $file, '/rest-core/' ) ) {
				require_once $file;
			}
		}
		// Pretend every feature is active so Features::all() reports them as on.
		$active = array();
		foreach ( glob( $plugins . '/rest-*/rest-*.php' ) as $file ) {
			$active[] = basename( dirname( $file ) ) . '/' . basename( $file );
		}
		update_option( 'active_plugins', $active );
	}
);

require_once $tests_dir . '/includes/bootstrap.php';
