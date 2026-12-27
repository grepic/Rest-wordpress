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
		foreach ( array( 'rest_venue', 'rest_menu', 'rest_voucher', 'rest_space', 'rest_apartment', 'rest_request', 'rest_catering', 'rest_review' ) as $type ) {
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

	public function test_form_fields_do_not_change_the_page_shown(): void {
		preg_match_all( '/ name="([^"]+)"/', do_shortcode( '[rest_reservation]' ), $m );
		$this->assertContains( 'guest_name', $m[1] );
		$this->assertSame( array(), array_values( array_intersect( $m[1], $GLOBALS['wp']->public_query_vars ) ) );
	}

	public function test_form_keeps_the_text_and_says_what_to_fix(): void {
		$GLOBALS['rest_reservations_result'] = array(
			'result' => array(
				'ok'     => false,
				'errors' => array( 'form' => 'expired' ),
			),
			'input'  => array(
				'name'    => 'Ana Lee',
				'message' => 'Window seat',
			),
		);

		$html = do_shortcode( '[rest_reservation]' );
		unset( $GLOBALS['rest_reservations_result'] );
		$this->assertStringContainsString( 'open for too long', $html );
		$this->assertStringContainsString( 'value="Ana Lee"', $html );
		$this->assertStringContainsString( 'Window seat</textarea>', $html );
	}

	public function test_features_and_profiles(): void {
		$features = Features::all();
		$this->assertTrue( $features['rest-security']['required'] );
		$this->assertSame( 'Core', $features['rest-reservations']['group'] );
		$plan = Profiles::plan( Profiles::all()['single-restaurant'], $features );
		$this->assertSame( array(), $plan['missing'] );
		$this->assertContains( 'rest-apartments', $plan['disable'] );
	}

	public function test_dishes_grouped_with_allergens(): void {
		$menu = self::factory()->post->create( array( 'post_type' => 'rest_menu', 'post_status' => 'publish', 'post_title' => 'Lunch' ) );
		foreach ( array( array( 'Soup', 'Polévky', '65 Kč', '1,9' ), array( 'Goulash', 'Hlavní jídla', '189 Kč', '1' ) ) as $i => $d ) {
			$id = self::factory()->post->create( array( 'post_type' => 'rest_dish', 'post_status' => 'publish', 'post_title' => $d[0], 'menu_order' => $i ) );
			update_post_meta( $id, 'rest_menu', (string) $menu );
			update_post_meta( $id, 'rest_section', $d[1] );
			update_post_meta( $id, 'rest_price', $d[2] );
			update_post_meta( $id, 'rest_allergens', $d[3] );
		}
		$groups = rest_dishes_for_menu( $menu );
		$this->assertSame( array( 'Polévky', 'Hlavní jídla' ), array_keys( $groups ) );
		update_option( 'rest_market', 'cz' );
		$html = rest_dishes_render( $menu );
		update_option( 'rest_market', 'us' );
		$this->assertStringContainsString( '189 Kč', $html );
		$this->assertStringContainsString( '(1, 9)', $html );
		$this->assertStringContainsString( 'rest-allergen-legend', $html );
	}

	public function test_notices_and_special_hours(): void {
		$today = wp_date( 'Y-m-d' );
		$id    = self::factory()->post->create( array( 'post_type' => 'rest_notice', 'post_status' => 'publish', 'post_title' => 'Christmas closure' ) );
		update_post_meta( $id, 'rest_from', $today );
		update_post_meta( $id, 'rest_closed', '1' );
		update_post_meta( $id, 'rest_banner', '1' );
		$this->assertCount( 1, rest_notices_active() );
		ob_start();
		do_action( 'wp_body_open' );
		$this->assertStringContainsString( 'Christmas closure', ob_get_clean() );
		$this->assertStringContainsString( 'Christmas closure', do_shortcode( '[rest_today venue=""]' ) );
	}

	public function test_us_menu_shows_allergens_calories_and_advisories(): void {
		$menu = self::factory()->post->create( array( 'post_type' => 'rest_menu', 'post_status' => 'publish', 'post_title' => 'Dinner' ) );
		$dish = self::factory()->post->create( array( 'post_type' => 'rest_dish', 'post_status' => 'publish', 'post_title' => 'Tuna tartare' ) );
		foreach ( array( 'menu' => (string) $menu, 'section' => 'Raw bar', 'price' => '$18', 'allergens' => 'fish, soy, sesame', 'calories' => '420', 'raw' => '1' ) as $k => $v ) {
			update_post_meta( $dish, 'rest_' . $k, $v );
		}
		$html = rest_dishes_render( $menu );
		$this->assertStringContainsString( 'Contains: Fish, Soy, Sesame', $html );
		$this->assertStringContainsString( 'Tuna tartare*', $html );
		$this->assertStringContainsString( '420 cal', $html );
		$this->assertStringContainsString( 'undercooked', $html );
		$this->assertStringContainsString( '2,000 calories a day', $html );
		$this->assertStringContainsString( 'food allergy', $html );
		$this->assertStringNotContainsString( 'rest-allergen-legend', $html );
	}

	public function test_ordering_us_services_and_outside_booking(): void {
		$keys = array_keys( Registry::instance()->fields( 'rest_venue' ) );
		foreach ( array( 'order_online', 'order_doordash', 'order_ubereats', 'order_grubhub', 'order_catering', 'booking_url', 'waitlist_url', 'curbside' ) as $k ) {
			$this->assertContains( $k, $keys );
		}
		$this->assertNotContains( 'order_wolt', $keys );
		$v    = $this->venue( 'Bistro', array( 'order_online' => 'https://order.toasttab.com/bistro', 'order_doordash' => 'https://www.doordash.com/store/1', 'booking_url' => 'https://www.opentable.com/r/bistro', 'curbside' => '1' ) );
		$html = rest_ordering_buttons( $v );
		$this->assertLessThan( strpos( $html, 'DoorDash' ), strpos( $html, 'Order online for pickup' ) );
		$this->assertStringContainsString( 'Curbside pickup available.', $html );
		$this->assertStringContainsString( 'https://www.opentable.com/r/bistro', do_shortcode( '[rest_reservation venue="' . $v . '"]' ) );
		$node = rest_venues_schema( get_post( $v ) );
		$this->assertSame( 'OrderAction', $node['potentialAction']['@type'] );
		$this->assertSame( 'https://www.opentable.com/r/bistro', $node['acceptsReservations'] );
	}

	public function test_catering_reviews_and_loyalty(): void {
		$v = $this->venue( 'Bistro', array( 'review_google' => 'https://g.page/r/abc/review', 'review_yelp' => 'https://phish.example/yelp' ) );
		$c = self::factory()->post->create( array( 'post_type' => 'rest_catering', 'post_status' => 'publish', 'post_title' => 'Taco bar' ) );
		update_post_meta( $c, 'rest_serves', '10–12 people' );
		update_post_meta( $c, 'rest_price', '$18 per person' );
		$html = do_shortcode( '[rest_catering]' );
		$this->assertStringContainsString( 'Serves 10–12 people', $html );
		$this->assertStringContainsString( 'type=catering', $html );

		$q = self::factory()->post->create( array( 'post_type' => 'rest_review', 'post_status' => 'publish', 'post_title' => 'Best brunch in town', 'post_excerpt' => 'Best brunch in town' ) );
		update_post_meta( $q, 'rest_guest', 'Ana P.' );
		rest_reviews_enforce_consent( $q );
		$this->assertSame( 'draft', get_post_status( $q ), 'no consent, no publishing' );
		update_post_meta( $q, 'rest_consent', '1' );
		wp_update_post( array( 'ID' => $q, 'post_status' => 'publish' ) );
		$html = do_shortcode( '[rest_reviews venue="' . $v . '"]' );
		$this->assertStringContainsString( 'Ana P.', $html );
		$this->assertStringContainsString( 'Review us on Google', $html );
		$this->assertStringNotContainsString( 'phish.example', $html );

		$this->assertSame( '', do_shortcode( '[rest_loyalty]' ) );
		update_option( 'rest_loyalty_url', 'https://bistro.toasttab.com/rewards' );
		update_option( 'rest_loyalty_text', 'Earn a point for every dollar.' );
		$this->assertStringContainsString( 'Join and start earning', do_shortcode( '[rest_loyalty]' ) );
	}

	public function test_upcoming_events(): void {
		$e = self::factory()->post->create( array( 'post_type' => 'rest_event', 'post_status' => 'publish', 'post_title' => 'Wine tasting' ) );
		update_post_meta( $e, 'rest_start', wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS ) );
		$old = self::factory()->post->create( array( 'post_type' => 'rest_event', 'post_status' => 'publish', 'post_title' => 'Old' ) );
		update_post_meta( $old, 'rest_start', '2000-01-01T19:00' );
		$this->assertSame( array( $e ), wp_list_pluck( rest_events_upcoming(), 'ID' ) );
	}

	public function test_seo_check_lists_missing_items(): void {
		$v = $this->venue( 'Empty venue' );
		$this->assertNotEmpty( rest_seo_check( $v ) );
	}

	public function test_full_profile(): void {
		$this->assertSame( array(), Profiles::plan( Profiles::all()['full'], Features::all() )['disable'] );
	}
}
