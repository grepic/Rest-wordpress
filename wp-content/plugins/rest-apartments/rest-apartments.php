<?php
/**
 * Plugin Name:       Rest Apartments
 * Description:       Apartments and rooms to stay: guests, beds, size, amenities, price and a booking link or inquiry.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-apartments
 * Rest Group:        Sales
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_apartment',
			array(
				'label'    => __( 'Apartments', 'rest-apartments' ),
				'singular' => __( 'Apartment', 'rest-apartments' ),
				'slug'     => 'apartments',
				'icon'     => 'dashicons-admin-home',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'fields'   => array(
					'venue'       => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-apartments' ),
						'help'      => __( 'Leave empty if it applies to all venues.', 'rest-apartments' ),
					),
					'guests'      => array(
						'type'  => 'number',
						'label' => __( 'Guests', 'rest-apartments' ),
					),
					'beds'        => array( 'label' => __( 'Beds', 'rest-apartments' ) ),
					'area'        => array(
						'type'  => 'number',
						'label' => __( 'Size (m²)', 'rest-apartments' ),
					),
					'amenities'   => array(
						'type'  => 'textarea',
						'label' => __( 'Amenities', 'rest-apartments' ),
						'help'  => __( 'One per line.', 'rest-apartments' ),
					),
					'price'       => array( 'label' => __( 'Price per night', 'rest-apartments' ) ),
					'booking_url' => array(
						'type'      => 'url',
						'label'     => __( 'Booking link', 'rest-apartments' ),
						'link_text' => __( 'Book', 'rest-apartments' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'     => 'Apartment',
						'name'      => get_the_title( $p ),
						'url'       => get_permalink( $p ),
						'occupancy' => (int) Registry::get( $p->ID, 'guests' ) ? array(
							'@type'    => 'QuantitativeValue',
							'maxValue' => (int) Registry::get( $p->ID, 'guests' ),
						) : null,
						'floorSize' => (int) Registry::get( $p->ID, 'area' ) ? array(
							'@type'    => 'QuantitativeValue',
							'value'    => (int) Registry::get( $p->ID, 'area' ),
							'unitCode' => 'MTK',
						) : null,
					)
				),
			)
		);
	}
);

/** [rest_apartments title="…"]: apartment cards. */
add_shortcode(
	'rest_apartments',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'title' => __( 'Stay with us', 'rest-apartments' ),
				'form'  => '#rest-request',
			),
			$atts
		);
		$items = get_posts(
			array(
				'post_type'      => 'rest_apartment',
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		if ( ! $items ) {
			return '';
		}
		$out = '<section class="rest-apartments" id="apartments"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="rest-cards">';
		foreach ( $items as $a ) {
			$book   = Registry::get( $a->ID, 'booking_url' );
			$guests = (int) Registry::get( $a->ID, 'guests' );
			$price  = Registry::get( $a->ID, 'price' );
			$img    = get_the_post_thumbnail( $a, 'medium_large', array( 'loading' => 'lazy' ) );
			$out   .= '<li class="rest-card">' . $img . '<h3><a href="' . esc_url( get_permalink( $a ) ) . '">' . esc_html( get_the_title( $a ) ) . '</a></h3>'
				/* translators: %d: number of guests. */
				. ( $guests ? '<p class="rest-meta">' . esc_html( sprintf( _n( 'Up to %d guest', 'Up to %d guests', $guests, 'rest-apartments' ), $guests ) ) . ( $price ? ' · ' . esc_html( $price ) : '' ) . '</p>' : '' )
				. '<p><a class="rest-button" href="' . esc_url(
					$book ?: add_query_arg(
						array(
							'type'      => 'apartment',
							'apartment' => $a->ID,
						),
						''
					) . $atts['form']
				) . '">' . esc_html__( 'Check availability', 'rest-apartments' ) . '</a></p></li>';
		}
		return $out . '</ul></section>';
	}
);
