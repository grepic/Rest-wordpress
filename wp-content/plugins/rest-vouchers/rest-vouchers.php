<?php
/**
 * Plugin Name:       Rest Vouchers
 * Description:       Gift cards (and gift vouchers): eGift and physical cards, set amounts or any amount, sold through your POS gift card page (Toast, Square, Clover) or the inquiry form, plus a balance check link.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-vouchers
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
			'rest_voucher',
			array(
				'label'          => __( 'Gift cards', 'rest-vouchers' ),
				'singular'       => __( 'Gift card', 'rest-vouchers' ),
				'slug'           => 'gift-cards',
				'icon'           => 'dashicons-tickets-alt',
				'display_fields' => false,
				'supports'       => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'fields'         => array(
					'venue'       => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-vouchers' ),
						'help'      => __( 'Leave empty if it applies to all venues.', 'rest-vouchers' ),
					),
					'price'       => array(
						'label'    => __( 'Price', 'rest-vouchers' ),
						'required' => true,
						'help'     => __( 'As guests should see it, e.g. "$50" or "Any amount from $25".', 'rest-vouchers' ),
					),
					'validity'    => array(
						'label' => __( 'Validity', 'rest-vouchers' ),
						'help'  => __( 'E.g. "Never expires". Under federal law gift cards are valid at least 5 years; many states allow no expiry at all.', 'rest-vouchers' ),
					),
					'buy_url'     => array(
						'type'  => 'url',
						'label' => __( 'Buy online (your Toast, Square or Clover gift card page)', 'rest-vouchers' ),
						'help'  => __( 'Leave empty to take orders through the inquiry form.', 'rest-vouchers' ),
					),
					'kind'        => array(
						'type'    => 'select',
						'label'   => __( 'Kind', 'rest-vouchers' ),
						'options' => array(
							'egift'    => __( 'eGift card (by email)', 'rest-vouchers' ),
							'physical' => __( 'Physical card', 'rest-vouchers' ),
							'both'     => __( 'eGift or physical', 'rest-vouchers' ),
							'voucher'  => __( 'Experience voucher', 'rest-vouchers' ),
						),
					),
					'balance_url' => array(
						'type'  => 'url',
						'label' => __( 'Check balance link', 'rest-vouchers' ),
					),
				),
				'schema'         => static fn( WP_Post $p ) => array(
					'@type'         => 'Offer',
					'name'          => get_the_title( $p ),
					'url'           => get_permalink( $p ),
					'price'         => \Grepic\RestCore\Market::price_number( Registry::get( $p->ID, 'price' ) ) ?: null,
					'priceCurrency' => apply_filters( 'rest_currency', 'USD' ),
				),
			)
		);
	}
);

/**
 * [rest_vouchers venue="" title="…"]: voucher cards. Each links to an outside
 * shop, or to the inquiry form with the voucher preselected.
 */
add_shortcode(
	'rest_vouchers',
	static function ( $atts ) {
		$atts     = shortcode_atts(
			array(
				'venue' => '',
				'title' => __( 'Gift cards', 'rest-vouchers' ),
				'form'  => '#rest-request',
			),
			$atts
		);
		$venue    = $atts['venue'] && function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$vouchers = get_posts(
			array(
				'post_type'      => 'rest_voucher',
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		$vouchers = array_filter(
			$vouchers,
			static function ( $v ) use ( $venue ) {
				$for = (int) Registry::get( $v->ID, 'venue' );
				return ! $venue || ! $for || $for === $venue;
			}
		);
		if ( ! $vouchers ) {
			return '';
		}
		$out = '<section class="rest-vouchers" id="vouchers"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="rest-cards">';
		foreach ( $vouchers as $v ) {
			$buy   = Registry::get( $v->ID, 'buy_url' );
			$href  = $buy ?: add_query_arg(
				array(
					'type'    => 'voucher',
					'voucher' => $v->ID,
				),
				''
			) . $atts['form'];
			$valid = Registry::get( $v->ID, 'validity' );
			$out  .= '<li class="rest-card"><h3>' . esc_html( get_the_title( $v ) ) . '</h3>'
				. '<p class="rest-price">' . esc_html( Registry::get( $v->ID, 'price' ) ) . '</p>'
				. ( $v->post_excerpt ? '<p>' . esc_html( $v->post_excerpt ) . '</p>' : '' )
				. ( $valid ? '<p class="rest-meta">' . esc_html( $valid ) . '</p>' : '' )
				. '<p><a class="rest-button" href="' . esc_url( $href ) . '">' . esc_html__( 'Order voucher', 'rest-vouchers' ) . '</a></p></li>';
		}
		return $out . '</ul></section>';
	}
);
