<?php
/**
 * Plugin Name:       Rest FAQ
 * Description:       Questions guests ask before they come: parking, dress code, kids, dogs, accessibility, corkage, large parties, gift cards. [rest_faq] lists them by topic with FAQPage structured data.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-faq
 * Rest Group:        Content
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\Registry;

/** Topics guests ask about most often. */
const REST_FAQ_TOPICS = array( 'Parking', 'Dress code', 'Kids', 'Dogs and patio', 'Accessibility', 'Reservations and large parties', 'Wine and corkage', 'Gift cards', 'Allergies' );

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_faq',
			array(
				'label'          => __( 'FAQ', 'rest-faq' ),
				'singular'       => __( 'Question', 'rest-faq' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-editor-help',
				'supports'       => array( 'title', 'editor', 'page-attributes' ),
				'display_fields' => false,
				'fields'         => array(
					'topic' => array(
						'label' => __( 'Topic', 'rest-faq' ),
						'help'  => __( 'E.g. Parking, Dress code, Kids, Dogs and patio, Accessibility, Wine and corkage.', 'rest-faq' ),
					),
					'venue' => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-faq' ),
						'help'      => __( 'Leave empty if it applies to all venues.', 'rest-faq' ),
					),
				),
			)
		);
	}
);

/** Questions in order, for one venue (and those for all venues). */
function rest_faq_items( int $venue = 0 ): array {
	$all = get_posts(
		array(
			'post_type'      => 'rest_faq',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
	return array_values(
		array_filter(
			$all,
			static function ( $p ) use ( $venue ) {
				$for = (int) Registry::get( $p->ID, 'venue' );
				return ! $for || ! $venue || $for === $venue;
			}
		)
	);
}

/** FAQPage node for the questions. */
function rest_faq_schema( array $items ): array {
	return array(
		'@type'      => 'FAQPage',
		'mainEntity' => array_map(
			static fn( $p ) => array(
				'@type'          => 'Question',
				'name'           => get_the_title( $p ),
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_strip_all_tags( apply_filters( 'the_content', $p->post_content ) ),
				),
			),
			$items
		),
	);
}

/** [rest_faq venue="current"]: questions grouped by topic, as disclosure widgets. */
add_shortcode(
	'rest_faq',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'venue' => 'current',
				'title' => '',
			),
			$atts
		);
		$venue = function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
		$items = rest_faq_items( $venue );
		if ( ! $items ) {
			return '';
		}
		$groups = array();
		foreach ( $items as $p ) {
			$groups[ (string) Registry::get( $p->ID, 'topic' ) ][] = $p;
		}
		$out = ( '' !== $atts['title'] ? '<h2>' . esc_html( $atts['title'] ) . '</h2>' : '' ) . '<div class="rest-faq">';
		foreach ( $groups as $topic => $list ) {
			$out .= $topic ? '<h3>' . esc_html( $topic ) . '</h3>' : '';
			foreach ( $list as $p ) {
				$out .= '<details><summary>' . esc_html( get_the_title( $p ) ) . '</summary>' . wp_kses_post( wpautop( $p->post_content ) ) . '</details>';
			}
		}
		return $out . '</div>';
	}
);

/** FAQPage structured data on the page that shows the questions. */
add_filter(
	'rest_jsonld',
	static function ( array $graph ): array {
		$post = get_post();
		if ( $post && is_singular() && has_shortcode( (string) $post->post_content, 'rest_faq' ) ) {
			$items = rest_faq_items();
			if ( $items ) {
				$graph[] = rest_faq_schema( $items );
			}
		}
		return $graph;
	}
);
