<?php
/**
 * Plugin Name:       Rest Multilingual
 * Description:       Czech, English, German and more for menus, venues and pages: translated content for every restaurant content type and taxonomy through Polylang (free) or WPML, a language switcher shortcode and block-theme part, and the right lang attribute. Without a translation plugin it explains what to install.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-multilingual
 * Rest Group:         Platform
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

/** rest_* content types and taxonomies registered by the active features. */
function rest_multilingual_objects(): array {
	// Read from the model, not from WordPress: Polylang asks before `init` registers the types and keeps its first answer.
	$registry = \Grepic\RestCore\Registry::instance();
	$types    = array();
	foreach ( $registry->types() as $name => $t ) {
		if ( false !== ( $t['public'] ?? true ) ) {
			$types[] = $name;
		}
	}
	return array( $types, array_keys( $registry->taxonomies() ) );
}

// Polylang: make every restaurant type and taxonomy translatable.
add_filter(
	'pll_get_post_types',
	static function ( $types ) {
		foreach ( rest_multilingual_objects()[0] as $t ) {
			$types[ $t ] = $t;
		}
		return $types;
	}
);
add_filter(
	'pll_get_taxonomies',
	static function ( $taxes ) {
		foreach ( rest_multilingual_objects()[1] as $t ) {
			$taxes[ $t ] = $t;
		}
		return $taxes;
	}
);

// WPML: declare the same types as translatable.
add_filter(
	'wpml_custom_post_type_translation_settings',
	static function ( $settings ) {
		foreach ( rest_multilingual_objects()[0] as $t ) {
			$settings[ $t ] = 1;
		}
		return $settings;
	}
);

/**
 * REST API with Polylang: ?lang=xx lists only that language, and a listing
 * without it shows the default language, so a headless front end (the Next.js
 * template) never mixes translations. WPML filters the REST API by itself.
 */
add_action(
	'rest_api_init',
	static function () {
		if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_default_language' ) ) {
			return;
		}
		foreach ( array_merge( array( 'page' ), rest_multilingual_objects()[0] ) as $type ) {
			add_filter(
				"rest_{$type}_query",
				static function ( $args, $request ) {
					$lang  = sanitize_key( (string) $request->get_param( 'lang' ) );
					$known = (array) pll_languages_list();
					// The block editor (context=edit) and ?lang=all keep every language.
					if ( 'all' === $lang || ( '' === $lang && 'edit' === $request->get_param( 'context' ) ) ) {
						return $args;
					}
					$args['lang'] = in_array( $lang, $known, true ) ? $lang : (string) pll_default_language();
					return $args;
				},
				10,
				2
			);
		}
	}
);

/** Field values that should be copied, not translated, when a translation is created. */
add_filter(
	'pll_copy_post_metas',
	static function ( $keys ) {
		foreach ( array( 'venue', 'menu', 'kind', 'price', 'portion', 'allergens', 'diet', 'start', 'end', 'from', 'to', 'opens', 'closes', 'closed', 'phone', 'email', 'file', 'map_url', 'video_url', 'capacity_seated', 'capacity_standing', 'area', 'guests', 'booking_url', 'buy_url', 'valid_from', 'valid_to' ) as $k ) {
			$keys[] = 'rest_' . $k;
		}
		return array_values( array_unique( $keys ) );
	}
);

/**
 * [rest_languages]: language switcher. Uses Polylang or WPML when present,
 * and prints nothing when the site has one language.
 */
function rest_multilingual_switcher(): string {
	$items = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		foreach ( (array) pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		) as $l ) {
			$items[] = array(
				'url'     => $l['url'],
				'name'    => $l['name'],
				'code'    => $l['slug'],
				'current' => ! empty( $l['current_lang'] ),
			);
		}
	} elseif ( has_filter( 'wpml_active_languages' ) ) {
		foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $l ) {
			$items[] = array(
				'url'     => $l['url'],
				'name'    => $l['native_name'],
				'code'    => $l['language_code'],
				'current' => ! empty( $l['active'] ),
			);
		}
	}
	if ( count( $items ) < 2 ) {
		return '';
	}
	$out = '<nav class="rest-languages" aria-label="' . esc_attr__( 'Language', 'rest-multilingual' ) . '"><ul>';
	foreach ( $items as $i ) {
		$out .= '<li><a href="' . esc_url( $i['url'] ) . '" hreflang="' . esc_attr( $i['code'] ) . '" lang="' . esc_attr( $i['code'] ) . '"' . ( $i['current'] ? ' aria-current="true"' : '' ) . '>' . esc_html( $i['name'] ) . '</a></li>';
	}
	return $out . '</ul></nav>';
}
add_shortcode( 'rest_languages', 'rest_multilingual_switcher' );

add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'activate_plugins' ) || function_exists( 'pll_the_languages' ) || defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Rest Multilingual is ready. Install Polylang (free) or WPML to add languages; every restaurant content type will then be translatable.', 'rest-multilingual' ) . '</p></div>';
	}
);
