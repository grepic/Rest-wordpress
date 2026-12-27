<?php
/**
 * Plugin Name:       Rest Reservations
 * Description:       Table reservations and inquiries (vouchers, venue hire, apartments) in one phone-friendly form: no CAPTCHA, email to the venue and a confirmation to the guest, requests kept in the admin, and a JSON endpoint for a headless frontend.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-reservations
 * Rest Group:        Core
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Request.php';

use Grepic\Rest\Reservations\Request;
use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_request',
			array(
				'label'          => __( 'Reservations', 'rest-reservations' ),
				'singular'       => __( 'Reservation', 'rest-reservations' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-calendar',
				'menu_position'  => 21,
				'supports'       => array( 'title' ),
				'display_fields' => false,
				'fields'         => array(
					'status'  => array(
						'type'    => 'select',
						'label'   => __( 'Status', 'rest-reservations' ),
						'options' => array(
							'new'       => __( 'New', 'rest-reservations' ),
							'confirmed' => __( 'Confirmed', 'rest-reservations' ),
							'declined'  => __( 'Declined', 'rest-reservations' ),
							'done'      => __( 'Done', 'rest-reservations' ),
						),
					),
					'type'    => array(
						'type'    => 'select',
						'label'   => __( 'Type', 'rest-reservations' ),
						'options' => rest_reservations_type_labels(),
					),
					'venue'   => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-reservations' ),
					),
					'name'    => array( 'label' => __( 'Name', 'rest-reservations' ) ),
					'email'   => array(
						'type'  => 'email',
						'label' => __( 'Email', 'rest-reservations' ),
					),
					'phone'   => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'rest-reservations' ),
					),
					'date'    => array(
						'type'  => 'date',
						'label' => __( 'Date', 'rest-reservations' ),
					),
					'time'    => array(
						'type'  => 'time',
						'label' => __( 'Time', 'rest-reservations' ),
					),
					'people'  => array(
						'type'  => 'number',
						'label' => __( 'Guests', 'rest-reservations' ),
					),
					'item'    => array(
						'type'  => 'post',
						'label' => __( 'Voucher, space or apartment', 'rest-reservations' ),
					),
					'message' => array(
						'type'  => 'textarea',
						'label' => __( 'Message', 'rest-reservations' ),
					),
				),
			)
		);
	}
);

function rest_reservations_type_labels(): array {
	return array(
		'table'     => __( 'Table', 'rest-reservations' ),
		'voucher'   => __( 'Gift card', 'rest-reservations' ),
		'rental'    => __( 'Private event', 'rest-reservations' ),
		'catering'  => __( 'Catering', 'rest-reservations' ),
		'apartment' => __( 'Apartment', 'rest-reservations' ),
		'other'     => __( 'Other', 'rest-reservations' ),
	);
}

function rest_reservations_error_text( string $code ): string {
	$t = array(
		'name_required'    => __( 'Enter your name.', 'rest-reservations' ),
		'email_invalid'    => __( 'Enter an email address like name@example.com.', 'rest-reservations' ),
		'phone_invalid'    => __( 'Enter a phone number with digits only, e.g. (555) 123-4567.', 'rest-reservations' ),
		'date_invalid'     => __( 'Choose a date.', 'rest-reservations' ),
		'date_past'        => __( 'Choose today or a later date.', 'rest-reservations' ),
		'time_invalid'     => __( 'Choose a time.', 'rest-reservations' ),
		'people_invalid'   => __( 'Enter the number of guests.', 'rest-reservations' ),
		'consent_required' => __( 'Please agree so we can reply to you.', 'rest-reservations' ),
		'expired'          => __( 'The form was open for too long. Please press Send request again.', 'rest-reservations' ),
		'save_failed'      => __( 'We could not save your request. Please try again or call us.', 'rest-reservations' ),
	);
	return $t[ $code ] ?? $code;
}

/**
 * Validates, stores and emails a request.
 *
 * @return array{ok: bool, errors: array<string,string>, id?: int}
 */
