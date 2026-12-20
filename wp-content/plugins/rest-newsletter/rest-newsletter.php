<?php
/**
 * Plugin Name:       Rest Newsletter
 * Description:       Newsletter sign-up with topic lists, double opt-in, one-click unsubscribe, consent record, CSV export and an optional webhook to Mailchimp or any mailing tool.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-newsletter
 * Rest Group:         Engagement
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Newsletter.php';

use Grepic\Rest\Newsletter\Newsletter;

register_activation_hook( __FILE__, 'rest_newsletter_install' );

function rest_newsletter_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'rest_subscribers';
}

function rest_newsletter_install(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		'CREATE TABLE ' . rest_newsletter_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			lists varchar(500) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'pending',
			created datetime NOT NULL,
			confirmed datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) " . $wpdb->get_charset_collate() . ';'
	);
	update_option( 'rest_newsletter_db', '1' );
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! get_option( 'rest_newsletter_db' ) ) {
			rest_newsletter_install();
		}
	}
);

function rest_newsletter_settings(): array {
	return wp_parse_args(
		(array) get_option( 'rest_newsletter', array() ),
		array(
			'lists'   => "news | News and offers\nevents | Events and tastings",
			'webhook' => '',
		)
	);
}

function rest_newsletter_secret(): string {
	return wp_salt( 'auth' ) . 'rest-newsletter';
}

function rest_newsletter_link( string $action, string $email ): string {
	return add_query_arg(
		array(
			'rest_nl' => $action,
			'e'       => rawurlencode( $email ),
			't'       => Newsletter::token( $action, $email, rest_newsletter_secret() ),
		),
		home_url( '/' )
	);
}

function rest_newsletter_webhook( string $event, string $email, array $lists ): void {
	$url = rest_newsletter_settings()['webhook'];
	if ( $url && wp_http_validate_url( $url ) ) {
		wp_remote_post(
			$url,
			array(
				'timeout'  => 5,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode(
					array(
						'event' => $event,
						'email' => $email,
						'lists' => $lists,
					)
				),
			)
		);
	}
}

/**
 * Starts a subscription: stores it as pending and emails the confirm link.
 *
 * @return string '' on success, or an error code.
 */
function rest_newsletter_subscribe( string $email, array $wanted ): string {
	global $wpdb;
	$email = strtolower( trim( $email ) );
	if ( ! is_email( $email ) ) {
		return 'email';
	}
	$lists = Newsletter::pick( $wanted, Newsletter::lists( rest_newsletter_settings()['lists'] ) );
	if ( ! $lists ) {
		return 'lists';
	}
	$table = rest_newsletter_table();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT id, status FROM %i WHERE email = %s', $table, $email ) );
	if ( $row ) {
		$wpdb->update( $table, array( 'lists' => implode( ',', $lists ) ), array( 'id' => $row->id ) );
	} else {
		$wpdb->insert(
			$table,
			array(
				'email'   => $email,
				'lists'   => implode( ',', $lists ),
				'status'  => 'pending',
				'created' => current_time( 'mysql', true ),
			)
		);
	}
	// phpcs:enable
	if ( ! $row || 'confirmed' !== $row->status ) {
		wp_mail(
			$email,
			/* translators: %s: site name. */
			sprintf( __( 'Confirm your email updates from %s', 'rest-newsletter' ), get_bloginfo( 'name' ) ),
			__( 'Please confirm that you want email updates. If you did not ask for them, ignore this message.', 'rest-newsletter' ) . "\n\n" . rest_newsletter_link( 'confirm', $email )
		);
	}
	return '';
}

