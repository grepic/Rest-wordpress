<?php
/**
 * Plugin Name:       Rest Dishes
 * Description:       Dishes and drinks with prices, portion, calories, allergens (the 9 US major allergens or the 14 EU ones) and diet labels, grouped into menu sections, so menus read well on phones, in search results and as structured data.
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
						'help'     => __( 'As guests should see it, e.g. "$18" or "18".', 'rest-dishes' ),
					),
					'portion'   => array(
						'label' => __( 'Portion', 'rest-dishes' ),
						'help'  => __( 'E.g. 8 oz, 12 oz pour, 150 g.', 'rest-dishes' ),
					),
					'allergens' => array(
						'label' => __( 'Allergens', 'rest-dishes' ),
						'help'  => __( 'US: words, e.g. "milk, egg, wheat" (milk, egg, fish, shellfish, tree nuts, peanuts, wheat, soy, sesame). EU market: numbers 1–14.', 'rest-dishes' ),
					),
					'calories'  => array(
						'type'  => 'number',
						'label' => __( 'Calories', 'rest-dishes' ),
						'help'  => __( 'Required on menus of chains with 20 or more locations (FDA menu labeling).', 'rest-dishes' ),
					),
					'raw'       => array(
						'type'  => 'checkbox',
						'label' => __( 'Served raw or undercooked, or can be', 'rest-dishes' ),
						'help'  => __( 'Adds an asterisk and the consumer advisory under the menu (FDA Food Code 3-603.11).', 'rest-dishes' ),
					),
					'diet'      => array(
						'label' => __( 'Diet labels', 'rest-dishes' ),
						'help'  => __( 'Any of: vegan, vegetarian, gluten_free, dairy_free, nut_free, lactose_free, halal, kosher, spicy.', 'rest-dishes' ),
					),
					'sodium'    => array(
						'type'  => 'number',
						'label' => __( 'Sodium (mg)', 'rest-dishes' ),
						'help'  => __( 'Optional nutrition facts, for chains and guests who ask. Shown under "Nutrition".', 'rest-dishes' ),
					),
					'fat'       => array(
						'type'  => 'number',
						'label' => __( 'Total fat (g)', 'rest-dishes' ),
					),
					'sat_fat'   => array(
						'type'  => 'number',
						'label' => __( 'Saturated fat (g)', 'rest-dishes' ),
					),
					'carbs'     => array(
						'type'  => 'number',
						'label' => __( 'Carbohydrates (g)', 'rest-dishes' ),
					),
					'sugars'    => array(
						'type'  => 'number',
						'label' => __( 'Sugars (g)', 'rest-dishes' ),
					),
					'protein'   => array(
						'type'  => 'number',
						'label' => __( 'Protein (g)', 'rest-dishes' ),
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
function rest_dishes_for_menu( int $menu, array $avoid = array(), array $need = array() ): array {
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
		if ( ( $avoid || $need ) && ! Allergens::fits( (string) Registry::get( $p->ID, 'allergens' ), (string) Registry::get( $p->ID, 'diet' ), $avoid, $need ) ) {
			continue;
		}
		$groups[ Registry::get( $p->ID, 'section' ) ?: '' ][] = $p;
	}
	return $groups;
}

/** Nutrition facts of a dish: [label, value] pairs. */
function rest_dishes_nutrition( int $dish ): array {
	$rows = array(
		'sodium'  => array( __( 'Sodium', 'rest-dishes' ), 'mg' ),
		'fat'     => array( __( 'Total fat', 'rest-dishes' ), 'g' ),
		'sat_fat' => array( __( 'Saturated fat', 'rest-dishes' ), 'g' ),
		'carbs'   => array( __( 'Carbohydrates', 'rest-dishes' ), 'g' ),
		'sugars'  => array( __( 'Sugars', 'rest-dishes' ), 'g' ),
		'protein' => array( __( 'Protein', 'rest-dishes' ), 'g' ),
	);
	$out  = array();
	foreach ( $rows as $key => list( $label, $unit ) ) {
		$v = (string) Registry::get( $dish, $key );
		if ( '' !== $v ) {
			$out[ $key ] = array( $label, number_format_i18n( (float) $v, fmod( (float) $v, 1.0 ) ? 1 : 0 ) . ' ' . $unit );
		}
	}
	return $out;
}

/**
 * The guest's menu filter from the address: ?avoid[]=peanuts&diet[]=vegan.
 *
 * @return array{0:string[],1:string[]}
 */
function rest_dishes_filter_request(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only menu filter.
	$avoid = isset( $_GET['avoid'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_GET['avoid'] ) ) : array();
	$need  = isset( $_GET['diet'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_GET['diet'] ) ) : array();
	// phpcs:enable
	return array(
		array_values( array_intersect( array_keys( Allergens::US ), $avoid ) ),
		array_values( array_intersect( array_keys( Allergens::DIETS ), $need ) ),
	);
}

