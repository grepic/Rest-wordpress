<?php
use Grepic\Rest\Dishes\Allergens;
use Grepic\Rest\Ordering\Embed;
use Grepic\Rest\Seo\OpeningHours;
use PHPUnit\Framework\TestCase;

final class GuestToolsTest extends TestCase {

	private function when( string $when ): DateTimeImmutable {
		return new DateTimeImmutable( $when, new DateTimeZone( 'America/Chicago' ) );
	}

	public function test_open_now(): void {
		$hours = "Mon thru Thu 11am–10pm\nFri & Sat 11 AM - 1 AM\nSun 10am-3pm";
		// 2027-01-04 is a Monday.
		$s = OpeningHours::status( $hours, $this->when( '2027-01-04 12:00' ) );
		$this->assertTrue( $s['open'] );
		$this->assertSame( '22:00', $s['until'] );
		$s = OpeningHours::status( $hours, $this->when( '2027-01-04 09:30' ) );
		$this->assertFalse( $s['open'] );
		$this->assertSame( array( '11:00', 0 ), array( $s['next'], $s['in_days'] ) );
		$s = OpeningHours::status( $hours, $this->when( '2027-01-04 22:30' ) );
		$this->assertSame( array( '11:00', 1 ), array( $s['next'], $s['in_days'] ) );
		// Saturday 00:30 is still Friday night.
		$s = OpeningHours::status( $hours, $this->when( '2027-01-09 00:30' ) );
		$this->assertTrue( $s['open'] );
		$this->assertSame( '01:00', $s['until'] );
		// Holiday: closed today.
		$s = OpeningHours::status( $hours, $this->when( '2027-01-04 12:00' ), array( 'closed' => true ) );
		$this->assertFalse( $s['open'] );
		$this->assertSame( 1, $s['in_days'] );
		// Holiday hours.
		$s = OpeningHours::status( $hours, $this->when( '2027-01-04 16:00' ), array( 'opens' => '10:00', 'closes' => '15:00' ) );
		$this->assertFalse( $s['open'] );
		$this->assertFalse( OpeningHours::status( 'Call us', $this->when( '2027-01-04 12:00' ) )['known'] );
	}

	public function test_menu_filter(): void {
		$this->assertTrue( Allergens::fits( 'milk, wheat', 'vegetarian', array( 'peanuts' ), array( 'vegetarian' ) ) );
		$this->assertFalse( Allergens::fits( 'milk, wheat', 'vegetarian', array( 'milk' ), array() ) );
		$this->assertFalse( Allergens::fits( 'Dairy', '', array( 'milk' ), array() ) );
		$this->assertFalse( Allergens::fits( '', 'vegan', array( 'peanuts' ), array() ), 'no allergen information is not safe' );
		$this->assertTrue( Allergens::fits( 'none', 'vegan, gluten-free', array( 'peanuts', 'wheat' ), array( 'vegan', 'gluten_free' ) ) );
		$this->assertFalse( Allergens::fits( 'none', 'vegan', array(), array( 'gluten_free' ) ) );
		$this->assertTrue( Allergens::fits( '', '', array( 'unknown' ), array( 'nonsense' ) ) );
	}

	public function test_embeds_only_known_services(): void {
		$this->assertSame( 'OpenTable', Embed::service( 'https://www.opentable.com/widget/reservation/loader?rid=1' ) );
		$this->assertSame( 'Resy', Embed::service( 'https://widgets.resy.com/#/venues/1' ) );
		$this->assertSame( 'Toast', Embed::service( 'https://order.toasttab.com/online/x' ) );
		foreach ( array( 'http://resy.com/', 'https://evil.com/?resy.com', 'https://resy.com.evil.com/', 'https://user@resy.com/', 'https://resy.com:8443/', 'javascript:alert(1)', 'https://a b.resy.com', '' ) as $bad ) {
			$this->assertSame( '', Embed::service( $bad ), $bad );
		}
	}
}
