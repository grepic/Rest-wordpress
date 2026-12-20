<?php
use Grepic\RestCore\Features;
use Grepic\RestCore\Profiles;
use Grepic\RestCore\Registry;

final class RestaurantTest extends WP_UnitTestCase {

	private function venue( string $title, array $meta = array() ): int {
		$id = self::factory()->post->create( array( 'post_type' => 'rest_venue', 'post_title' => $title, 'post_status' => 'publish' ) );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, 'rest_' . $k, $v );
		}
		return $id;
	}

	public function test_content_types_are_registered(): void {
		foreach ( array( 'rest_venue', 'rest_menu', 'rest_voucher', 'rest_space', 'rest_apartment', 'rest_request' ) as $type ) {
			$this->assertTrue( post_type_exists( $type ), $type );
		}
		$this->assertFalse( get_post_type_object( 'rest_request' )->public );
	}

	public function test_only_current_menus_show(): void {
		$v = $this->venue( 'Bistro' );
		$today = wp_date( 'Y-m-d' );
		$make = function ( $title, $kind, $from, $to, $venue ) {
			$id = self::factory()->post->create( array( 'post_type' => 'rest_menu', 'post_title' => $title, 'post_status' => 'publish' ) );
			update_post_meta( $id, 'rest_kind', $kind );
			update_post_meta( $id, 'rest_valid_from', $from );
			update_post_meta( $id, 'rest_valid_to', $to );
			update_post_meta( $id, 'rest_venue', (string) $venue );
			return $id;
		};
		$make( 'Today', 'daily', $today, $today, $v );
		$make( 'Yesterday', 'daily', '2000-01-01', '2000-01-01', $v );
		$make( 'Main menu', 'a_la_carte', '', '', 0 );
		$make( 'Other venue menu', 'a_la_carte', '', '', $v + 999 );
		$titles = array_map( 'get_the_title', rest_menus_current( $v ) );
		$this->assertEqualsCanonicalizing( array( 'Today', 'Main menu' ), $titles );
		$this->assertStringContainsString( 'Today', do_shortcode( '[rest_menus venue="' . $v . '" kind="daily" show="full"]' ) );
	}

	public function test_other_venues_block_excludes_current(): void {
		$a = $this->venue( 'Wine bar', array( 'tagline' => 'Natural wines' ) );
		$this->venue( 'Brasserie' );
		$html = do_shortcode( '[rest_other_venues exclude="' . $a . '"]' );
		$this->assertStringContainsString( 'Brasserie', $html );
		$this->assertStringNotContainsString( 'Wine bar', $html );
	}

	public function test_submit_stores_request_and_emails_venue(): void {
		$v = $this->venue( 'Bistro', array( 'reservation_email' => 'book@bistro.test' ) );
		reset_phpmailer_instance();
		$result = rest_reservations_submit(
			array(
				'type' => 'table', 'name' => 'Jana', 'email' => 'jana@example.cz', 'date' => wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ),
				'time' => '19:00', 'people' => '2', 'venue' => (string) $v, 'consent' => '1', 'started' => (string) ( time() - 10 ),
			)
		);
		$this->assertTrue( $result['ok'], wp_json_encode( $result ) );
		$this->assertSame( 'private', get_post_status( $result['id'] ) );
		$this->assertSame( 'new', Registry::get( $result['id'], 'status' ) );
		$mailer = tests_retrieve_phpmailer_instance();
		$this->assertSame( 'book@bistro.test', $mailer->get_recipient( 'to', 0 )->address );
		$this->assertSame( 'jana@example.cz', $mailer->get_recipient( 'to', 1 )->address );
	}

	public function test_rest_endpoint_validates(): void {
		$req = new WP_REST_Request( 'POST', '/rest-site/v1/requests' );
		$req->set_header( 'content-type', 'application/json' );
		$req->set_body( wp_json_encode( array( 'type' => 'table', 'name' => '' ) ) );
		$res = rest_do_request( $req );
		$this->assertSame( 422, $res->get_status() );
		$this->assertArrayHasKey( 'name', $res->get_data()['errors'] );
	}

	public function test_form_renders_accessible_fields(): void {
		$html = do_shortcode( '[rest_reservation]' );
		foreach ( array( 'type="date"', 'type="time"', 'autocomplete="email"', 'inputmode="tel"', 'name="website"', '_rest_nonce' ) as $needle ) {
			$this->assertStringContainsString( $needle, $html );
		}
	}

	public function test_features_and_profiles(): void {
		$features = Features::all();
		$this->assertTrue( $features['rest-security']['required'] );
		$this->assertSame( 'Core', $features['rest-reservations']['group'] );
		$plan = Profiles::plan( Profiles::all()['single-restaurant'], $features );
		$this->assertSame( array(), $plan['missing'] );
		$this->assertContains( 'rest-apartments', $plan['disable'] );
	}
}
