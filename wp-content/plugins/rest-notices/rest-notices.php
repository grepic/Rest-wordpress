<?php
/**
 * Plugin Name:       Rest Notices
 * Description:       Holiday hours, closures and short announcements: a banner on every page while a notice runs, today's special hours on the venue page, and special opening hours in structured data so search results show them.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-notices
 * Rest Group:        Core
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_notice',
			array(
				'label'          => __( 'Notices and holiday hours', 'rest-notices' ),
				'singular'       => __( 'Notice', 'rest-notices' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-megaphone',
				'supports'       => array( 'title' ),
				'display_fields' => false,
				'fields'         => array(
					'venue'  => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-notices' ),
						'help'      => __( 'Leave empty if it applies to all venues.', 'rest-notices' ),
					),
					'from'   => array(
						'type'     => 'date',
						'label'    => __( 'From', 'rest-notices' ),
						'required' => true,
					),
					'to'     => array(
						'type'  => 'date',
						'label' => __( 'To', 'rest-notices' ),
						'help'  => __( 'Leave empty for one day.', 'rest-notices' ),
					),
					'closed' => array(
						'type'  => 'checkbox',
						'label' => __( 'Closed on these days', 'rest-notices' ),
					),
					'opens'  => array(
						'type'  => 'time',
						'label' => __( 'Opens', 'rest-notices' ),
					),
					'closes' => array(
						'type'  => 'time',
						'label' => __( 'Closes', 'rest-notices' ),
					),
					'banner' => array(
						'type'  => 'checkbox',
						'label' => __( 'Show the title as a banner on every page while it runs', 'rest-notices' ),
					),
				),
			)
		);
	}
);

/**
 * Notices running on a day (or later, with $upcoming).
 *
 * @return WP_Post[]
 */
function rest_notices_active( int $venue = 0, ?string $day = null, bool $upcoming = false ): array {
	$day = $day ?? wp_date( 'Y-m-d' );
	return array_values(
		array_filter(
			get_posts(
				array(
					'post_type'      => 'rest_notice',
					'post_status'    => 'publish',
					'posts_per_page' => 100,
				)
			),
			static function ( $n ) use ( $venue, $day, $upcoming ) {
				$from = Registry::get( $n->ID, 'from' );
				$to   = Registry::get( $n->ID, 'to' ) ?: $from;
				$for  = (int) Registry::get( $n->ID, 'venue' );
				$when = $upcoming ? $to >= $day : ( $from <= $day && $to >= $day );
				return $when && ( ! $venue || ! $for || $for === $venue );
			}
		)
	);
}

/** Banner on every page. */
add_action(
	'wp_body_open',
	static function () {
		$banners = array_filter( rest_notices_active(), static fn( $n ) => '1' === Registry::get( $n->ID, 'banner' ) );
		if ( ! $banners ) {
			return;
		}
		echo '<div class="rest-banner" role="status"><ul>';
		foreach ( $banners as $n ) {
			echo '<li>' . esc_html( get_the_title( $n ) ) . '</li>';
		}
		echo '</ul></div>';
	}
);

/** [rest_today venue="current"]: today's special hours or closure. */
add_shortcode(
	'rest_today',
	static function ( $atts ) {
		$atts  = shortcode_atts( array( 'venue' => 'current' ), $atts );
		$venue = function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$out   = '';
		foreach ( rest_notices_active( $venue, null, true ) as $n ) {
			$from  = Registry::get( $n->ID, 'from' );
			$to    = Registry::get( $n->ID, 'to' );
			$dates = wp_date( 'j. n.', strtotime( $from ) ) . ( $to && $to !== $from ? ' – ' . wp_date( 'j. n.', strtotime( $to ) ) : '' );
			$hours = '1' === Registry::get( $n->ID, 'closed' ) ? __( 'closed', 'rest-notices' ) : trim( Registry::get( $n->ID, 'opens' ) . '–' . Registry::get( $n->ID, 'closes' ), '–' );
			$out  .= '<li><strong>' . esc_html( $dates ) . '</strong>' . ( $hours ? ' ' . esc_html( $hours ) : '' ) . ': ' . esc_html( get_the_title( $n ) ) . '</li>';
		}
		return $out ? '<ul class="rest-special-hours">' . $out . '</ul>' : '';
	}
);

/** Special opening hours in the venue's structured data. */
add_filter(
	'rest_jsonld',
	static function ( array $graph ): array {
		if ( ! is_singular( 'rest_venue' ) ) {
			return $graph;
		}
		$special = array();
		foreach ( rest_notices_active( (int) get_the_ID(), null, true ) as $n ) {
			$closed    = '1' === Registry::get( $n->ID, 'closed' );
			$special[] = array(
				'@type'        => 'OpeningHoursSpecification',
				'validFrom'    => Registry::get( $n->ID, 'from' ),
				'validThrough' => Registry::get( $n->ID, 'to' ) ?: Registry::get( $n->ID, 'from' ),
				'opens'        => $closed ? '00:00' : ( Registry::get( $n->ID, 'opens' ) ?: '00:00' ),
				'closes'       => $closed ? '00:00' : ( Registry::get( $n->ID, 'closes' ) ?: '00:00' ),
			);
		}
		if ( $special ) {
			foreach ( $graph as &$node ) {
				if ( isset( $node['acceptsReservations'] ) || in_array( $node['@type'] ?? '', array( 'Restaurant', 'BarOrPub', 'CafeOrCoffeeShop', 'Winery' ), true ) ) {
					$node['specialOpeningHoursSpecification'] = $special;
				}
			}
		}
		return $graph;
	}
);