function rest_reservations_submit( array $input ): array {
	$result = Request::validate( $input, time(), wp_date( 'Y-m-d' ) );
	if ( $result['spam'] ) {
		// Look like success so bots learn nothing.
		return array(
			'ok'     => true,
			'errors' => array(),
		);
	}
	if ( $result['errors'] ) {
		return array(
			'ok'     => false,
			'errors' => $result['errors'],
		);
	}
	$d     = $result['data'];
	$venue = (int) $d['venue'];
	if ( $venue && 'rest_venue' !== get_post_type( $venue ) ) {
		$venue = 0;
	}
	$item = (int) $d['item'];
	if ( $item && ! in_array( get_post_type( $item ), array( 'rest_voucher', 'rest_space', 'rest_apartment' ), true ) ) {
		$item = 0;
	}
	$types = rest_reservations_type_labels();
	$title = sprintf( '%s – %s%s', $types[ $d['type'] ], $d['name'], $d['date'] ? ' – ' . $d['date'] . ( $d['time'] ? ' ' . $d['time'] : '' ) : '' );
	$id    = wp_insert_post(
		array(
			'post_type'   => 'rest_request',
			'post_status' => 'private',
			'post_title'  => $title,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return array(
			'ok'     => false,
			'errors' => array( 'form' => 'save_failed' ),
		);
	}
	foreach ( array( 'type', 'name', 'email', 'phone', 'date', 'time', 'people', 'message' ) as $k ) {
		update_post_meta( $id, 'rest_' . $k, $d[ $k ] );
	}
	update_post_meta( $id, 'rest_status', 'new' );
	update_post_meta( $id, 'rest_venue', $venue ? (string) $venue : '' );
	update_post_meta( $id, 'rest_item', $item ? (string) $item : '' );

	$to   = $venue ? Registry::get( $venue, 'reservation_email' ) : '';
	$to   = $to ?: get_option( 'admin_email' );
	$what = $item ? get_the_title( $item ) : '';
	$body = implode(
		"\n",
		array_filter(
			array(
				__( 'Type', 'rest-reservations' ) . ': ' . $types[ $d['type'] ] . ( $what ? ' – ' . $what : '' ),
				$venue ? __( 'Venue', 'rest-reservations' ) . ': ' . get_the_title( $venue ) : '',
				__( 'Name', 'rest-reservations' ) . ': ' . $d['name'],
				__( 'Email', 'rest-reservations' ) . ': ' . $d['email'],
				$d['phone'] ? __( 'Phone', 'rest-reservations' ) . ': ' . $d['phone'] : '',
				$d['date'] ? __( 'Date', 'rest-reservations' ) . ': ' . $d['date'] . ' ' . $d['time'] : '',
				$d['people'] ? __( 'Guests', 'rest-reservations' ) . ': ' . $d['people'] : '',
				$d['message'] ? "\n" . $d['message'] : '',
				"\n" . admin_url( 'post.php?post=' . $id . '&action=edit' ),
			)
		)
	);
	wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . $title, $body, array( 'Reply-To: ' . $d['name'] . ' <' . $d['email'] . '>' ) );
	$guest_body = (string) preg_replace( '/\n\nhttp.*$/s', '', $body );
	wp_mail(
		$d['email'],
		/* translators: %s: site name. */
		sprintf( __( 'We received your request – %s', 'rest-reservations' ), get_bloginfo( 'name' ) ),
		__( 'Thank you. We will confirm by email or phone as soon as we can. This is not yet a confirmation.', 'rest-reservations' ) . "\n\n" . $guest_body
	);
	do_action( 'rest_reservations_submitted', $id, $d );
	return array(
		'ok'     => true,
		'errors' => array(),
		'id'     => (int) $id,
	);
}

/** Form post (no JavaScript needed). */
add_action(
	'template_redirect',
	static function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['rest_request_form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		$input = array_filter( wp_unslash( $_POST ), 'is_string' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- validated in Request::validate().
		// The page form calls this field guest_name: "name" is a WordPress query variable and would change which page is shown.
		$input['name'] = $input['guest_name'] ?? ( $input['name'] ?? '' );
		// An old page (left open for a day, or cached) is not an error of the guest: keep the text and ask to send it again.
		$result = wp_verify_nonce( sanitize_key( $input['_rest_nonce'] ?? '' ), 'rest_request' ) ? rest_reservations_submit( $input ) : array(
			'ok'     => false,
			'errors' => array( 'form' => 'expired' ),
		);

		$GLOBALS['rest_reservations_result'] = array(
			'result' => $result,
			'input'  => $input,
		);
		if ( $result['ok'] ) {
			wp_safe_redirect( add_query_arg( 'sent', '1', wp_get_referer() ?: home_url( '/' ) ) . '#rest-request' );
			exit;
		}
	}
);

