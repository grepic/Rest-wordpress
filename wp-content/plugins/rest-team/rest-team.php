<?php
/**
 * Plugin Name:       Rest Team
 * Description:       Chef and team pages: role, venue, short bio, photo, awards and an Instagram profile; [rest_team] lists them on the About page with Person structured data.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-team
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
			'rest_person',
			array(
				'label'    => __( 'Team', 'rest-team' ),
				'singular' => __( 'Team member', 'rest-team' ),
				'slug'     => 'team',
				'icon'     => 'dashicons-groups',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'fields'   => array(
					'role'      => array(
						'label'    => __( 'Role', 'rest-team' ),
						'required' => true,
						'help'     => __( 'E.g. Executive Chef, Pastry Chef, General Manager, Beverage Director.', 'rest-team' ),
					),
					'venue'     => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-team' ),
					),
					'awards'    => array(
						'type'  => 'textarea',
						'label' => __( 'Awards and recognition', 'rest-team' ),
						'help'  => __( 'One per line, e.g. "James Beard semifinalist, Best Chef: Southeast (2025)".', 'rest-team' ),
					),
					'instagram' => array(
						'type'  => 'url',
						'label' => __( 'Instagram', 'rest-team' ),
					),
				),
				'schema'   => static function ( WP_Post $p ) {
					return rest_team_schema( $p );
				},
			)
		);
	}
);

/** Person node for a team member. */
function rest_team_schema( WP_Post $p ): array {
	$venue = (int) Registry::get( $p->ID, 'venue' );
	$insta = (string) Registry::get( $p->ID, 'instagram' );
	return array_filter(
		array(
			'@type'    => 'Person',
			'name'     => get_the_title( $p ),
			'jobTitle' => Registry::get( $p->ID, 'role' ),
			'url'      => get_permalink( $p ),
			'image'    => get_the_post_thumbnail_url( $p, 'large' ) ?: null,
			'worksFor' => $venue ? array(
				'@type' => 'Restaurant',
				'name'  => get_the_title( $venue ),
			) : null,
			'award'    => array_values( array_filter( array_map( 'trim', explode( "\n", (string) Registry::get( $p->ID, 'awards' ) ) ) ) ) ?: null,
			'sameAs'   => str_starts_with( $insta, 'https://www.instagram.com/' ) || str_starts_with( $insta, 'https://instagram.com/' ) ? array( $insta ) : null,
		)
	);
}

/** Team members in their order, optionally of one venue. */
function rest_team_members( int $venue = 0 ): array {
	$all = get_posts(
		array(
			'post_type'      => 'rest_person',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
	return array_values( array_filter( $all, static fn( $p ) => ! $venue || (int) Registry::get( $p->ID, 'venue' ) === $venue ) );
}

/** [rest_team venue=""]: chef and team cards. */
add_shortcode(
	'rest_team',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'venue' => '',
				'title' => '',
			),
			$atts
		);
		$venue = '' !== $atts['venue'] && function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$list  = rest_team_members( $venue );
		if ( ! $list ) {
			return '';
		}
		$out = ( '' !== $atts['title'] ? '<h2>' . esc_html( $atts['title'] ) . '</h2>' : '' ) . '<ul class="rest-team">';
		foreach ( $list as $p ) {
			$out .= '<li class="rest-card"><a href="' . esc_url( get_permalink( $p ) ) . '">' . get_the_post_thumbnail( $p, 'medium', array( 'alt' => '' ) ) . '<strong>' . esc_html( get_the_title( $p ) ) . '</strong></a><span class="rest-meta">' . esc_html( Registry::get( $p->ID, 'role' ) ) . '</span>' . ( $p->post_excerpt ? '<p>' . esc_html( $p->post_excerpt ) . '</p>' : '' ) . '</li>';
		}
		return $out . '</ul>';
	}
);
