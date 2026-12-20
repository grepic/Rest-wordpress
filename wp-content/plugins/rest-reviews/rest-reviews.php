<?php
/**
 * Plugin Name:       Rest Reviews
 * Description:       Reviews: "Review us" links to Google, Yelp, Tripadvisor and OpenTable on each venue, and guest quotes you may publish only with the guest's consent. No star ratings in structured data, because search engines ignore reviews a business shows about itself.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-reviews
 * Rest Group:        Marketing
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Reviews.php';

use Grepic\Rest\Reviews\Reviews;
use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->extend(
			'rest_venue',
			array(
				'review_google'      => array(
					'type'   => 'url',
					'label'  => __( 'Google review link', 'rest-reviews' ),
					'help'   => __( 'From your Google Business Profile: "Ask for reviews".', 'rest-reviews' ),
					'hidden' => true,
				),
				'review_yelp'        => array(
					'type'   => 'url',
					'label'  => __( 'Yelp page', 'rest-reviews' ),
					'hidden' => true,
				),
				'review_tripadvisor' => array(
					'type'   => 'url',
					'label'  => __( 'Tripadvisor page', 'rest-reviews' ),
					'hidden' => true,
				),
				'review_opentable'   => array(
					'type'   => 'url',
					'label'  => __( 'OpenTable page', 'rest-reviews' ),
					'hidden' => true,
				),
			)
		);
		$r->content_type(
			'rest_review',
			array(
				'label'          => __( 'Guest quotes', 'rest-reviews' ),
				'singular'       => __( 'Guest quote', 'rest-reviews' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-format-quote',
				'display_fields' => false,
				'supports'       => array( 'title', 'excerpt', 'page-attributes' ),
				'fields'         => array(
					'venue'   => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-reviews' ),
					),
					'guest'   => array(
						'label'    => __( 'Guest name as published', 'rest-reviews' ),
						'required' => true,
					),
					'source'  => array(
						'label' => __( 'Where it was written', 'rest-reviews' ),
						'help'  => __( 'E.g. Google, Yelp, a letter.', 'rest-reviews' ),
					),
					'consent' => array(
						'type'  => 'checkbox',
						'label' => __( 'The guest agreed to have this published with their name', 'rest-reviews' ),
					),
				),
			)
		);
	}
);

/** A quote without consent never goes live: after the fields are saved, it goes back to draft. */
function rest_reviews_enforce_consent( int $post_id ): void {
	if ( 'publish' !== get_post_status( $post_id ) || Registry::get( $post_id, 'consent' ) ) {
		return;
	}
	remove_action( 'save_post_rest_review', 'rest_reviews_enforce_consent', 99 );
	wp_update_post(
		array(
			'ID'          => $post_id,
			'post_status' => 'draft',
		)
	);
	add_action( 'save_post_rest_review', 'rest_reviews_enforce_consent', 99 );
}
add_action( 'save_post_rest_review', 'rest_reviews_enforce_consent', 99 );

function rest_reviews_links( int $venue ): array {
	$values = array();
	foreach ( array_keys( Reviews::PLATFORMS ) as $key ) {
		$values[ $key ] = Registry::get( $venue, $key );
	}
	return Reviews::links( $values );
}

/** [rest_reviews venue="current"]: guest quotes and "Review us on …" links. */
add_shortcode(
	'rest_reviews',
	static function ( $atts ) {
		$atts   = shortcode_atts(
			array(
				'venue' => 'current',
				'title' => __( 'What guests say', 'rest-reviews' ),
			),
			$atts
		);
		$venue  = function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$quotes = array_filter(
			get_posts(
				array(
					'post_type'      => 'rest_review',
					'post_status'    => 'publish',
					'posts_per_page' => 6,
					'orderby'        => 'menu_order date',
				)
			),
			static fn( $q ) => Registry::get( $q->ID, 'consent' ) && ( ! $venue || ! (int) Registry::get( $q->ID, 'venue' ) || (int) Registry::get( $q->ID, 'venue' ) === $venue )
		);
		$links  = $venue ? rest_reviews_links( $venue ) : array();
		if ( ! $quotes && ! $links ) {
			return '';
		}
		$out = '<section class="rest-reviews" id="reviews"><h2>' . esc_html( $atts['title'] ) . '</h2>';
		if ( $quotes ) {
			$out .= '<ul class="rest-cards">';
			foreach ( $quotes as $q ) {
				$src  = Registry::get( $q->ID, 'source' );
				$out .= '<li class="rest-card"><blockquote><p>' . esc_html( $q->post_excerpt ?: get_the_title( $q ) ) . '</p><footer>' . esc_html( Registry::get( $q->ID, 'guest' ) ) . ( $src ? ', ' . esc_html( $src ) : '' ) . '</footer></blockquote></li>';
			}
			$out .= '</ul>';
		}
		if ( $links ) {
			$out .= '<p class="rest-actions">';
			foreach ( $links as $l ) {
				/* translators: %s: review site. */
				$out .= '<a class="rest-button rest-button-secondary" href="' . esc_url( $l['url'] ) . '" rel="noopener">' . esc_html( sprintf( __( 'Review us on %s', 'rest-reviews' ), $l['name'] ) ) . '</a> ';
			}
			$out .= '</p>';
		}
		return $out . '</section>';
	}
);

/** Review pages in the venue's sameAs, so search engines connect the profiles. */
add_filter(
	'rest_venue_schema',
	static function ( array $node, WP_Post $p ): array {
		$urls = array_map( static fn( $l ) => $l['url'], rest_reviews_links( $p->ID ) );
		if ( $urls ) {
			$node['sameAs'] = array_values( array_unique( array_merge( (array) ( $node['sameAs'] ?? array() ), $urls ) ) );
		}
		return $node;
	},
	10,
	2
);
