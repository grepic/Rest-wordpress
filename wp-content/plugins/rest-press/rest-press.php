<?php
/**
 * Plugin Name:       Rest Press & Awards
 * Description:       Press mentions and awards (Michelin, James Beard, Wine Spectator, local "best of" lists): outlet, date, quote and link; [rest_press] shows awards first, then press, newest first.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-press
 * Rest Group:        Content
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_press',
			array(
				'label'          => __( 'Press & awards', 'rest-press' ),
				'singular'       => __( 'Press mention or award', 'rest-press' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-awards',
				'supports'       => array( 'title', 'excerpt', 'thumbnail' ),
				'display_fields' => false,
				'fields'         => array(
					'kind'   => array(
						'type'    => 'select',
						'label'   => __( 'Kind', 'rest-press' ),
						'options' => array(
							'press' => __( 'Press mention', 'rest-press' ),
							'award' => __( 'Award', 'rest-press' ),
						),
					),
					'outlet' => array(
						'label'    => __( 'Publication or awarding body', 'rest-press' ),
						'required' => true,
					),
					'date'   => array(
						'type'  => 'date',
						'label' => __( 'Date', 'rest-press' ),
					),
					'url'    => array(
						'type'  => 'url',
						'label' => __( 'Link to the article or award', 'rest-press' ),
					),
					'venue'  => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-press' ),
					),
				),
			)
		);
	}
);

/** Awards first, then press, each newest first. */
function rest_press_items( int $limit = 20 ): array {
	$all = get_posts(
		array(
			'post_type'      => 'rest_press',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
		)
	);
	usort(
		$all,
		static function ( $a, $b ) {
			$ka = 'award' === Registry::get( $a->ID, 'kind' ) ? 0 : 1;
			$kb = 'award' === Registry::get( $b->ID, 'kind' ) ? 0 : 1;
			return $ka <=> $kb ?: strcmp( (string) Registry::get( $b->ID, 'date' ), (string) Registry::get( $a->ID, 'date' ) );
		}
	);
	return array_slice( $all, 0, $limit );
}

/** [rest_press limit="12"]. */
add_shortcode(
	'rest_press',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'limit' => 12,
				'title' => '',
			),
			$atts
		);
		$items = rest_press_items( min( 50, absint( $atts['limit'] ) ) );
		if ( ! $items ) {
			return '';
		}
		$out = ( '' !== $atts['title'] ? '<h2>' . esc_html( $atts['title'] ) . '</h2>' : '' ) . '<ul class="rest-press">';
		foreach ( $items as $p ) {
			$url   = (string) Registry::get( $p->ID, 'url' );
			$date  = (string) Registry::get( $p->ID, 'date' );
			$title = esc_html( get_the_title( $p ) );
			$out  .= '<li class="rest-press-' . esc_attr( Registry::get( $p->ID, 'kind' ) ?: 'press' ) . '"><strong>' . ( $url ? '<a href="' . esc_url( $url ) . '" rel="noopener">' . $title . '</a>' : $title ) . '</strong> <span class="rest-meta">' . esc_html( Registry::get( $p->ID, 'outlet' ) ) . ( $date ? ', ' . esc_html( wp_date( 'F Y', strtotime( $date . ' 12:00' ) ) ) : '' ) . '</span>' . ( $p->post_excerpt ? '<blockquote>' . esc_html( $p->post_excerpt ) . '</blockquote>' : '' ) . '</li>';
		}
		return $out . '</ul>';
	}
);

/** Awards in the venues' Restaurant structured data. */
add_filter(
	'rest_venue_schema',
	static function ( array $node, WP_Post $venue ): array {
		$awards = array();
		foreach ( rest_press_items( 50 ) as $p ) {
			$for = (int) Registry::get( $p->ID, 'venue' );
			if ( 'award' === Registry::get( $p->ID, 'kind' ) && ( ! $for || $for === $venue->ID ) ) {
				$awards[] = get_the_title( $p ) . ' (' . Registry::get( $p->ID, 'outlet' ) . ')';
			}
		}
		if ( $awards ) {
			$node['award'] = $awards;
		}
		return $node;
	},
	10,
	2
);