/** Filter form above a US menu. */
function rest_dishes_filter_form( array $avoid, array $need, bool $es ): string {
	$out = '<form class="rest-dish-filter" method="get"><fieldset><legend>' . esc_html__( 'Leave out dishes with', 'rest-dishes' ) . '</legend>';
	foreach ( array_keys( Allergens::US ) as $k ) {
		$out .= '<label><input type="checkbox" name="avoid[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $avoid, true ), true, false ) . '> ' . esc_html( Allergens::us_label( $k, $es ? 1 : 0 ) ) . '</label> ';
	}
	$out .= '</fieldset><fieldset><legend>' . esc_html__( 'Show only', 'rest-dishes' ) . '</legend>';
	foreach ( array( 'vegan', 'vegetarian', 'gluten_free', 'dairy_free', 'halal', 'kosher' ) as $k ) {
		$out .= '<label><input type="checkbox" name="diet[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $need, true ), true, false ) . '> ' . esc_html( Allergens::DIETS[ $k ][ $es ? 3 : 1 ] ) . '</label> ';
	}
	$out .= '</fieldset><p><button type="submit" class="rest-button rest-button-secondary">' . esc_html__( 'Filter the menu', 'rest-dishes' ) . '</button>';
	if ( $avoid || $need ) {
		$out .= ' <a href="' . esc_url( remove_query_arg( array( 'avoid', 'diet' ) ) ) . '">' . esc_html__( 'Show all dishes', 'rest-dishes' ) . '</a>';
	}
	$out .= '</p>';
	if ( $avoid ) {
		$out .= '<p class="rest-meta" role="status">' . esc_html__( 'Dishes without allergen information are left out. Kitchens share equipment: always tell your server about a food allergy.', 'rest-dishes' ) . '</p>';
	}
	return $out . '</form>';
}

function rest_dishes_render( int $menu, bool $filter = false ): string {
	$us                   = 'us' === \Grepic\RestCore\market()['allergens'];
	list( $avoid, $need ) = $filter && $us ? rest_dishes_filter_request() : array( array(), array() );
	$groups               = rest_dishes_for_menu( $menu, $avoid, $need );
	$form                 = $filter && $us ? rest_dishes_filter_form( $avoid, $need, str_starts_with( determine_locale(), 'es' ) ) : '';
	if ( ! $groups ) {
		return $form && ( $avoid || $need ) ? '<div class="rest-dishes">' . $form . '<p>' . esc_html__( 'No dishes match. Ask your server: the kitchen may be able to adapt a dish.', 'rest-dishes' ) . '</p></div>' : '';
	}
	$locale = determine_locale();
	$lang   = str_starts_with( $locale, 'cs' ) ? 0 : 1;
	$es     = str_starts_with( $locale, 'es' );
	$used   = array();
	$raw    = false;
	$kcal   = false;
	$out    = '<div class="rest-dishes">' . $form;
	foreach ( $groups as $section => $dishes ) {
		$out .= $section ? '<h3>' . esc_html( $section ) . '</h3>' : '';
		$out .= '<ul class="rest-dish-list">';
		foreach ( $dishes as $d ) {
			$text   = Registry::get( $d->ID, 'allergens' );
			$diets  = array_map( static fn( $k ) => Allergens::DIETS[ $k ][ $es ? 3 : $lang ], Allergens::diets( Registry::get( $d->ID, 'diet' ) ) );
			$is_raw = (bool) Registry::get( $d->ID, 'raw' );
			$cal    = Registry::get( $d->ID, 'calories' );
			$raw    = $raw || $is_raw;
			$kcal   = $kcal || '' !== (string) $cal;
			if ( $us ) {
				$keys    = Allergens::us( $text );
				$contain = $keys ? ' <span class="rest-allergens">' . esc_html__( 'Contains:', 'rest-dishes' ) . ' ' . esc_html( implode( ', ', array_map( static fn( $k ) => Allergens::us_label( $k, $es ? 1 : 0 ), $keys ) ) ) . '</span>' : '';
			} else {
				$all     = Allergens::parse( $text );
				$used    = array_merge( $used, $all );
				$contain = $all ? ' <span class="rest-allergens" title="' . esc_attr__( 'Allergens', 'rest-dishes' ) . '">(' . esc_html( implode( ', ', $all ) ) . ')</span>' : '';
			}
			$meta = array_filter( array( Registry::get( $d->ID, 'portion' ), '' !== (string) $cal ? sprintf( /* translators: %s: calories. */ __( '%s cal', 'rest-dishes' ), number_format_i18n( (float) $cal ) ) : '', implode( ', ', $diets ) ) );
			$out .= '<li class="rest-dish"><div class="rest-dish-head"><span class="rest-dish-name">' . esc_html( get_the_title( $d ) ) . ( $is_raw ? '*' : '' ) . '</span>'
				. '<span class="rest-dish-price">' . esc_html( Registry::get( $d->ID, 'price' ) ) . '</span></div>'
				. ( $d->post_excerpt ? '<p>' . esc_html( $d->post_excerpt ) . '</p>' : '' )
				. '<p class="rest-meta">' . esc_html( implode( ' · ', $meta ) ) . $contain . '</p>' . rest_dishes_nutrition_html( $d->ID ) . '</li>';
		}
		$out .= '</ul>';
	}
	if ( $us ) {
		$out .= '<p class="rest-meta rest-allergy-notice">' . esc_html__( 'Before placing your order, please inform your server if a person in your party has a food allergy.', 'rest-dishes' ) . '</p>';
	} else {
		$used = array_values( array_unique( $used ) );
		sort( $used );
		if ( $used ) {
			$out .= '<details class="rest-allergen-legend"><summary>' . esc_html__( 'Allergens', 'rest-dishes' ) . '</summary><ol>';
			foreach ( array_keys( Allergens::LIST ) as $n ) {
				$out .= '<li value="' . (int) $n . '"' . ( in_array( $n, $used, true ) ? '' : ' class="rest-muted"' ) . '>' . esc_html( Allergens::label( $n, $lang ) ) . '</li>';
			}
			$out .= '</ol></details>';
		}
	}
	if ( $raw ) {
		$out .= '<p class="rest-meta rest-raw-advisory">' . esc_html__( '* Consuming raw or undercooked meats, poultry, seafood, shellfish or eggs may increase your risk of foodborne illness.', 'rest-dishes' ) . '</p>';
	}
	if ( $kcal ) {
		$out .= '<p class="rest-meta">' . esc_html__( '2,000 calories a day is used for general nutrition advice, but calorie needs vary. Additional nutrition information available upon request.', 'rest-dishes' ) . '</p>';
	}
	return $out . '</div>';
}

