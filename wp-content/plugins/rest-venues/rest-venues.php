<?php
/**
 * Plugin Name:       Rest Venues
 * Description:       Venues of a restaurant group (restaurant, bar, café): contact, opening hours, map, video and social links, Restaurant structured data and an "our other venues" block.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-venues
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
			'rest_venue',
			array(
				'label'          => __( 'Venues', 'rest-venues' ),
				'singular'       => __( 'Venue', 'rest-venues' ),
				'slug'           => 'venues',
				'icon'           => 'dashicons-store',
				'menu_position'  => 20,
				'supports'       => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'display_fields' => false,
				'fields'         => array(
					'kind'              => array(
						'type'    => 'select',
						'label'   => __( 'Kind', 'rest-venues' ),
						'options' => array(
							'Restaurant'         => __( 'Restaurant', 'rest-venues' ),
							'BarOrPub'           => __( 'Bar or pub', 'rest-venues' ),
							'CafeOrCoffeeShop'   => __( 'Café', 'rest-venues' ),
							'Winery'             => __( 'Wine bar', 'rest-venues' ),
							'FastFoodRestaurant' => __( 'Fast casual or counter service', 'rest-venues' ),
							'Bakery'             => __( 'Bakery', 'rest-venues' ),
							'Brewery'            => __( 'Brewery or taproom', 'rest-venues' ),
							'IceCreamShop'       => __( 'Ice cream or dessert shop', 'rest-venues' ),
						),
					),
					'cuisine'           => array(
						'label' => __( 'Cuisine', 'rest-venues' ),
						'help'  => __( 'E.g. "New American, Seafood". Shown to search engines.', 'rest-venues' ),
					),
					'price_range'       => array(
						'type'    => 'select',
						'label'   => __( 'Price range', 'rest-venues' ),
						'options' => array(
							''     => '',
							'$'    => '$',
							'$$'   => '$$',
							'$$$'  => '$$$',
							'$$$$' => '$$$$',
						),
					),
					'accessibility'     => array(
						'type'  => 'textarea',
						'label' => __( 'Accessibility', 'rest-venues' ),
						'help'  => __( 'E.g. "Step-free entrance on Main St, accessible restroom, large-print menus on request."', 'rest-venues' ),
					),
					'tagline'           => array( 'label' => __( 'One-line description', 'rest-venues' ) ),
					'address'           => array(
						'type'     => 'textarea',
						'label'    => __( 'Address', 'rest-venues' ),
						'required' => true,
					),
					'phone'             => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'rest-venues' ),
					),
					'email'             => array(
						'type'  => 'email',
						'label' => __( 'Email', 'rest-venues' ),
					),
					'hours'             => array(
						'type'  => 'textarea',
						'label' => __( 'Opening hours', 'rest-venues' ),
						'help'  => __( 'One line per day or group of days, e.g. "Mon–Thu 11am–10pm", "Weekends 10am–11pm" or "Mon–Fri 11:00–23:00".', 'rest-venues' ),
					),
					'reservation_email' => array(
						'type'   => 'email',
						'label'  => __( 'Send reservations and inquiries to', 'rest-venues' ),
						'hidden' => true,
					),
					'map_url'           => array(
						'type'  => 'url',
						'label' => __( 'Map link', 'rest-venues' ),
					),
					'video_url'         => array(
						'type'  => 'url',
						'label' => __( 'Video (YouTube or Vimeo)', 'rest-venues' ),
					),
					'instagram'         => array(
						'type'  => 'url',
						'label' => __( 'Instagram', 'rest-venues' ),
					),
					'facebook'          => array(
						'type'  => 'url',
						'label' => __( 'Facebook', 'rest-venues' ),
					),
				),
				'schema'         => 'rest_venues_schema',
			)
		);
	}
);

/** Restaurant / BarOrPub structured data. */
function rest_venues_schema( WP_Post $p ): array {
	$kind  = Registry::get( $p->ID, 'kind' ) ?: 'Restaurant';
	$hours = array_values( array_filter( array_map( 'trim', explode( "\n", Registry::get( $p->ID, 'hours' ) ) ) ) );
	$node  = array_filter(
		array(
			'@type'               => $kind,
			'name'                => get_the_title( $p ),
			'description'         => Registry::get( $p->ID, 'tagline' ) ?: wp_strip_all_tags( get_the_excerpt( $p ) ),
			'url'                 => get_permalink( $p ),
			'telephone'           => Registry::get( $p->ID, 'phone' ),
			'email'               => Registry::get( $p->ID, 'email' ),
			'address'             => Registry::get( $p->ID, 'address' ),
			'openingHours'        => $hours ?: null,
			'hasMap'              => Registry::get( $p->ID, 'map_url' ),
			'sameAs'              => array_values( array_filter( array( Registry::get( $p->ID, 'instagram' ), Registry::get( $p->ID, 'facebook' ) ) ) ) ?: null,
			'image'               => get_the_post_thumbnail_url( $p, 'large' ) ?: null,
			'acceptsReservations' => function_exists( 'rest_reservations_form' ) ? 'True' : null,
			'servesCuisine'       => Registry::get( $p->ID, 'cuisine' ) ? array_map( 'trim', explode( ',', Registry::get( $p->ID, 'cuisine' ) ) ) : null,
			'priceRange'          => Registry::get( $p->ID, 'price_range' ) ?: null,
		)
	);
	/**
	 * Lets feature plugins add ordering, reservation and review links to the venue node.
	 */
	return (array) apply_filters( 'rest_venue_schema', $node, $p );
}

