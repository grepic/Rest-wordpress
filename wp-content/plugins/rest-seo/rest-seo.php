<?php
/**
 * Plugin Name:       Rest SEO
 * Description:       Search set-up done right: meta descriptions, Open Graph for sharing, canonical links, opening hours and contact details as structured data, a site-wide Organization, sitemap entries for every venue and menu, and a check list of what each venue is missing.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-seo
 * Rest Group:        Core
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/OpeningHours.php';

use Grepic\Rest\Seo\OpeningHours;
use Grepic\RestCore\Registry;

/** Description for a page: excerpt, venue tagline or site tagline. */
function rest_seo_description(): string {
	if ( is_singular() ) {
		$post = get_post();
		$text = $post->post_excerpt ?: ( 'rest_venue' === $post->post_type ? Registry::get( $post->ID, 'tagline' ) : '' );
		$text = $text ?: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '…' );
		if ( $text ) {
			return $text;
		}
	}
	return (string) get_bloginfo( 'description' );
}

add_action(
	'wp_head',
	static function () {
		$desc  = mb_substr( rest_seo_description(), 0, 160 );
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$img   = is_singular() ? get_the_post_thumbnail_url( null, 'large' ) : '';
		if ( ! $img && has_custom_logo() ) {
			$img = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		}
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<meta property="og:type" content="' . ( is_singular( 'rest_venue' ) ? 'restaurant.restaurant' : 'website' ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n" . '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	},
	5
);

/** Opening hours and the group as structured data. */
add_filter(
	'rest_jsonld',
	static function ( array $graph ): array {
		foreach ( $graph as &$node ) {
			if ( is_singular( 'rest_venue' ) && in_array( $node['@type'] ?? '', array( 'Restaurant', 'BarOrPub', 'CafeOrCoffeeShop', 'Winery' ), true ) ) {
				$spec = OpeningHours::schema( Registry::get( get_the_ID(), 'hours' ) );
				if ( $spec ) {
					$node['openingHoursSpecification'] = $spec;
					unset( $node['openingHours'] );
				}
				$node['servesCuisine']      = $node['servesCuisine'] ?? apply_filters( 'rest_cuisine', null, get_the_ID() );
				$node['parentOrganization'] = array(
					'@type' => 'Organization',
					'name'  => get_bloginfo( 'name' ),
					'url'   => home_url( '/' ),
				);
				$node                       = array_filter( $node );
			}
		}
		if ( is_front_page() ) {
			$venues  = function_exists( 'rest_venues_all' ) ? rest_venues_all() : array();
			$graph[] = array_filter(
				array(
					'@type'           => 'Organization',
					'name'            => get_bloginfo( 'name' ),
					'url'             => home_url( '/' ),
					'logo'            => has_custom_logo() ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' ) : null,
					'subOrganization' => array_map(
						static fn( $v ) => array(
							'@type' => Registry::get( $v->ID, 'kind' ) ?: 'Restaurant',
							'name'  => get_the_title( $v ),
							'url'   => get_permalink( $v ),
						),
						$venues
					) ?: null,
				)
			);
		}
		return $graph;
	}
);

/** Private types stay out of the core sitemap. */
add_filter(
	'wp_sitemaps_post_types',
	static function ( $types ) {
		unset( $types['rest_request'], $types['rest_dish'], $types['rest_notice'] );
		return $types;
	}
);

/**
 * What a venue is missing for good search results.
 *
 * @return string[] Problems, in plain words.
 */
function rest_seo_check( int $venue ): array {
	$p      = get_post( $venue );
	$issues = array();
	if ( ! $p ) {
		return $issues;
	}
	if ( ! has_post_thumbnail( $p ) ) {
		$issues[] = __( 'Add a featured photo (used in search results and when the page is shared).', 'rest-seo' );
	}
	if ( mb_strlen( $p->post_excerpt ?: Registry::get( $venue, 'tagline' ) ) < 50 ) {
		$issues[] = __( 'Write a description of at least 50 characters in the excerpt or one-line description.', 'rest-seo' );
	}
	if ( ! OpeningHours::parse( Registry::get( $venue, 'hours' ) ) ) {
		$issues[] = __( 'Write opening hours like "Mon–Fri 11:00–23:00" so search engines can read them.', 'rest-seo' );
	}
	foreach ( array( 'address', 'phone' ) as $f ) {
		if ( '' === Registry::get( $venue, $f ) ) {
			/* translators: %s: field name. */
			$issues[] = sprintf( __( 'Fill in the %s.', 'rest-seo' ), 'address' === $f ? __( 'address', 'rest-seo' ) : __( 'phone number', 'rest-seo' ) );
		}
	}
	if ( '' === Registry::get( $venue, 'map_url' ) ) {
		$issues[] = __( 'Add the map link (Google Maps or Mapy.cz).', 'rest-seo' );
	}
	return $issues;
}

add_action(
	'add_meta_boxes_rest_venue',
	static function () {
		add_meta_box(
			'rest-seo-check',
			__( 'Search check', 'rest-seo' ),
			static function ( WP_Post $p ) {
				$issues = rest_seo_check( $p->ID );
				echo $issues ? '<ul style="list-style:disc;padding-left:1.2em"><li>' . implode( '</li><li>', array_map( 'esc_html', $issues ) ) . '</li></ul>' : '<p>' . esc_html__( 'Everything search engines need is filled in.', 'rest-seo' ) . '</p>';
			},
			'rest_venue',
			'side'
		);
	}
);
