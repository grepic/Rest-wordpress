<?php
/**
 * Plugin Name:       Rest Spaces
 * Description:       Private dining and events: rooms and buyouts with seated and standing capacity, size, amenities, minimum spend or price, with event inquiries through the inquiry form.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-spaces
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
			'rest_space',
			array(
				'label'    => __( 'Private dining & events', 'rest-spaces' ),
				'singular' => __( 'Space', 'rest-spaces' ),
				'slug'     => 'private-events',
				'icon'     => 'dashicons-groups',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'fields'   => array(
					'venue'             => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-spaces' ),
						'help'      => __( 'Leave empty if it applies to all venues.', 'rest-spaces' ),
					),
					'capacity_seated'   => array(
						'type'  => 'number',
						'label' => __( 'Seated guests', 'rest-spaces' ),
					),
					'capacity_standing' => array(
						'type'  => 'number',
						'label' => __( 'Standing guests', 'rest-spaces' ),
					),
					'area'              => array(
						'type'  => 'number',
						'label' => __( 'Size (sq ft)', 'rest-spaces' ),
					),
					'amenities'         => array(
						'type'  => 'textarea',
						'label' => __( 'Amenities', 'rest-spaces' ),
						'help'  => __( 'One per line, e.g. projector, sound system, private bar, terrace.', 'rest-spaces' ),
					),
					'price'             => array(
						'label' => __( 'Price or food and beverage minimum', 'rest-spaces' ),
						'help'  => __( 'E.g. "$2,500 minimum on Friday and Saturday".', 'rest-spaces' ),
					),
					'floorplan'         => array(
						'type'  => 'attachment',
						'label' => __( 'Floor plan', 'rest-spaces' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'                   => 'EventVenue',
						'name'                    => get_the_title( $p ),
						'url'                     => get_permalink( $p ),
						'maximumAttendeeCapacity' => (int) max( (int) Registry::get( $p->ID, 'capacity_seated' ), (int) Registry::get( $p->ID, 'capacity_standing' ) ) ?: null,
						'amenityFeature'          => array_map(
							static fn( $a ) => array(
								'@type' => 'LocationFeatureSpecification',
								'name'  => $a,
								'value' => true,
							),
							rest_spaces_lines( Registry::get( $p->ID, 'amenities' ) )
						) ?: null,
					)
				),
			)
		);
	}
);

/** Non-empty trimmed lines. */
function rest_spaces_lines( string $text ): array {
	return array_values( array_filter( array_map( 'trim', explode( "\n", $text ) ) ) );
}

/** [rest_spaces venue="" title="…"]: cards with capacity and an inquiry button. */
add_shortcode(
	'rest_spaces',
	static function ( $atts ) {
		$atts   = shortcode_atts(
			array(
				'venue' => '',
				'title' => __( 'Private events and venue hire', 'rest-spaces' ),
				'form'  => '#rest-request',
			),
			$atts
		);
		$venue  = $atts['venue'] && function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$spaces = array_filter(
			get_posts(
				array(
					'post_type'      => 'rest_space',
					'post_status'    => 'publish',
					'posts_per_page' => 20,
					'orderby'        => 'menu_order title',
					'order'          => 'ASC',
				)
			),
			static fn( $s ) => ! $venue || ! (int) Registry::get( $s->ID, 'venue' ) || (int) Registry::get( $s->ID, 'venue' ) === $venue
		);
		if ( ! $spaces ) {
			return '';
		}
		$out = '<section class="rest-spaces" id="spaces"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="rest-cards">';
		foreach ( $spaces as $s ) {
			$seated   = (int) Registry::get( $s->ID, 'capacity_seated' );
			$standing = (int) Registry::get( $s->ID, 'capacity_standing' );
			$cap      = array_filter(
				array(
					/* translators: %d: number of guests. */
					$seated ? sprintf( _n( '%d seated', '%d seated', $seated, 'rest-spaces' ), $seated ) : '',
					/* translators: %d: number of guests. */
					$standing ? sprintf( _n( '%d standing', '%d standing', $standing, 'rest-spaces' ), $standing ) : '',
				)
			);
			$amen     = rest_spaces_lines( Registry::get( $s->ID, 'amenities' ) );
			$out     .= '<li class="rest-card"><h3><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( get_the_title( $s ) ) . '</a></h3>'
				. ( $cap ? '<p class="rest-meta">' . esc_html( implode( ' · ', $cap ) ) . '</p>' : '' )
				. ( $amen ? '<ul class="rest-amenities"><li>' . implode( '</li><li>', array_map( 'esc_html', $amen ) ) . '</li></ul>' : '' )
				. '<p><a class="rest-button" href="' . esc_url(
					add_query_arg(
						array(
							'type'  => 'rental',
							'space' => $s->ID,
						),
						''
					) . $atts['form']
				) . '">' . esc_html__( 'Ask about a date', 'rest-spaces' ) . '</a></p></li>';
		}
		return $out . '</ul></section>';
	}
);