/**
 * The form. [rest_reservation type="table" venue="current"]
 */
function rest_reservations_form( array $atts = array() ): string {
	$atts = shortcode_atts(
		array(
			'type'  => 'table',
			'venue' => 'current',
			'title' => __( 'Book a table', 'rest-reservations' ),
		),
		$atts
	);
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- preselection only.
	$type = in_array( $_GET['type'] ?? '', Request::TYPES, true ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : $atts['type'];
	$item = absint( $_GET['voucher'] ?? ( $_GET['space'] ?? ( $_GET['apartment'] ?? 0 ) ) );
	$sent = ! empty( $_GET['sent'] );
	// phpcs:enable
	$state  = $GLOBALS['rest_reservations_result'] ?? null;
	$errors = $state['result']['errors'] ?? array();
	$old    = $state['input'] ?? array();
	$v      = static fn( string $k, string $def = '' ): string => esc_attr( (string) ( $old[ $k ] ?? $def ) );
	$venue  = function_exists( 'rest_venues_resolve' ) ? rest_venues_resolve( $atts['venue'] ) : 0;
	$venues = function_exists( 'rest_venues_all' ) ? rest_venues_all() : array();
	$types  = rest_reservations_type_labels();

	$out = '<section class="rest-request" id="rest-request"><h2>' . esc_html( $atts['title'] ) . '</h2>';
	if ( $sent ) {
		return $out . '<p class="rest-notice" role="status">' . esc_html__( 'Thank you, we have your request. We will confirm by email or phone. It is not confirmed until you hear from us.', 'rest-reservations' ) . '</p></section>';
	}
	if ( $errors ) {
		$out .= '<div class="rest-errors" role="alert" tabindex="-1"><p>' . esc_html__( 'Please check:', 'rest-reservations' ) . '</p><ul>';
		foreach ( $errors as $field => $code ) {
			$out .= '<li><a href="#rr-' . esc_attr( $field ) . '">' . esc_html( rest_reservations_error_text( $code ) ) . '</a></li>';
		}
		$out .= '</ul></div>';
	}
	$err   = static fn( string $f ): string => isset( $errors[ $f ] ) ? ' aria-invalid="true" aria-describedby="rr-' . $f . '-err"' : '';
	$msg   = static fn( string $f ): string => isset( $errors[ $f ] ) ? '<span class="rest-field-error" id="rr-' . $f . '-err">' . esc_html( rest_reservations_error_text( $errors[ $f ] ) ) . '</span>' : '';
	$field = static function ( string $name, string $label, string $input ) use ( $msg ): string {
		return '<p class="rest-field rest-field-' . $name . '"><label for="rr-' . $name . '">' . esc_html( $label ) . '</label>' . $msg( $name ) . $input . '</p>';
	};

	$out .= '<form id="rr-form" method="post" action="#rest-request" novalidate>';
	$out .= wp_nonce_field( 'rest_request', '_rest_nonce', true, false );
	$out .= '<input type="hidden" name="rest_request_form" value="1"><input type="hidden" name="started" value="' . $v( 'started', (string) time() ) . '">';
	$out .= '<input type="hidden" name="item" value="' . esc_attr( (string) $item ) . '">';
	$out .= '<p class="rest-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';

	$opts = '';
	foreach ( $types as $k => $label ) {
		$opts .= '<option value="' . esc_attr( $k ) . '"' . selected( $v( 'type', $type ), $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	$out .= $field( 'type', __( 'I would like', 'rest-reservations' ), '<select id="rr-type" name="type">' . $opts . '</select>' );
	if ( count( $venues ) > 1 ) {
		$vo = '';
		foreach ( $venues as $ven ) {
			$vo .= '<option value="' . esc_attr( (string) $ven->ID ) . '"' . selected( (int) $v( 'venue', (string) $venue ), $ven->ID, false ) . '>' . esc_html( get_the_title( $ven ) ) . '</option>';
		}
		$out .= $field( 'venue', __( 'Venue', 'rest-reservations' ), '<select id="rr-venue" name="venue">' . $vo . '</select>' );
	} elseif ( $venues ) {
		$out .= '<input type="hidden" name="venue" value="' . esc_attr( (string) $venues[0]->ID ) . '">';
	}
	$out    .= '<div class="rest-row">';
	$out    .= $field( 'date', __( 'Date', 'rest-reservations' ), '<input id="rr-date" type="date" name="date" min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" value="' . $v( 'date' ) . '"' . $err( 'date' ) . '>' );
	$out    .= $field( 'time', __( 'Time', 'rest-reservations' ), '<input id="rr-time" type="time" name="time" step="900" value="' . $v( 'time', '19:00' ) . '"' . $err( 'time' ) . '>' );
	$out    .= $field( 'people', __( 'Guests', 'rest-reservations' ), '<input id="rr-people" type="number" inputmode="numeric" name="people" min="1" max="200" value="' . $v( 'people', '2' ) . '"' . $err( 'people' ) . '>' );
	$out    .= '</div>';
	$out    .= $field( 'name', __( 'Name', 'rest-reservations' ), '<input id="rr-name" type="text" name="guest_name" autocomplete="name" required value="' . $v( 'name' ) . '"' . $err( 'name' ) . '>' );
	$out    .= '<div class="rest-row">';
	$out    .= $field( 'email', __( 'Email', 'rest-reservations' ), '<input id="rr-email" type="email" name="email" autocomplete="email" inputmode="email" required value="' . $v( 'email' ) . '"' . $err( 'email' ) . '>' );
	$out    .= $field( 'phone', __( 'Phone', 'rest-reservations' ), '<input id="rr-phone" type="tel" name="phone" autocomplete="tel" inputmode="tel" value="' . $v( 'phone' ) . '"' . $err( 'phone' ) . '>' );
	$out    .= '</div>';
	$out    .= $field( 'message', __( 'Message (optional)', 'rest-reservations' ), '<textarea id="rr-message" name="message" rows="3">' . esc_textarea( (string) ( $old['message'] ?? '' ) ) . '</textarea>' );
	$privacy = get_privacy_policy_url();
	$out    .= '<p class="rest-field rest-consent">' . $msg( 'consent' ) . '<label><input id="rr-consent" type="checkbox" name="consent" value="1"' . checked( ! empty( $old['consent'] ), true, false ) . $err( 'consent' ) . '> '
		. esc_html__( 'I agree that you keep my details to handle this request.', 'rest-reservations' )
		. ( $privacy ? ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'rest-reservations' ) . '</a>' : '' ) . '</label></p>';
	$out    .= '<p><button class="rest-button" type="submit">' . esc_html__( 'Send request', 'rest-reservations' ) . '</button></p>';
	return $out . '</form></section>';
}
add_shortcode( 'rest_reservation', 'rest_reservations_form' );

/** Headless: POST /wp-json/rest-site/v1/requests (JSON), limited per IP. */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'rest-site/v1',
			'/requests',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$ip  = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
					$key = 'rest_rq_' . md5( $ip );
					$n   = (int) get_transient( $key );
					if ( $n >= 10 ) {
						return new WP_REST_Response(
							array(
								'ok'     => false,
								'errors' => array( 'form' => 'too_many' ),
							),
							429
						);
					}
					set_transient( $key, $n + 1, HOUR_IN_SECONDS );
					$params = $req->get_json_params();
					$result = rest_reservations_submit( is_array( $params ) ? $params : array() );
					unset( $result['id'] );
					return new WP_REST_Response( $result, $result['ok'] ? 201 : 422 );
				},
			)
		);
	}
);

/** Admin list columns. */
add_filter(
	'manage_rest_request_posts_columns',
	static fn( $c ) => array_slice( $c, 0, 2, true ) + array(
		'rest_status' => __( 'Status', 'rest-reservations' ),
		'rest_venue'  => __( 'Venue', 'rest-reservations' ),
	) + $c
);
add_action(
	'manage_rest_request_posts_custom_column',
	static function ( $col, $id ) {
		if ( 'rest_status' === $col ) {
			echo esc_html( Registry::get( $id, 'status' ) );
		} elseif ( 'rest_venue' === $col ) {
			$v = (int) Registry::get( $id, 'venue' );
			echo $v ? esc_html( get_the_title( $v ) ) : '';
		}
	},
	10,
	2
);
