<?php
/**
 * Plugin Name:       Rest Ordering
 * Description:       Delivery and takeaway: links to Wolt, Foodora, Bolt Food or your own e-shop, an outside table booking system (Restu, Reservio, TheFork, OpenTable) and pickup hours on each venue.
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

use Grepic\RestCore\Registry;

const REST_ORDERING_SERVICES = array(
	'wolt'      => 'Wolt',
	'foodora'   => 'Foodora',
	'bolt_food' => 'Bolt Food',
	'eshop'     => '',
);

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->extend(
			'rest_venue',
			array(
				'order_wolt'      => array(
					'type'   => 'url',
					'label'  => __( 'Wolt link', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_foodora'   => array(
					'type'   => 'url',
					'label'  => __( 'Foodora link', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_bolt_food' => array(
					'type'   => 'url',
					'label'  => __( 'Bolt Food link', 'rest-ordering' ),
					'hidden' => true,
				),
				'order_eshop'     => array(
					'type'   => 'url',
					'label'  => __( 'Own online ordering', 'rest-ordering' ),
					'hidden' => true,
				),
				'pickup_hours'    => array(
					'type'   => 'textarea',
					'label'  => __( 'Takeaway pickup hours', 'rest-ordering' ),
					'hidden' => true,
				),
				'booking_url'     => array(
					'type'   => 'url',
					'label'  => __( 'Outside table booking (Restu, Reservio, TheFork, OpenTable)', 'rest-ordering' ),
					'help'   => __( 'When set, the booking section links here instead of showing the form.', 'rest-ordering' ),
					'hidden' => true,
				),
			)
		);
	}
);

/** [rest_order venue="current"]: delivery and takeaway buttons. */
function rest_ordering_buttons( int $venue ): string {
	$links = array();
	foreach ( REST_ORDERING_SERVICES as $key => $name ) {
		$url = Registry::get( $venue, 'order_' . $key );
		if ( $url ) {
			/* translators: %s: delivery service name. */
			$links[] = '<a class="rest-button" href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( $name ? sprintf( __( 'Order on %s', 'rest-ordering' ), $name ) : __( 'Order online', 'rest-ordering' ) ) . '</a>';
		}
	}
	$pickup = Registry::get( $venue, 'pickup_hours' );
	if ( ! $links && ! $pickup ) {
		return '';
	}
	return '<div class="rest-order"><p class="rest-actions">' . implode( ' ', $links ) . '</p>' . ( $pickup ? '<p class="rest-meta">' . esc_html__( 'Takeaway pickup:', 'rest-ordering' ) . ' ' . nl2br( esc_html( $pickup ) ) . '</p>' : '' ) . '</div>';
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
		$url   = $venue ? Registry::get( $venue, 'booking_url' ) : '';
		if ( ! $url ) {
			return $out;
		}
		return '<section class="rest-request" id="rest-request"><h2>' . esc_html( $attr['title'] ?? __( 'Book a table', 'rest-ordering' ) ) . '</h2><p><a class="rest-button" href="' . esc_url( $url ) . '" rel="noopener">' . esc_html__( 'Book online', 'rest-ordering' ) . '</a></p></section>';
	},
	10,
	3
);