/** Venue currently being viewed, or one picked by id; 0 when none. */
function rest_venues_resolve( $venue ): int {
	if ( 'current' === $venue || '' === $venue || null === $venue ) {
		$post = get_post();
		if ( $post && 'rest_venue' === $post->post_type ) {
			return $post->ID;
		}
		return 0;
	}
	return absint( $venue );
}

/** All published venues in menu order. */
function rest_venues_all(): array {
	return get_posts(
		array(
			'post_type'      => 'rest_venue',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
}

/**
 * [rest_venue_info venue="current"]: address, hours and contacts, always in the same order.
 */
add_shortcode(
	'rest_venue_info',
	static function ( $atts ) {
		$atts = shortcode_atts( array( 'venue' => 'current' ), $atts );
		$id   = rest_venues_resolve( $atts['venue'] );
		if ( ! $id ) {
			return '';
		}
		$rows  = array(
			__( 'Address', 'rest-venues' )       => nl2br( esc_html( Registry::get( $id, 'address' ) ) ),
			__( 'Opening hours', 'rest-venues' ) => nl2br( esc_html( Registry::get( $id, 'hours' ) ) ),
		);
		$phone = Registry::get( $id, 'phone' );
		$email = Registry::get( $id, 'email' );
		if ( $phone ) {
			$rows[ __( 'Phone', 'rest-venues' ) ] = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>';
		}
		if ( $email ) {
			$rows[ __( 'Email', 'rest-venues' ) ] = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
		}
		$map = Registry::get( $id, 'map_url' );
		if ( $map ) {
			$rows[ __( 'Map', 'rest-venues' ) ] = '<a href="' . esc_url( $map ) . '">' . esc_html__( 'Show on map', 'rest-venues' ) . '</a>';
		}
		$out = '<dl class="rest-venue-info">';
		foreach ( $rows as $label => $value ) {
			if ( '' !== trim( wp_strip_all_tags( $value ) ) ) {
				$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>';
			}
		}
		$out  .= '</dl>';
		$video = Registry::get( $id, 'video_url' );
		if ( $video ) {
			$embed = wp_oembed_get( $video );
			$out  .= $embed ? '<div class="rest-video">' . $embed . '</div>' : '<p><a href="' . esc_url( $video ) . '">' . esc_html__( 'Watch the video', 'rest-venues' ) . '</a></p>';
		}
		return $out;
	}
);

/**
 * [rest_other_venues exclude="current" title="…"]: cards linking to the group's other venues.
 */
add_shortcode(
	'rest_other_venues',
	static function ( $atts ) {
		$atts    = shortcode_atts(
			array(
				'exclude' => 'current',
				'title'   => __( 'Discover our other venues', 'rest-venues' ),
			),
			$atts
		);
		$exclude = rest_venues_resolve( $atts['exclude'] );
		$venues  = array_filter( rest_venues_all(), static fn( $v ) => $v->ID !== $exclude );
		if ( ! $venues ) {
			return '';
		}
		$out = '<section class="rest-other-venues"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="rest-cards">';
		foreach ( $venues as $v ) {
			$img  = get_the_post_thumbnail( $v, 'medium_large', array( 'loading' => 'lazy' ) );
			$out .= '<li class="rest-card">' . ( $img ? '<a href="' . esc_url( get_permalink( $v ) ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' : '' )
				. '<h3><a href="' . esc_url( get_permalink( $v ) ) . '">' . esc_html( get_the_title( $v ) ) . '</a></h3>'
				. '<p>' . esc_html( Registry::get( $v->ID, 'tagline' ) ) . '</p></li>';
		}
		return $out . '</ul></section>';
	}
);

if ( ! class_exists( '\Grepic\Rest\Seo\OpeningHours' ) && is_readable( dirname( __DIR__ ) . '/rest-seo/includes/OpeningHours.php' ) ) {
	require_once dirname( __DIR__ ) . '/rest-seo/includes/OpeningHours.php';
}

/** "22:00" as "10 PM" or "10:30 PM" (US) or "22:00". */
function rest_venues_clock( string $hm ): string {
	if ( 12 !== (int) ( \Grepic\RestCore\market()['clock'] ?? 12 ) ) {
		return $hm;
	}
	list( $h, $i ) = array_map( 'intval', explode( ':', $hm ) );
	$ampm          = $h >= 12 ? 'PM' : 'AM';
	$h12           = 0 === $h % 12 ? 12 : $h % 12;
	if ( 0 === $h && 0 === $i ) {
		return __( 'midnight', 'rest-venues' );
	}
	return $h12 . ( $i ? sprintf( ':%02d', $i ) : '' ) . ' ' . $ampm;
}

/**
 * Open or closed right now, with holiday hours from Notices when that feature is on.
 *
 * @return array{known:bool,open:bool,until:string,next:string,in_days:int}
 */
function rest_venues_open_status( int $venue, ?DateTimeImmutable $now = null ): array {
	$now   = $now ?? new DateTimeImmutable( 'now', wp_timezone() );
	$today = null;
	if ( function_exists( 'rest_notices_active' ) ) {
		foreach ( rest_notices_active( $venue, $now->format( 'Y-m-d' ) ) as $n ) {
			$today = array(
				'closed' => '1' === Registry::get( $n->ID, 'closed' ),
				'opens'  => (string) Registry::get( $n->ID, 'opens' ),
				'closes' => (string) Registry::get( $n->ID, 'closes' ),
			);
		}
	}
	return \Grepic\Rest\Seo\OpeningHours::status( (string) Registry::get( $venue, 'hours' ), $now, $today );
}

/** "Open now · closes 10 PM" or "Closed · opens 11 AM tomorrow". */
function rest_venues_open_label( array $s ): string {
	if ( ! $s['known'] ) {
		return '';
	}
	if ( $s['open'] ) {
		/* translators: %s: closing time. */
		return sprintf( __( 'Open now · closes %s', 'rest-venues' ), rest_venues_clock( $s['until'] ) );
	}
	if ( '' === $s['next'] ) {
		return __( 'Closed', 'rest-venues' );
	}
	$time = rest_venues_clock( $s['next'] );
	if ( 0 === $s['in_days'] ) {
		/* translators: %s: opening time. */
		return sprintf( __( 'Closed · opens %s', 'rest-venues' ), $time );
	}
	if ( 1 === $s['in_days'] ) {
		/* translators: %s: opening time. */
		return sprintf( __( 'Closed · opens %s tomorrow', 'rest-venues' ), $time );
	}
	/* translators: 1: opening time, 2: weekday. */
	return sprintf( __( 'Closed · opens %1$s %2$s', 'rest-venues' ), $time, wp_date( 'l', time() + $s['in_days'] * DAY_IN_SECONDS ) );
}

/** [rest_open_now venue="current"]. Not cached by page caches for long: keep page cache under 15 minutes. */
add_shortcode(
	'rest_open_now',
	static function ( $atts ) {
		$atts  = shortcode_atts( array( 'venue' => 'current' ), $atts );
		$venue = rest_venues_resolve( $atts['venue'] );
		if ( ! $venue ) {
			$all   = rest_venues_all();
			$venue = $all ? $all[0]->ID : 0;
		}
		$s     = $venue ? rest_venues_open_status( $venue ) : array( 'known' => false );
		$label = $venue ? rest_venues_open_label( $s ) : '';
		return $label ? '<p class="rest-open-now ' . ( $s['open'] ? 'is-open' : 'is-closed' ) . '" role="status">' . esc_html( $label ) . '</p>' : '';
	}
);
