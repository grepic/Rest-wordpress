<?php
/**
 * Plugin Name:       Rest Dishes
 * Description:       Dishes and drinks with prices, portion, the 14 EU allergens and diet labels, grouped into menu sections, so menus read well on phones, in search results and as structured data.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-dishes
 * Rest Group:        Content
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Allergens.php';

use Grepic\Rest\Dishes\Allergens;
use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_dish',
			array(
				'label'          => __( 'Dishes', 'rest-dishes' ),
				'singular'       => __( 'Dish', 'rest-dishes' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-carrot',
				'menu_position'  => 22,
				'supports'       => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
				'display_fields' => false,
				'fields'         => array(
					'menu'      => array(
						'type'      => 'post',
						'post_type' => 'rest_menu',
						'label'     => __( 'Menu', 'rest-dishes' ),
						'required'  => true,
					),
					'section'   => array(
						'label' => __( 'Section', 'rest-dishes' ),
						'help'  => __( 'E.g. Starters, Soups, Mains, Desserts, Wine by the glass. Dishes are grouped by it.', 'rest-dishes' ),
					),
					'price'     => array(
						'label'    => __( 'Price', 'rest-dishes' ),
						'required' => true,
						'help'     => __( 'As guests should see it, e.g. "189 Kč" or "189".', 'rest-dishes' ),
					),
					'portion'   => array(
						'label' => __( 'Portion', 'rest-dishes' ),
						'help'  => __( 'E.g. 150 g, 0,5 l.', 'rest-dishes' ),
					),
					'allergens' => array(
						'label' => __( 'Allergens', 'rest-dishes' ),
						'help'  => __( 'Numbers 1–14, e.g. "1, 3, 7".', 'rest-dishes' ),
					),
					'diet'      => array(
						'label' => __( 'Diet labels', 'rest-dishes' ),
						'help'  => __( 'Any of: vegan, vegetarian, gluten_free, lactose_free, spicy.', 'rest-dishes' ),
					),
				),
			)
		);
	}
);

/**
 * Dishes of a menu, grouped by section in menu order.
 *
 * @return array<string,WP_Post[]>
 */
function rest_dishes_for_menu( int $menu ): array {
	$posts  = get_posts(
		array(
			'post_type'      => 'rest_dish',
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_key'       => 'rest_menu', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- indexed meta key, small table.
			'meta_value'     => (string) $menu, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	$groups = array();
	foreach ( $posts as $p ) {
		$groups[ Registry::get( $p->ID, 'section' ) ?: '' ][] = $p;
	}
	return $groups;
}

function rest_dishes_render( int $menu ): string {
	$groups = rest_dishes_for_menu( $menu );
	if ( ! $groups ) {
		return '';
	}
	$lang = str_starts_with( determine_locale(), 'cs' ) ? 0 : 1;
	$used = array();
	$out  = '<div class="rest-dishes">';
	foreach ( $groups as $section => $dishes ) {
		$out .= $section ? '<h3>' . esc_html( $section ) . '</h3>' : '';
		$out .= '<ul class="rest-dish-list">';
		foreach ( $dishes as $d ) {
			$all   = Allergens::parse( Registry::get( $d->ID, 'allergens' ) );
			$used  = array_merge( $used, $all );
			$diets = array_map( static fn( $k ) => Allergens::DIETS[ $k ][ $lang ], Allergens::diets( Registry::get( $d->ID, 'diet' ) ) );
			$out  .= '<li class="rest-dish"><div class="rest-dish-head"><span class="rest-dish-name">' . esc_html( get_the_title( $d ) ) . '</span>'
				. '<span class="rest-dish-price">' . esc_html( Registry::get( $d->ID, 'price' ) ) . '</span></div>'
				. ( $d->post_excerpt ? '<p>' . esc_html( $d->post_excerpt ) . '</p>' : '' )
				. '<p class="rest-meta">' . esc_html( implode( ' · ', array_filter( array( Registry::get( $d->ID, 'portion' ), implode( ', ', $diets ) ) ) ) )
				. ( $all ? ' <span class="rest-allergens" title="' . esc_attr__( 'Allergens', 'rest-dishes' ) . '">(' . esc_html( implode( ', ', $all ) ) . ')</span>' : '' ) . '</p></li>';
		}
		$out .= '</ul>';
	}
	$used = array_values( array_unique( $used ) );
	sort( $used );
	if ( $used ) {
		$out .= '<details class="rest-allergen-legend"><summary>' . esc_html__( 'Allergens', 'rest-dishes' ) . '</summary><ol>';
		foreach ( array_keys( Allergens::LIST ) as $n ) {
			$out .= '<li value="' . (int) $n . '"' . ( in_array( $n, $used, true ) ? '' : ' class="rest-muted"' ) . '>' . esc_html( Allergens::label( $n, $lang ) ) . '</li>';
		}
		$out .= '</ol></details>';
	}
	return $out . '</div>';
}

add_shortcode(
	'rest_dishes',
	static function ( $atts ) {
		$atts = shortcode_atts( array( 'menu' => 0 ), $atts );
		$menu = absint( $atts['menu'] ) ?: ( is_singular( 'rest_menu' ) ? get_the_ID() : 0 );
		return $menu ? rest_dishes_render( $menu ) : '';
	}
);

/** Menu pages list their dishes under the text. */
add_filter(
	'the_content',
	static function ( string $content ): string {
		if ( is_singular( 'rest_menu' ) && in_the_loop() && is_main_query() ) {
			$content .= rest_dishes_render( (int) get_the_ID() );
		}
		return $content;
	},
	15
);

/** Menu structured data with sections and items. */
add_filter(
	'rest_jsonld',
	static function ( array $graph ): array {
		if ( ! is_singular( 'rest_menu' ) ) {
			return $graph;
		}
		$sections = array();
		foreach ( rest_dishes_for_menu( (int) get_the_ID() ) as $name => $dishes ) {
			$sections[] = array(
				'@type'       => 'MenuSection',
				'name'        => $name ?: get_the_title(),
				'hasMenuItem' => array_map(
					static function ( WP_Post $d ) {
						$price = preg_replace( '/[^\d.,]/', '', Registry::get( $d->ID, 'price' ) );
						$diets = array_filter( array_map( static fn( $k ) => Allergens::DIETS[ $k ][2], Allergens::diets( Registry::get( $d->ID, 'diet' ) ) ) );
						return array_filter(
							array(
								'@type'           => 'MenuItem',
								'name'            => get_the_title( $d ),
								'description'     => $d->post_excerpt,
								'offers'          => $price ? array(
									'@type'         => 'Offer',
									'price'         => str_replace( ',', '.', $price ),
									'priceCurrency' => apply_filters( 'rest_currency', 'CZK' ),
								) : null,
								'suitableForDiet' => $diets ? array_map( static fn( $x ) => 'https://schema.org/' . $x, array_values( $diets ) ) : null,
							)
						);
					},
					$dishes
				),
			);
		}
		if ( $sections ) {
			foreach ( $graph as &$node ) {
				if ( ( $node['@type'] ?? '' ) === 'Menu' ) {
					$node['hasMenuSection'] = $sections;
				}
			}
		}
		return $graph;
	}
);
