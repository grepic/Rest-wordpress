<?php
/**
 * Plugin Name:       Rest Catering
 * Description:       Catering: packages and trays with how many they serve, price per person or per tray, lead time and an order link (ezCater, Toast, your own) or a catering inquiry.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-catering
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
			'rest_catering',
			array(
				'label'          => __( 'Catering', 'rest-catering' ),
				'singular'       => __( 'Catering package', 'rest-catering' ),
				'slug'           => 'catering',
				'icon'           => 'dashicons-food',
				'display_fields' => false,
				'supports'       => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'fields'         => array(
					'venue'     => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-catering' ),
						'help'      => __( 'Leave empty if every venue caters it.', 'rest-catering' ),
					),
					'serves'    => array(
						'label' => __( 'Serves', 'rest-catering' ),
						'help'  => __( 'E.g. "10–12 people".', 'rest-catering' ),
					),
					'price'     => array(
						'label' => __( 'Price', 'rest-catering' ),
						'help'  => __( 'E.g. "$18 per person" or "$120 per tray".', 'rest-catering' ),
					),
					'minimum'   => array(
						'label' => __( 'Minimum order', 'rest-catering' ),
						'help'  => __( 'E.g. "10 guests" or "$200".', 'rest-catering' ),
					),
					'lead_time' => array(
						'label' => __( 'Order ahead', 'rest-catering' ),
						'help'  => __( 'E.g. "48 hours".', 'rest-catering' ),
					),
					'includes'  => array(
						'type'  => 'textarea',
						'label' => __( 'Includes', 'rest-catering' ),
						'help'  => __( 'One per line, e.g. plates and utensils, delivery and setup.', 'rest-catering' ),
					),
					'allergens' => array(
						'label' => __( 'Allergens', 'rest-catering' ),
						'help'  => __( 'Same as dishes, e.g. "milk, wheat".', 'rest-catering' ),
					),
					'order_url' => array(
						'type'  => 'url',
						'label' => __( 'Order online (ezCater, Toast, your own)', 'rest-catering' ),
						'help'  => __( 'Leave empty to take orders through the catering inquiry.', 'rest-catering' ),
					),
				),
				'schema'         => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'         => 'Offer',
						'name'          => get_the_title( $p ),
						'url'           => get_permalink( $p ),
						'description'   => wp_strip_all_tags( get_the_excerpt( $p ) ),
						'price'         => \Grepic\RestCore\Market::price_number( Registry::get( $p->ID, 'price' ) ) ?: null,
						'priceCurrency' => apply_filters( 'rest_currency', 'USD' ),
						'category'      => 'Catering',
					)
				),
			)
		);
	}
);

/** [rest_catering venue="" title="…"]: package cards with an order or inquiry button. */
add_shortcode(
	'rest_catering',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'venue' => '',
				'title' => __( 'Catering', 'rest-catering' ),
				'form'  => '#rest-request',
			),
			$atts
		);
		$venue = $atts['venue'] && function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$items = array_filter(
			get_posts(
				array(
					'post_type'      => 'rest_catering',
					'post_status'    => 'publish',
					'posts_per_page' => 40,
					'orderby'        => 'menu_order title',
					'order'          => 'ASC',
				)
			),
			static fn( $c ) => ! $venue || ! (int) Registry::get( $c->ID, 'venue' ) || (int) Registry::get( $c->ID, 'venue' ) === $venue
		);
		if ( ! $items ) {
			return '';
		}
		$out = '<section class="rest-catering" id="catering"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="rest-cards">';
		foreach ( $items as $c ) {
			$facts = array_filter(
				array(
					Registry::get( $c->ID, 'serves' ) ? __( 'Serves', 'rest-catering' ) . ' ' . Registry::get( $c->ID, 'serves' ) : '',
					Registry::get( $c->ID, 'price' ),
					Registry::get( $c->ID, 'minimum' ) ? __( 'Minimum', 'rest-catering' ) . ' ' . Registry::get( $c->ID, 'minimum' ) : '',
					Registry::get( $c->ID, 'lead_time' ) ? __( 'Order', 'rest-catering' ) . ' ' . Registry::get( $c->ID, 'lead_time' ) . ' ' . __( 'ahead', 'rest-catering' ) : '',
				)
			);
			$url   = Registry::get( $c->ID, 'order_url' );
			$link  = $url ?: add_query_arg(
				array(
					'type'     => 'catering',
					'catering' => $c->ID,
				),
				''
			) . $atts['form'];
			$out  .= '<li class="rest-card"><h3><a href="' . esc_url( get_permalink( $c ) ) . '">' . esc_html( get_the_title( $c ) ) . '</a></h3>'
				. ( $c->post_excerpt ? '<p>' . esc_html( $c->post_excerpt ) . '</p>' : '' )
				. ( $facts ? '<p class="rest-meta">' . esc_html( implode( ' · ', $facts ) ) . '</p>' : '' )
				. '<p><a class="rest-button" href="' . esc_url( $link ) . '"' . ( $url ? ' rel="noopener"' : '' ) . '>' . esc_html( $url ? __( 'Order catering', 'rest-catering' ) : __( 'Ask about catering', 'rest-catering' ) ) . '</a></p></li>';
		}
		return $out . '</ul></section>';
	}
);
