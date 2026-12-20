<?php
/**
 * Plugin Name:       Rest Menus
 * Description:       Current menus per venue: à la carte, daily menu, drinks and seasonal menus as a page and/or PDF, with dates from and to, so only the current menu shows.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-menus
 * Rest Group:        Content
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\Registry;

const REST_MENU_KINDS = array( 'a_la_carte', 'daily', 'drinks', 'seasonal', 'group' );

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_menu',
			array(
				'label'          => __( 'Menus', 'rest-menus' ),
				'singular'       => __( 'Menu', 'rest-menus' ),
				'slug'           => 'menu',
				'icon'           => 'dashicons-food',
				'display_fields' => false,
				'fields'         => array(
					'venue'      => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-menus' ),
						'help'      => __( 'Leave empty if it applies to all venues.', 'rest-menus' ),
					),
					'kind'       => array(
						'type'     => 'select',
						'label'    => __( 'Kind', 'rest-menus' ),
						'required' => true,
						'options'  => array(
							'a_la_carte' => __( 'À la carte', 'rest-menus' ),
							'daily'      => __( 'Daily menu', 'rest-menus' ),
							'drinks'     => __( 'Drinks', 'rest-menus' ),
							'seasonal'   => __( 'Seasonal', 'rest-menus' ),
							'group'      => __( 'Group and event menu', 'rest-menus' ),
							'brunch'     => __( 'Brunch', 'rest-menus' ),
							'lunch'      => __( 'Lunch', 'rest-menus' ),
							'dinner'     => __( 'Dinner', 'rest-menus' ),
							'happy_hour' => __( 'Happy hour', 'rest-menus' ),
							'kids'       => __( 'Kids', 'rest-menus' ),
							'dessert'    => __( 'Dessert', 'rest-menus' ),
							'catering'   => __( 'Catering', 'rest-menus' ),
						),
					),
					'served'     => array(
						'label' => __( 'Served', 'rest-menus' ),
						'help'  => __( 'E.g. "Mon–Fri 3–6pm" for happy hour or "Sat & Sun 10am–2pm" for brunch.', 'rest-menus' ),
					),
					'file'       => array(
						'type'  => 'attachment',
						'label' => __( 'PDF', 'rest-menus' ),
						'help'  => __( 'Optional. Also type the dishes in the text so guests on phones and search engines can read them.', 'rest-menus' ),
					),
					'valid_from' => array(
						'type'  => 'date',
						'label' => __( 'Valid from', 'rest-menus' ),
					),
					'valid_to'   => array(
						'type'  => 'date',
						'label' => __( 'Valid to', 'rest-menus' ),
						'help'  => __( 'For a daily menu use the same day in both fields.', 'rest-menus' ),
					),
				),
				'schema'         => static fn( WP_Post $p ) => array(
					'@type' => 'Menu',
					'name'  => get_the_title( $p ),
					'url'   => get_permalink( $p ),
				),
			)
		);
	}
);

/**
 * Whether a menu is valid on a date.
 *
 * @param string $from Y-m-d or empty.
 * @param string $to   Y-m-d or empty.
 * @param string $day  Y-m-d.
 */
function rest_menus_is_current( string $from, string $to, string $day ): bool {
	return ( '' === $from || $from <= $day ) && ( '' === $to || $to >= $day );
}

/**
 * Menus valid today for a venue (its own plus those for all venues).
 *
 * @return WP_Post[]
 */
function rest_menus_current( int $venue, string $kind = '', ?string $day = null ): array {
	$day   = $day ?? wp_date( 'Y-m-d' );
	$posts = get_posts(
		array(
			'post_type'      => 'rest_menu',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	return array_values(
		array_filter(
			$posts,
			static function ( WP_Post $m ) use ( $venue, $kind, $day ) {
				$for = (int) Registry::get( $m->ID, 'venue' );
				if ( $venue && $for && $for !== $venue ) {
					return false;
				}
				if ( $kind && Registry::get( $m->ID, 'kind' ) !== $kind ) {
					return false;
				}
				return rest_menus_is_current( Registry::get( $m->ID, 'valid_from' ), Registry::get( $m->ID, 'valid_to' ), $day );
			}
		)
	);
}

/**
 * [rest_menus venue="current" kind="" show="links|full"]
 * Lists current menus. "full" prints the menu text (used for the daily menu).
 */
add_shortcode(
	'rest_menus',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'venue' => 'current',
				'kind'  => '',
				'show'  => 'links',
			),
			$atts
		);
		$venue = function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : absint( $atts['venue'] );
		$menus = rest_menus_current( $venue, sanitize_key( $atts['kind'] ) );
		if ( ! $menus ) {
			return 'daily' === $atts['kind'] ? '<p class="rest-empty">' . esc_html__( 'Today’s menu will be here soon.', 'rest-menus' ) . '</p>' : '';
		}
		$out = '<ul class="rest-menus">';
		foreach ( $menus as $m ) {
			$file   = (int) Registry::get( $m->ID, 'file' );
			$pdf    = $file ? wp_get_attachment_url( $file ) : '';
			$out   .= '<li class="rest-menu">';
			$out   .= '<h3><a href="' . esc_url( get_permalink( $m ) ) . '">' . esc_html( get_the_title( $m ) ) . '</a></h3>';
			$served = Registry::get( $m->ID, 'served' );
			if ( $served ) {
				$out .= '<p class="rest-meta">' . esc_html( $served ) . '</p>';
			}
			if ( 'full' === $atts['show'] ) {
				$out .= '<div class="rest-menu-text">' . apply_filters( 'the_content', $m->post_content ) . '</div>';
			}
			if ( $pdf ) {
				$size = size_format( (int) filesize( (string) get_attached_file( $file ) ) );
				$out .= '<p><a class="rest-pdf" href="' . esc_url( $pdf ) . '">' . esc_html__( 'Download PDF', 'rest-menus' ) . ( $size ? ' (' . esc_html( $size ) . ')' : '' ) . '</a></p>';
			}
			$out .= '</li>';
		}
		return $out . '</ul>';
	}
);

/** On a menu's own page, add the PDF link under the text. */
add_filter(
	'the_content',
	static function ( string $content ): string {
		if ( ! is_singular( 'rest_menu' ) || ! in_the_loop() ) {
			return $content;
		}
		$served = Registry::get( get_the_ID(), 'served' );
		if ( $served ) {
			$content = '<p class="rest-meta">' . esc_html__( 'Served:', 'rest-menus' ) . ' ' . esc_html( $served ) . '</p>' . $content;
		}
		$file = (int) Registry::get( get_the_ID(), 'file' );
		if ( ! $file ) {
			return $content;
		}
		return $content . '<p><a class="rest-pdf" href="' . esc_url( (string) wp_get_attachment_url( $file ) ) . '">' . esc_html__( 'Download PDF', 'rest-menus' ) . '</a></p>';
	}
);
