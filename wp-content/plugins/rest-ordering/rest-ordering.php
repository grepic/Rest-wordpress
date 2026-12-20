<?php
/**
 * Plugin Name:       Rest Ordering
 * Description:       Pickup and delivery: your own online ordering (Toast, Square, ChowNow, Olo) first, then DoorDash, Uber Eats, Grubhub and ezCater for catering; an outside table booking or waitlist (OpenTable, Resy, Tock, SevenRooms, Yelp); pickup hours and curbside on each venue.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-ordering
 * Rest Group:        Sales
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Embed.php';

use Grepic\Rest\Ordering\Embed;
use Grepic\RestCore\Registry;

/** Own ordering first: no commission, and guests see it as the main button. */
const REST_ORDERING_SERVICES = array(
	'online'   => '',
	'doordash' => 'DoorDash',
	'ubereats' => 'Uber Eats',
	'grubhub'  => 'Grubhub',
	'catering' => 'ezCater',
);

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->extend(
			'rest_venue',
			array(
				'order_online'   => array(
					'type'   => 'url',
					'label'  => __( 'Own online ordering (Toast, Square, ChowNow, Olo…)', 'rest-ordering' ),
					'help'   => __( 'Shown first: orders here pay no marketplace commission.', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_doordash' => array(
					'type'   => 'url',
					'label'  => __( 'DoorDash link', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_ubereats' => array(
					'type'   => 'url',
					'label'  => __( 'Uber Eats link', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_grubhub'  => array(
					'type'   => 'url',
					'label'  => __( 'Grubhub link', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_catering' => array(
					'type'   => 'url',
					'label'  => __( 'Catering orders (ezCater or your own page)', 'rest-ordering' ),
					'hidden' => true,
				),
				'pickup_hours'   => array(
					'type'   => 'textarea',
					'label'  => __( 'Pickup hours', 'rest-ordering' ),
					'hidden' => true,
				),
				'curbside'       => array(
					'type'   => 'checkbox',
					'label'  => __( 'Curbside pickup', 'rest-ordering' ),
					'hidden' => true,
				),
				'delivery_note'  => array(
					'label'  => __( 'Delivery note', 'rest-ordering' ),
					'help'   => __( 'E.g. "We deliver within 3 miles, $25 minimum."', 'rest-ordering' ),
					'hidden' => true,
				),
				'booking_url'    => array(
					'type'   => 'url',
					'label'  => __( 'Outside table booking (OpenTable, Resy, Tock, SevenRooms, Yelp)', 'rest-ordering' ),
					'help'   => __( 'When set, the booking section links here instead of showing the form.', 'rest-ordering' ),
					'hidden' => true,
				),
				'waitlist_url'   => array(
					'type'   => 'url',
					'label'  => __( 'Join the waitlist (Yelp, Toast, Waitwhile)', 'rest-ordering' ),
					'hidden' => true,
				),
				'booking_embed'  => array(
					'type'   => 'url',
					'label'  => __( 'Booking widget on the page (OpenTable, Resy, Tock, SevenRooms)', 'rest-ordering' ),
					'help'   => __( 'The widget address the service gives you. Shown in the page instead of a button; only these services are allowed.', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_embed'    => array(
					'type'   => 'url',
					'label'  => __( 'Ordering widget on the page (Toast, Square, ChowNow, Olo)', 'rest-ordering' ),
					'help'   => __( 'Shown above the ordering buttons; only these services are allowed.', 'rest-ordering' ),
					'hidden' => true,
				),
			)
		);
	}
);

/** Ordering links of a venue: [ [service key, label, url], … ]. */
function rest_ordering_links( int $venue ): array {
	$links = array();
	foreach ( REST_ORDERING_SERVICES as $key => $name ) {
		$url = Registry::get( $venue, 'order_' . $key );
		if ( $url ) {
			if ( 'online' === $key ) {
				$label = __( 'Order online for pickup', 'rest-ordering' );
			} elseif ( 'catering' === $key ) {
				$label = __( 'Order catering', 'rest-ordering' );
			} else {
				/* translators: %s: delivery service name. */
				$label = sprintf( __( 'Delivery with %s', 'rest-ordering' ), $name );
			}
			$links[] = array( $key, $label, $url );
		}
	}
	return $links;
}

/** A booking or ordering widget in a frame, or '' when the address is not one of the allowed services. */
function rest_ordering_embed( string $url, string $title ): string {
	$service = Embed::service( $url );
	if ( '' === $service ) {
		return '';
	}
	return '<div class="rest-embed"><iframe src="' . esc_url( $url ) . '" title="' . esc_attr( $title . ' (' . $service . ')' ) . '" loading="lazy" width="100%" height="640" style="border:0" sandbox="allow-scripts allow-forms allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>'
		. '<p class="rest-meta"><a href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( sprintf( /* translators: %s: service name. */ __( 'Open in %s', 'rest-ordering' ), $service ) ) . '</a></p>';
}

/** [rest_order venue="current"]: delivery and takeaway buttons. */
function rest_ordering_buttons( int $venue ): string {
	$embed   = rest_ordering_embed( (string) Registry::get( $venue, 'order_embed' ), __( 'Order online', 'rest-ordering' ) );
	$buttons = array();
	foreach ( rest_ordering_links( $venue ) as $i => list( $key, $label, $url ) ) {
		$buttons[] = '<a class="rest-button' . ( $i ? ' rest-button-secondary' : '' ) . '" href="' . esc_url( $url ) . '" rel="noopener" data-service="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
	}
	$wait = Registry::get( $venue, 'waitlist_url' );
	if ( $wait ) {
		$buttons[] = '<a class="rest-button rest-button-secondary" href="' . esc_url( $wait ) . '" rel="noopener">' . esc_html__( 'Join the waitlist', 'rest-ordering' ) . '</a>';
	}
	$pickup = Registry::get( $venue, 'pickup_hours' );
	$notes  = array_filter(
		array(
			$pickup ? esc_html__( 'Pickup:', 'rest-ordering' ) . ' ' . nl2br( esc_html( $pickup ) ) : '',
			Registry::get( $venue, 'curbside' ) ? esc_html__( 'Curbside pickup available.', 'rest-ordering' ) : '',
			esc_html( Registry::get( $venue, 'delivery_note' ) ),
		)
	);
	if ( ! $buttons && ! $notes && ! $embed ) {
		return '';
	}
	return '<div class="rest-order">' . $embed . '<p class="rest-actions">' . implode( ' ', $buttons ) . '</p>' . ( $notes ? '<p class="rest-meta">' . implode( ' ', $notes ) . '</p>' : '' ) . '</div>';
}

add_shortcode(
	'rest_order',
	static function ( $atts ) {
		$atts  = shortcode_atts( array( 'venue' => 'current' ), $atts );
		$venue = function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		return $venue ? rest_ordering_buttons( $venue ) : '';
	}
);

/** Use an outside booking system instead of the form when the venue has one. */
add_filter(
	'pre_do_shortcode_tag',
	static function ( $out, $tag, $attr ) {
		if ( 'rest_reservation' !== $tag || ! function_exists( 'rest_venues_resolve' ) ) {
			return $out;
		}
		$venue = rest_venues_resolve( $attr['venue'] ?? 'current' );
		$title = $attr['title'] ?? __( 'Book a table', 'rest-ordering' );
		$embed = $venue ? rest_ordering_embed( (string) Registry::get( $venue, 'booking_embed' ), $title ) : '';
		if ( $embed ) {
			return '<section class="rest-request" id="rest-request"><h2>' . esc_html( $title ) . '</h2>' . $embed . '</section>';
		}
		$url = $venue ? Registry::get( $venue, 'booking_url' ) : '';
		if ( ! $url ) {
			return $out;
		}
		return '<section class="rest-request" id="rest-request"><h2>' . esc_html( $attr['title'] ?? __( 'Book a table', 'rest-ordering' ) ) . '</h2><p><a class="rest-button" href="' . esc_url( $url ) . '" rel="noopener">' . esc_html__( 'Book online', 'rest-ordering' ) . '</a></p></section>';
	},
	10,
	3
);

/** OrderAction and reservation link in the venue's structured data. */
add_filter(
	'rest_venue_schema',
	static function ( array $node, WP_Post $p ): array {
		$links = rest_ordering_links( $p->ID );
		if ( $links ) {
			$node['potentialAction'] = array(
				'@type'  => 'OrderAction',
				'target' => array_map( static fn( $l ) => $l[2], $links ),
			);
		}
		$book = Registry::get( $p->ID, 'booking_url' );
		if ( $book ) {
			$node['acceptsReservations'] = $book;
		}
		return $node;
	},
	10,
	2
);
