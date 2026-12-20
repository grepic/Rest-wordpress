<?php
/**
 * Plugin Name:       Rest Loyalty
 * Description:       Rewards program: what guests earn, a Join button to your POS loyalty sign-up (Toast, Square, Thanx, Punchh) and the program terms, as a block on venue pages and a [rest_loyalty] shortcode. Settings → Reading.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-loyalty
 * Rest Group:        Marketing
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

const REST_LOYALTY_OPTIONS = array( 'rest_loyalty_name', 'rest_loyalty_text', 'rest_loyalty_url', 'rest_loyalty_terms_url' );

add_action(
	'admin_init',
	static function () {
		$fields = array(
			'rest_loyalty_name'      => array( __( 'Rewards program name', 'rest-loyalty' ), 'text' ),
			'rest_loyalty_text'      => array( __( 'What guests get', 'rest-loyalty' ), 'textarea' ),
			'rest_loyalty_url'       => array( __( 'Join link (https)', 'rest-loyalty' ), 'url' ),
			'rest_loyalty_terms_url' => array( __( 'Program terms link (https)', 'rest-loyalty' ), 'url' ),
		);
		foreach ( $fields as $name => list( $label, $type ) ) {
			register_setting(
				'reading',
				$name,
				array(
					'type'              => 'string',
					'sanitize_callback' => 'url' === $type ? static fn( $v ) => str_starts_with( (string) $v, 'https://' ) ? esc_url_raw( $v ) : '' : ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
				)
			);
			add_settings_field(
				$name,
				$label,
				static function () use ( $name, $type ) {
					$v = (string) get_option( $name, '' );
					if ( 'textarea' === $type ) {
						echo '<textarea class="large-text" rows="3" name="' . esc_attr( $name ) . '">' . esc_textarea( $v ) . '</textarea>';
					} else {
						echo '<input class="regular-text" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '">';
					}
				},
				'reading'
			);
		}
	}
);

function rest_loyalty_render(): string {
	$url = (string) get_option( 'rest_loyalty_url', '' );
	if ( ! str_starts_with( $url, 'https://' ) ) {
		return '';
	}
	$name  = (string) get_option( 'rest_loyalty_name', '' ) ?: __( 'Rewards', 'rest-loyalty' );
	$text  = (string) get_option( 'rest_loyalty_text', '' );
	$terms = (string) get_option( 'rest_loyalty_terms_url', '' );
	return '<section class="rest-loyalty" id="rewards"><h2>' . esc_html( $name ) . '</h2>'
		. ( $text ? '<p>' . nl2br( esc_html( $text ) ) . '</p>' : '' )
		. '<p class="rest-actions"><a class="rest-button" href="' . esc_url( $url ) . '" rel="noopener">' . esc_html__( 'Join and start earning', 'rest-loyalty' ) . '</a>'
		. ( str_starts_with( $terms, 'https://' ) ? ' <a href="' . esc_url( $terms ) . '" rel="noopener">' . esc_html__( 'Program terms', 'rest-loyalty' ) . '</a>' : '' ) . '</p></section>';
}

add_shortcode( 'rest_loyalty', 'rest_loyalty_render' );
