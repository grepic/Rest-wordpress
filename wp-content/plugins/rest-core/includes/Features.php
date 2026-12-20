<?php
/**
 * Feature switchboard. A feature is a plugin whose folder starts with
 * "rest-" (except rest-core). Features declare extra headers:
 *
 *   Rest Group:    Content | Engagement | Platform | Sector
 *   Rest Required: yes   (cannot be switched off from the switchboard)
 *
 * @package Grepic\RestCore
 */

namespace Grepic\RestCore;

final class Features {

	public const HEADERS = array(
		'RestGroup'    => 'Rest Group',
		'RestRequired' => 'Rest Required',
	);

	/**
	 * All installed rest-* feature plugins, keyed by slug.
	 *
	 * @return array<string,array{slug:string,file:string,name:string,description:string,group:string,required:bool,active:bool}>
	 */
	public static function all(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		add_filter( 'extra_plugin_headers', array( self::class, 'headers' ) );
		wp_cache_delete( 'plugins', 'plugins' );
		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$slug = dirname( $file );
			if ( 0 !== strpos( $slug, 'rest-' ) || 'rest-core' === $slug ) {
				continue;
			}
			$out[ $slug ] = array(
				'slug'        => $slug,
				'file'        => $file,
				'name'        => $data['Name'],
				'description' => $data['Description'],
				'group'       => self::header( $data, 'RestGroup' ) ?: 'Content',
				'required'    => 'yes' === strtolower( self::header( $data, 'RestRequired' ) ),
				'active'      => is_plugin_active( $file ),
			);
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Reads a custom header. get_file_data() keys extra headers by their
	 * header name ("Rest Required"), so accept that and the short key.
	 *
	 * @param array<string,mixed> $data Plugin data.
	 * @param string              $key  Key of self::HEADERS.
	 */
	private static function header( array $data, string $key ): string {
		return trim( (string) ( $data[ self::HEADERS[ $key ] ] ?? $data[ $key ] ?? '' ) );
	}

	public static function headers( array $headers ): array {
		return array_merge( $headers, array_values( self::HEADERS ) );
	}

	/**
	 * Switch features on. Returns list of errors keyed by slug.
	 *
	 * @param string[] $slugs Feature slugs.
	 */
	public static function enable( array $slugs ): array {
		$all    = self::all();
		$errors = array();
		foreach ( $slugs as $slug ) {
			if ( ! isset( $all[ $slug ] ) ) {
				$errors[ $slug ] = 'unknown feature';
				continue;
			}
			if ( $all[ $slug ]['active'] ) {
				continue;
			}
			$result = activate_plugin( $all[ $slug ]['file'] );
			if ( is_wp_error( $result ) ) {
				$errors[ $slug ] = $result->get_error_message();
			}
		}
		do_action( 'rest_core_features_changed' );
		return $errors;
	}

	/**
	 * Switch features off. Required features are skipped unless $force.
	 *
	 * @param string[] $slugs Feature slugs.
	 */
	public static function disable( array $slugs, bool $force = false ): array {
		$all    = self::all();
		$errors = array();
		$files  = array();
		foreach ( $slugs as $slug ) {
			if ( ! isset( $all[ $slug ] ) ) {
				$errors[ $slug ] = 'unknown feature';
				continue;
			}
			if ( $all[ $slug ]['required'] && ! $force ) {
				$errors[ $slug ] = 'required feature';
				continue;
			}
			$files[] = $all[ $slug ]['file'];
		}
		if ( $files ) {
			deactivate_plugins( $files );
		}
		do_action( 'rest_core_features_changed' );
		return $errors;
	}
}
