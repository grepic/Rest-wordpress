<?php
/**
 * Plugin Name:       Rest Events
 * Description:       Events at the venues: tastings, live music, special dinners. Date, price, venue and a booking link, upcoming first, with Event structured data.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-events
 * Rest Group:        Content
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\JsonLd;
use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_event',
			array(
				'label'    => __( 'Events', 'rest-events' ),
				'singular' => __( 'Event', 'rest-events' ),
				'slug'     => 'events',
				'icon'     => 'dashicons-calendar-alt',
				'fields'   => array(
					'venue'       => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-events' ),
					),
					'start'       => array(
						'type'     => 'datetime',
						'label'    => __( 'Starts', 'rest-events' ),
						'required' => true,
					),
					'end'         => array(
						'type'  => 'datetime',
						'label' => __( 'Ends', 'rest-events' ),
					),
					'price'       => array( 'label' => __( 'Price', 'rest-events' ) ),
					'booking_url' => array(
						'type'      => 'url',
						'label'     => __( 'Tickets or booking', 'rest-events' ),
						'link_text' => __( 'Book', 'rest-events' ),
					),
				),
				'schema'   => static function ( WP_Post $p ) {
					$venue = (int) Registry::get( $p->ID, 'venue' );
					return array_filter(
						array(
							'@type'       => 'Event',
							'name'        => get_the_title( $p ),
							'url'         => get_permalink( $p ),
							'startDate'   => JsonLd::iso( Registry::get( $p->ID, 'start' ) ),
							'endDate'     => JsonLd::iso( Registry::get( $p->ID, 'end' ) ),
							'description' => wp_strip_all_tags( get_the_excerpt( $p ) ),
							'location'    => $venue ? array(
								'@type'   => 'Place',
								'name'    => get_the_title( $venue ),
								'address' => Registry::get( $venue, 'address' ),
							) : null,
							'offers'      => Registry::get( $p->ID, 'booking_url' ) ? array(
								'@type' => 'Offer',
								'url'   => Registry::get( $p->ID, 'booking_url' ),
							) : null,
						)
					);
				},
			)
		);
	}
);

/** Upcoming events, soonest first. */
function rest_events_upcoming( int $venue = 0, int $count = 6 ): array {
	$now    = wp_date( 'Y-m-d\TH:i' );
	$events = get_posts(
		array(
			'post_type'      => 'rest_event',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
		)
	);
	$events = array_filter(
		$events,
		static function ( $e ) use ( $now, $venue ) {
			$end = Registry::get( $e->ID, 'end' ) ?: Registry::get( $e->ID, 'start' );
			$for = (int) Registry::get( $e->ID, 'venue' );
			return $end >= $now && ( ! $venue || ! $for || $for === $venue );
		}
	);
	usort( $events, static fn( $a, $b ) => strcmp( Registry::get( $a->ID, 'start' ), Registry::get( $b->ID, 'start' ) ) );
	return array_slice( $events, 0, $count );
}

add_shortcode(
	'rest_events',
	static function ( $atts ) {
		$atts   = shortcode_atts(
			array(
				'venue' => '',
				'title' => __( 'Coming up', 'rest-events' ),
				'count' => 6,
			),
			$atts
		);
		$venue  = $atts['venue'] && function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$events = rest_events_upcoming( $venue, (int) $atts['count'] );
		if ( ! $events ) {
			return '';
		}
		$out = '<section class="rest-events" id="events"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="rest-cards">';
		foreach ( $events as $e ) {
			$ts   = strtotime( Registry::get( $e->ID, 'start' ) );
			$out .= '<li class="rest-card"><p class="rest-meta"><time datetime="' . esc_attr( Registry::get( $e->ID, 'start' ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts, wp_timezone() ) ) . '</time></p>'
				. '<h3><a href="' . esc_url( get_permalink( $e ) ) . '">' . esc_html( get_the_title( $e ) ) . '</a></h3>'
				. ( Registry::get( $e->ID, 'price' ) ? '<p>' . esc_html( Registry::get( $e->ID, 'price' ) ) . '</p>' : '' ) . '</li>';
		}
		return $out . '</ul></section>';
	}
);
