<?php
use Grepic\Rest\Dishes\Allergens;
use Grepic\Rest\Reviews\Reviews;
use Grepic\Rest\Seo\OpeningHours;
use Grepic\RestCore\Market;
use PHPUnit\Framework\TestCase;

final class UsMarketTest extends TestCase {

	public function test_us_allergens(): void {
		$this->assertSame( array( 'milk', 'egg', 'tree_nuts', 'wheat', 'sesame' ), Allergens::us( 'Wheat, dairy; eggs and tree nuts / sesame, celery' ) );
		$this->assertSame( array( 'shellfish', 'soy' ), Allergens::us( 'Crustaceans, soybeans' ) );
		$this->assertSame( 'Crustacean shellfish', Allergens::us_label( 'shellfish' ) );
		$this->assertSame( 'Ajonjolí', Allergens::us_label( 'sesame', 1 ) );
		$this->assertSame( array( 'dairy_free', 'nut_free', 'halal', 'kosher' ), Allergens::diets( 'Kosher, halal, nut-free, dairy free' ) );
		$this->assertSame( 'KosherDiet', Allergens::DIETS['kosher'][2] );
	}

	public function test_us_opening_hours(): void {
		$s = OpeningHours::parse( "Mon thru Thu 11am–10pm\nFri & Sat 11 AM - midnight\nWeekends 10:30 a.m. to 3 p.m.\nSun closed\nDaily 7a-noon" );
		$this->assertCount( 4, $s );
		$this->assertSame( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ), $s[0]['dayOfWeek'] );
		$this->assertSame( array( '11:00', '22:00' ), array( $s[0]['opens'], $s[0]['closes'] ) );
		$this->assertSame( array( 'Friday', 'Saturday' ), $s[1]['dayOfWeek'] );
		$this->assertSame( '00:00', $s[1]['closes'] );
		$this->assertSame( array( 'Saturday', 'Sunday' ), $s[2]['dayOfWeek'] );
		$this->assertSame( array( '10:30', '15:00' ), array( $s[2]['opens'], $s[2]['closes'] ) );
		$this->assertSame( array( '07:00', '12:00' ), array( $s[3]['opens'], $s[3]['closes'] ) );
		$this->assertSame( array(), OpeningHours::parse( 'Mon 13pm-2pm' ) );
	}

	public function test_market_and_prices(): void {
		$this->assertSame( 'USD', Market::get( 'us' )['currency'] );
		$this->assertSame( 'us', Market::get( 'nowhere' )['allergens'] );
		$this->assertSame( 'CZK', Market::get( 'cz' )['currency'] );
		$this->assertSame( '18.00', Market::price_number( '$18' ) );
		$this->assertSame( '1290.00', Market::price_number( '$1,290' ) );
		$this->assertSame( '12.50', Market::price_number( '12,50 €' ) );
		$this->assertSame( '', Market::price_number( 'Market price' ) );
	}

	public function test_review_links_only_to_the_platform(): void {
		$links = Reviews::links(
			array(
				'review_google'      => 'https://g.page/r/abc/review',
				'review_yelp'        => 'https://www.yelp.com/biz/bistro',
				'review_tripadvisor' => 'https://evil.example/tripadvisor.com',
				'review_opentable'   => 'http://www.opentable.com/r/x',
			)
		);
		$this->assertSame( array( 'Google', 'Yelp' ), array_column( $links, 'name' ) );
	}
}