function rest_dishes_nutrition_html( int $dish ): string {
	$rows = rest_dishes_nutrition( $dish );
	if ( ! $rows ) {
		return '';
	}
	$out = '<details class="rest-nutrition"><summary>' . esc_html__( 'Nutrition', 'rest-dishes' ) . '</summary><dl>';
	foreach ( $rows as list( $label, $value ) ) {
		$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	return $out . '</dl></details>';
}

add_shortcode(
	'rest_dishes',
	static function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'menu'   => 0,
				'filter' => '1',
			),
			$atts
		);
		$menu = absint( $atts['menu'] ) ?: ( is_singular( 'rest_menu' ) ? get_the_ID() : 0 );
		return $menu ? rest_dishes_render( $menu, '1' === (string) $atts['filter'] ) : '';
	}
);

/** Menu pages list their dishes under the text. */
add_filter(
	'the_content',
	static function ( string $content ): string {
		if ( is_singular( 'rest_menu' ) && in_the_loop() && is_main_query() ) {
			$content .= rest_dishes_render( (int) get_the_ID(), true );
		}
		return $content;
	},
	15
);

/** schema.org NutritionInformation for a dish, or null. */
function rest_dishes_nutrition_schema( int $dish ): ?array {
	$map  = array(
		'calories' => array( 'calories', ' calories' ),
		'sodium'   => array( 'sodiumContent', ' mg' ),
		'fat'      => array( 'fatContent', ' g' ),
		'sat_fat'  => array( 'saturatedFatContent', ' g' ),
		'carbs'    => array( 'carbohydrateContent', ' g' ),
		'sugars'   => array( 'sugarContent', ' g' ),
		'protein'  => array( 'proteinContent', ' g' ),
	);
	$node = array();
	foreach ( $map as $key => list( $prop, $unit ) ) {
		$v = (string) Registry::get( $dish, $key );
		if ( '' !== $v ) {
			$node[ $prop ] = $v . $unit;
		}
	}
	return $node ? array( '@type' => 'NutritionInformation' ) + $node : null;
}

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
						$price = \Grepic\RestCore\Market::price_number( Registry::get( $d->ID, 'price' ) );
						$diets = array_filter( array_map( static fn( $k ) => Allergens::DIETS[ $k ][2], Allergens::diets( Registry::get( $d->ID, 'diet' ) ) ) );
						return array_filter(
							array(
								'@type'           => 'MenuItem',
								'name'            => get_the_title( $d ),
								'description'     => $d->post_excerpt,
								'offers'          => $price ? array(
									'@type'         => 'Offer',
									'price'         => $price,
									'priceCurrency' => apply_filters( 'rest_currency', 'USD' ),
								) : null,
								'nutrition'       => rest_dishes_nutrition_schema( $d->ID ),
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