/** Confirm and unsubscribe links. */
add_action(
	'template_redirect',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- signed token is the check.
		$action = sanitize_key( wp_unslash( $_GET['rest_nl'] ?? '' ) );
		if ( ! in_array( $action, array( 'confirm', 'unsubscribe' ), true ) ) {
			return;
		}
		$email = strtolower( sanitize_email( rawurldecode( wp_unslash( $_GET['e'] ?? '' ) ) ) );
		$token = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		// phpcs:enable
		if ( ! Newsletter::verify( $action, $email, $token, rest_newsletter_secret() ) ) {
			wp_die( esc_html__( 'This link is not valid.', 'rest-newsletter' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = rest_newsletter_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s', $table, $email ) );
		if ( $row && 'confirm' === $action ) {
			$wpdb->update(
				$table,
				array(
					'status'    => 'confirmed',
					'confirmed' => current_time( 'mysql', true ),
				),
				array( 'id' => $row->id )
			);
			rest_newsletter_webhook( 'subscribed', $email, explode( ',', $row->lists ) );
			$msg = __( 'Thank you. Your email updates are on.', 'rest-newsletter' );
		} else {
			if ( $row ) {
				$wpdb->update( $table, array( 'status' => 'unsubscribed' ), array( 'id' => $row->id ) );
				rest_newsletter_webhook( 'unsubscribed', $email, array() );
			}
			$msg = __( 'You will not get email updates from us any more.', 'rest-newsletter' );
		}
		// phpcs:enable
		wp_die( esc_html( $msg ), esc_html__( 'Email updates', 'rest-newsletter' ), array( 'response' => 200 ) );
	}
);

/** Unsubscribe link for outgoing newsletters (use in templates or mail tools). */
function rest_newsletter_unsubscribe_url( string $email ): string {
	return rest_newsletter_link( 'unsubscribe', $email );
}

/** Form post. */
add_action(
	'template_redirect',
	static function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['rest_newsletter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_rest_nl_nonce'] ?? '' ) ), 'rest_newsletter' ) ) {
			return;
		}
		$back = wp_get_referer() ?: home_url( '/' );
		if ( '' !== trim( (string) wp_unslash( $_POST['website'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			wp_safe_redirect( add_query_arg( 'rest_nl_sent', '1', $back ) . '#rest-newsletter' );
			exit;
		}
		$ip  = 'rest_nl_' . md5( sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
		$hit = (int) get_transient( $ip );
		set_transient( $ip, $hit + 1, HOUR_IN_SECONDS );
		$err = $hit >= 10 ? 'rate' : rest_newsletter_subscribe( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ), array_map( 'sanitize_key', (array) wp_unslash( $_POST['lists'] ?? array() ) ) );
		if ( empty( $_POST['consent'] ) ) {
			$err = 'consent';
		}
		wp_safe_redirect( add_query_arg( $err ? array( 'rest_nl_error' => $err ) : array( 'rest_nl_sent' => '1' ), $back ) . '#rest-newsletter' );
		exit;
	}
);

/** [rest_newsletter] sign-up form. */
add_shortcode(
	'rest_newsletter',
	static function () {
		$lists = Newsletter::lists( rest_newsletter_settings()['lists'] );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$sent = ! empty( $_GET['rest_nl_sent'] );
		$err  = sanitize_key( wp_unslash( $_GET['rest_nl_error'] ?? '' ) );
		// phpcs:enable
		$out = '<section class="rest-newsletter" id="rest-newsletter"><h2>' . esc_html__( 'Get email updates', 'rest-newsletter' ) . '</h2>';
		if ( $sent ) {
			return $out . '<p role="status">' . esc_html__( 'Almost done. Check your email and click the link to confirm.', 'rest-newsletter' ) . '</p></section>';
		}
		$msgs = array(
			'email'   => __( 'Enter an email address like name@example.com.', 'rest-newsletter' ),
			'lists'   => __( 'Choose at least one topic.', 'rest-newsletter' ),
			'consent' => __( 'Please agree so we can send you updates.', 'rest-newsletter' ),
			'rate'    => __( 'Too many sign-ups from your connection. Try again later.', 'rest-newsletter' ),
		);
		if ( isset( $msgs[ $err ] ) ) {
			$out .= '<p class="rest-error" role="alert">' . esc_html( $msgs[ $err ] ) . '</p>';
		}
		$out .= '<form method="post" action="#rest-newsletter">' . wp_nonce_field( 'rest_newsletter', '_rest_nl_nonce', true, false ) . '<input type="hidden" name="rest_newsletter" value="1">';
		$out .= '<p><label for="rest-nl-email">' . esc_html__( 'Email', 'rest-newsletter' ) . '</label><br><input id="rest-nl-email" type="email" name="email" autocomplete="email" required></p>';
		$out .= '<fieldset><legend>' . esc_html__( 'Topics', 'rest-newsletter' ) . '</legend>';
		foreach ( $lists as $key => $label ) {
			$out .= '<label><input type="checkbox" name="lists[]" value="' . esc_attr( $key ) . '" checked> ' . esc_html( $label ) . '</label><br>';
		}
		$out .= '</fieldset><p><label><input type="checkbox" name="consent" value="1"> ' . esc_html__( 'I agree to receive these emails. I can unsubscribe at any time.', 'rest-newsletter' ) . '</label></p>';
		$out .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
		return $out . '<p><button type="submit">' . esc_html__( 'Sign up', 'rest-newsletter' ) . '</button></p></form></section>';
	}
);

/** Admin: settings, counts and CSV export. */
add_action(
	'admin_init',
	static function () {
		register_setting(
			'rest_newsletter',
			'rest_newsletter',
			array(
				'sanitize_callback' => static fn( $in ) => array(
					'lists'   => sanitize_textarea_field( (string) ( $in['lists'] ?? '' ) ),
					'webhook' => esc_url_raw( (string) ( $in['webhook'] ?? '' ), array( 'https' ) ),
				),
			)
		);
	}
);

add_action(
	'admin_post_rest_newsletter_export',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'rest_newsletter_export' ) ) {
			wp_die( '', 403 );
		}
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT email, lists, confirmed FROM %i WHERE status = 'confirmed' ORDER BY email", rest_newsletter_table() ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'email', 'lists', 'confirmed_utc' ) );
		foreach ( $rows as $r ) {
			// Guard against spreadsheet formula injection.
			fputcsv( $out, array_map( static fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v, $r ) );
		}
		exit;
	}
);

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'rest-site',
			__( 'Email updates', 'rest-newsletter' ),
			__( 'Email updates', 'rest-newsletter' ),
			'manage_options',
			'rest-newsletter',
			static function () {
				global $wpdb;
				$s     = rest_newsletter_settings();
				$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'confirmed'", rest_newsletter_table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				echo '<div class="wrap"><h1>' . esc_html__( 'Email updates', 'rest-newsletter' ) . '</h1>';
				/* translators: %d: number of subscribers. */
				echo '<p>' . esc_html( sprintf( _n( '%d confirmed subscriber.', '%d confirmed subscribers.', $count, 'rest-newsletter' ), $count ) ) . ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rest_newsletter_export' ), 'rest_newsletter_export' ) ) . '">' . esc_html__( 'Download CSV', 'rest-newsletter' ) . '</a></p>';
				echo '<form method="post" action="options.php">';
				settings_fields( 'rest_newsletter' );
				echo '<p><label for="rest-nl-lists"><strong>' . esc_html__( 'Topics (one "key | Label" per line)', 'rest-newsletter' ) . '</strong></label><br><textarea class="large-text" rows="5" id="rest-nl-lists" name="rest_newsletter[lists]">' . esc_textarea( $s['lists'] ) . '</textarea></p>';
				echo '<p><label for="rest-nl-webhook"><strong>' . esc_html__( 'Webhook for your mailing tool (optional, https)', 'rest-newsletter' ) . '</strong></label><br><input class="large-text" id="rest-nl-webhook" name="rest_newsletter[webhook]" value="' . esc_attr( $s['webhook'] ) . '"></p>';
				submit_button();
				echo '</form></div>';
			}
		);
	}
);

