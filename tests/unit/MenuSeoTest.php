<?php
use Grepic\Rest\Dishes\Allergens;
use Grepic\Rest\Seo\OpeningHours;
use PHPUnit\Framework\TestCase;

final class MenuSeoTest extends TestCase {

	public function test_allergens(): void {
		$this->assertSame( array( 1, 3, 7 ), Allergens::parse( '7, 1a; 3, 3, 99' ) );
		$this->assertSame( array(), Allergens::parse( '' ) );
		$this->assertSame( 'Mléko', Allergens::label( 7 ) );
		$this->assertSame( 'Milk', Allergens::label( 7, 1 ) );
		$this->assertSame( array( 'vegan', 'gluten_free' ), Allergens::diets( 'Vegan, gluten-free, hot' ) );
	}

	public function test_opening_hours(): void {
		$s = OpeningHours::parse( "Po–Pá 11:00–23:00\nSo, Ne 12–22\nÚt zavřeno\nDenně 8:00–19:00\nFr-Mon 18:00-02:00\nnonsense" );
		$this->assertCount( 4, $s );
		$this->assertSame( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), $s[0]['dayOfWeek'] );
		$this->assertSame( array( '11:00', '23:00' ), array( $s[0]['opens'], $s[0]['closes'] ) );
		$this->assertSame( array( 'Saturday', 'Sunday' ), $s[1]['dayOfWeek'] );
		$this->assertSame( '12:00', $s[1]['opens'] );
		$this->assertCount( 7, $s[2]['dayOfWeek'] );
		$this->assertSame( array( 'Friday', 'Saturday', 'Sunday', 'Monday' ), $s[3]['dayOfWeek'] );
		$this->assertSame( '02:00', $s[3]['closes'] );
		$schema = OpeningHours::schema( 'Mon 9-17' );
		$this->assertSame( 'https://schema.org/Monday', $schema[0]['dayOfWeek'][0] );
	}
}
