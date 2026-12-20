<?php
/**
 * "Restaurant Site" admin screen: switch features on/off and apply site profiles.
 *
 * @package Grepic\RestCore
 */

namespace Grepic\RestCore;

final class Admin {

	public const SLUG = 'rest-site';

	public static function boot(): void {
		// Priority 1: the feature plugins add their screens under this menu.
		add_action( 'admin_menu', array( self::class, 'menu' ), 1 );
		add_action( 'admin_post_rest_toggle_feature', array( self::class, 'handle_toggle' ) );
		add_action( 'admin_post_rest_apply_profile', array( self::class, 'handle_profile' ) );
	}

	public static function menu(): void {
		add_menu_page( __( 'Restaurant Site', 'rest-core' ), __( 'Restaurant Site', 'rest-core' ), 'activate_plugins', self::SLUG, array( self::class, 'render' ), 'dashicons-building', 3 );
	}

	public static function render(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$features = Features::all();
		$profiles = Profiles::all();
		$current  = get_option( 'rest_core_profile', '' );
		echo '<div class="wrap"><h1>' . esc_html__( 'Restaurant Site – features', 'rest-core' ) . '</h1>';

		if ( isset( $_GET['rest_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			echo '<div class="notice notice-info" role="status"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['rest_msg'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		echo '<h2>' . esc_html__( 'Site profile', 'rest-core' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'rest_apply_profile' );
		echo '<input type="hidden" name="action" value="rest_apply_profile">';
		echo '<label for="rest-profile">' . esc_html__( 'Profile', 'rest-core' ) . '</label> <select id="rest-profile" name="profile">';
		foreach ( $profiles as $id => $p ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $id ), selected( $current, $id, false ), esc_html( $p['name'] ) );
		}
		echo '</select> <label><input type="checkbox" name="exclusive" value="1" checked> ' . esc_html__( 'Switch off features the profile does not list', 'rest-core' ) . '</label> ';
		submit_button( __( 'Apply profile', 'rest-core' ), 'primary', 'submit', false );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Features', 'rest-core' ) . '</h2>';
		echo '<table class="widefat striped"><caption class="screen-reader-text">' . esc_html__( 'Installed features', 'rest-core' ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Feature', 'rest-core' ) . '</th><th scope="col">' . esc_html__( 'Group', 'rest-core' ) . '</th><th scope="col">' . esc_html__( 'Status', 'rest-core' ) . '</th><th scope="col"><span class="screen-reader-text">' . esc_html__( 'Action', 'rest-core' ) . '</span></th></tr></thead><tbody>';
		foreach ( $features as $slug => $f ) {
			echo '<tr><td><strong>' . esc_html( $f['name'] ) . '</strong><br><span class="description">' . esc_html( wp_strip_all_tags( $f['description'] ) ) . '</span></td>';
			echo '<td>' . esc_html( $f['group'] ) . '</td>';
			echo '<td>' . ( $f['active'] ? esc_html__( 'On', 'rest-core' ) : esc_html__( 'Off', 'rest-core' ) ) . ( $f['required'] ? ' (' . esc_html__( 'required', 'rest-core' ) . ')' : '' ) . '</td><td>';
			if ( ! ( $f['required'] && $f['active'] ) ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				wp_nonce_field( 'rest_toggle_feature' );
				printf( '<input type="hidden" name="action" value="rest_toggle_feature"><input type="hidden" name="feature" value="%s"><input type="hidden" name="state" value="%s">', esc_attr( $slug ), $f['active'] ? 'off' : 'on' );
				/* translators: %s: feature name. */
				$label = $f['active'] ? sprintf( __( 'Switch off %s', 'rest-core' ), $f['name'] ) : sprintf( __( 'Switch on %s', 'rest-core' ), $f['name'] );
				printf( '<button type="submit" class="button" aria-label="%s">%s</button></form>', esc_attr( $label ), $f['active'] ? esc_html__( 'Switch off', 'rest-core' ) : esc_html__( 'Switch on', 'rest-core' ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function handle_toggle(): void {
		check_admin_referer( 'rest_toggle_feature' );
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'rest-core' ), 403 );
		}
		$slug   = isset( $_POST['feature'] ) ? sanitize_key( wp_unslash( $_POST['feature'] ) ) : '';
		$on     = isset( $_POST['state'] ) && 'on' === $_POST['state'];
		$errors = $on ? Features::enable( array( $slug ) ) : Features::disable( array( $slug ) );
		$msg    = $errors ? implode( '; ', array_map( static fn( $k, $v ) => "$k: $v", array_keys( $errors ), $errors ) ) : __( 'Saved.', 'rest-core' );
		wp_safe_redirect( add_query_arg( 'rest_msg', rawurlencode( $msg ), admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}

	public static function handle_profile(): void {
		check_admin_referer( 'rest_apply_profile' );
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'rest-core' ), 403 );
		}
		$id     = isset( $_POST['profile'] ) ? sanitize_key( wp_unslash( $_POST['profile'] ) ) : '';
		$result = Profiles::apply( $id, ! empty( $_POST['exclusive'] ) );
		/* translators: 1: number enabled, 2: number disabled. */
		$msg = sprintf( __( 'Profile applied: %1$d switched on, %2$d switched off.', 'rest-core' ), count( $result['enable'] ?? array() ), count( $result['disable'] ?? array() ) );
		if ( ! empty( $result['missing'] ) ) {
			$msg .= ' ' . __( 'Not installed yet:', 'rest-core' ) . ' ' . implode( ', ', $result['missing'] );
		}
		if ( ! empty( $result['errors'] ) ) {
			$msg .= ' ' . __( 'Errors:', 'rest-core' ) . ' ' . implode( ', ', array_keys( $result['errors'] ) );
		}
		wp_safe_redirect( add_query_arg( 'rest_msg', rawurlencode( $msg ), admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}
}