/** Headless sign-up: POST /wp-json/rest-site/v1/subscribe {"email","lists":[],"consent":"1"}. */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'rest-site/v1',
			'/subscribe',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$key = 'rest_nl_' . md5( sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
					$hit = (int) get_transient( $key );
					if ( $hit >= 10 ) {
						return new WP_REST_Response(
							array(
								'ok'     => false,
								'errors' => array( 'form' => 'too_many' ),
							),
							429
						);
					}
					set_transient( $key, $hit + 1, HOUR_IN_SECONDS );
					$p = (array) $req->get_json_params();
					if ( '' !== trim( (string) ( $p['website'] ?? '' ) ) ) {
						return new WP_REST_Response(
							array(
								'ok'     => true,
								'errors' => array(),
							),
							201
						);
					}
					if ( empty( $p['consent'] ) ) {
						return new WP_REST_Response(
							array(
								'ok'     => false,
								'errors' => array( 'consent' => 'consent_required' ),
							),
							422
						);
					}
					$err = rest_newsletter_subscribe( sanitize_email( (string) ( $p['email'] ?? '' ) ), array_map( 'sanitize_key', (array) ( $p['lists'] ?? array() ) ) );
					return $err
						? new WP_REST_Response(
							array(
								'ok'     => false,
								'errors' => array( $err => $err ),
							),
							422
						)
						: new WP_REST_Response(
							array(
								'ok'     => true,
								'errors' => array(),
							),
							201
						);
				},
			)
		);
	}
);
