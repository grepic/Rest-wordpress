<?php
use Grepic\RestCore\Registry;

final class GuestToolsIntegrationTest extends WP_UnitTestCase {

	private function post( string $type, string $title, array $meta = array(), array $args = array() ): int {
		$id = self::factory()->post->create( array( 'post_type' => $type, 'post_title' => $title, 'post_status' => 'publish' ) + $args );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, 'rest_' . $k, $v );
		}
		return $id;
	}

	public function test_new_types(): void {
		foreach ( array( 'rest_person', 'rest_faq', 'rest_press' ) as $type ) {
			$this->assertTrue( post_type_exists( $type ), $type );
		}
		$dish = Registry::instance()->fields( 'rest_dish' );
		foreach ( array( 'sodium', 'fat', 'sat_fat', 'carbs', 'sugars', 'protein' ) as $k ) {
			$this->assertArrayHasKey( $k, $dish, $k );
		}
		$this->assertArrayHasKey( 'booking_embed', Registry::instance()->fields( 'rest_venue' ) );
	}

	public function test_menu_filter_and_nutrition(): void {
		$menu = $this->post( 'rest_menu', 'Dinner' );
		$this->post( 'rest_dish', 'Peanut noodles', array( 'menu' => (string) $menu, 'price' => '$16', 'allergens' => 'peanuts, wheat, soy', 'diet' => 'vegan' ) );
		$salad = $this->post( 'rest_dish', 'Garden salad', array( 'menu' => (string) $menu, 'price' => '$12', 'allergens' => 'none', 'diet' => 'vegan, gluten_free', 'sodium' => '310', 'protein' => '4.5' ) );
		$this->post( 'rest_dish', 'Mystery special', array( 'menu' => (string) $menu, 'price' => '$20' ) );
		$this->assertCount( 3, array_merge( ...array_values( rest_dishes_for_menu( $menu ) ) ) );
		$titles = static fn( $g ) => array_map( 'get_the_title', array_merge( ...array_values( $g ) ) );
		$this->assertSame( array( 'Garden salad' ), $titles( rest_dishes_for_menu( $menu, array( 'peanuts' ) ) ) );
		$this->assertEqualsCanonicalizing( array( 'Peanut noodles', 'Garden salad' ), $titles( rest_dishes_for_menu( $menu, array(), array( 'vegan' ) ) ) );

		$_GET['avoid'] = array( 'peanuts', 'bogus' );
		$html          = rest_dishes_render( $menu, true );
		unset( $_GET['avoid'] );
		$this->assertStringContainsString( 'Garden salad', $html );
		$this->assertStringNotContainsString( 'Peanut noodles', $html );
		$this->assertStringNotContainsString( 'Mystery special', $html );
		$this->assertStringContainsString( 'value="peanuts" checked', $html );
		$this->assertStringContainsString( 'without allergen information are left out', $html );
		$this->assertStringContainsString( 'Sodium', $html );
		$this->assertStringContainsString( '310 mg', $html );
		$this->assertStringContainsString( '4.5 g', $html );
		$node = rest_dishes_nutrition_schema( $salad );
		$this->assertSame( '310 mg', $node['sodiumContent'] );
		$this->assertStringNotContainsString( 'rest-dish-filter', rest_dishes_render( $menu ) );
	}

	public function test_open_now(): void {
		$v = $this->post( 'rest_venue', 'Bistro', array( 'hours' => 'Daily 12am-11:59pm' ) );
		$this->assertStringContainsString( 'Open now', do_shortcode( '[rest_open_now venue="' . $v . '"]' ) );
		$n = $this->post( 'rest_notice', 'Closed for a private event', array( 'from' => wp_date( 'Y-m-d' ), 'closed' => '1' ) );
		$this->assertStringContainsString( 'Closed', do_shortcode( '[rest_open_now venue="' . $v . '"]' ) );
		wp_delete_post( $n, true );
		$this->assertSame( '11 PM', rest_venues_clock( '23:00' ) );
		$this->assertSame( '9:30 AM', rest_venues_clock( '09:30' ) );
		$this->assertSame( '', do_shortcode( '[rest_open_now venue="' . $this->post( 'rest_venue', 'No hours' ) . '"]' ) );
	}

	public function test_widgets(): void {
		$v    = $this->post( 'rest_venue', 'Bistro', array( 'booking_embed' => 'https://www.opentable.com/widget/reservation/loader?rid=1', 'order_embed' => 'https://evil.example/order' ) );
		$book = do_shortcode( '[rest_reservation venue="' . $v . '"]' );
		$this->assertStringContainsString( '<iframe src="https://www.opentable.com/widget/reservation/loader?rid=1"', $book );
		$this->assertStringContainsString( 'sandbox=', $book );
		$this->assertStringNotContainsString( '<iframe', rest_ordering_buttons( $v ) );
	}

	public function test_team_faq_press(): void {
		$v = $this->post( 'rest_venue', 'Bistro' );
		$this->post( 'rest_person', 'Alex Rivera', array( 'role' => 'Executive Chef', 'venue' => (string) $v, 'awards' => "Best New Chef (2025)\n", 'instagram' => 'https://evil.example/x' ), array( 'post_excerpt' => 'Grew up cooking in San Antonio.' ) );
		$this->assertStringContainsString( 'Executive Chef', do_shortcode( '[rest_team]' ) );
		$node = rest_team_schema( get_post( rest_team_members()[0]->ID ) );
		$this->assertSame( array( 'Best New Chef (2025)' ), $node['award'] );
		$this->assertArrayNotHasKey( 'sameAs', $node );

		$this->post( 'rest_faq', 'Is there parking?', array( 'topic' => 'Parking' ), array( 'post_content' => 'Free lot behind the building.' ) );
		$this->post( 'rest_faq', 'Do you allow dogs?', array( 'topic' => 'Dogs and patio', 'venue' => (string) ( $v + 999 ) ), array( 'post_content' => 'On the patio.' ) );
		$html = do_shortcode( '[rest_faq venue="' . $v . '"]' );
		$this->assertStringContainsString( '<summary>Is there parking?</summary>', $html );
		$this->assertStringNotContainsString( 'dogs', $html );
		$faq = rest_faq_schema( rest_faq_items( $v ) );
		$this->assertSame( 'FAQPage', $faq['@type'] );
		$this->assertSame( 'Free lot behind the building.', $faq['mainEntity'][0]['acceptedAnswer']['text'] );

		$this->post( 'rest_press', 'Best patios in town', array( 'kind' => 'press', 'outlet' => 'City Weekly', 'date' => '2026-05-01' ) );
		$this->post( 'rest_press', 'Bib Gourmand', array( 'kind' => 'award', 'outlet' => 'Example Guide', 'date' => '2024-01-01' ) );
		$this->assertSame( array( 'Bib Gourmand', 'Best patios in town' ), array_map( 'get_the_title', rest_press_items() ) );
		$this->assertStringContainsString( 'City Weekly', do_shortcode( '[rest_press]' ) );
		$this->assertSame( array( 'Bib Gourmand (Example Guide)' ), rest_venues_schema( get_post( $v ) )['award'] );
	}
}
