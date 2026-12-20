<?php
use Grepic\RestCore\Sanitizer;
use Grepic\RestCore\Profiles;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase {

	public function test_sanitizer_dates_and_numbers(): void {
		$this->assertSame( '2027-01-06', Sanitizer::clean( '2027-01-06', array( 'type' => 'date' ) ) );
		$this->assertSame( '', Sanitizer::clean( '2027-02-30', array( 'type' => 'date' ) ) );
		$this->assertSame( '2027-01-06T13:00', Sanitizer::clean( '2027-01-06 13:00:00', array( 'type' => 'datetime' ) ) );
		$this->assertSame( '', Sanitizer::clean( 'tomorrow', array( 'type' => 'datetime' ) ) );
		$this->assertSame( '34.36', Sanitizer::clean( '34.36', array( 'type' => 'number' ) ) );
		$this->assertSame( '', Sanitizer::clean( '12abc', array( 'type' => 'number' ) ) );
		$this->assertSame( '1', Sanitizer::clean( 'on', array( 'type' => 'checkbox' ) ) );
		$this->assertSame( 'open', Sanitizer::clean( 'open', array( 'type' => 'select', 'options' => array( 'open' => 'Open' ) ) ) );
		$this->assertSame( '', Sanitizer::clean( 'hacked', array( 'type' => 'select', 'options' => array( 'open' => 'Open' ) ) ) );
		$this->assertSame( '', Sanitizer::clean( 'javascript:alert(1)', array( 'type' => 'url' ) ) );
		$this->assertSame( '', Sanitizer::clean( array( 'x' ), array( 'type' => 'text' ) ) );
	}

	public function test_profile_parse_rejects_bad_input(): void {
		$this->assertNull( Profiles::parse( '{"name":"no id"}' ) );
		$this->assertNull( Profiles::parse( '{"id":"Bad Id"}' ) );
		$p = Profiles::parse( '{"id":"x","features":["rest-menus","rest-core","evil","rest-menus"]}' );
		$this->assertSame( array( 'rest-menus' ), $p['features'] );
	}

	public function test_profile_plan(): void {
		$features = array(
			'rest-security' => array( 'active' => false, 'required' => true ),
			'rest-menus'          => array( 'active' => false, 'required' => false ),
			'rest-apartments'          => array( 'active' => true, 'required' => false ),
			'rest-vouchers'        => array( 'active' => true, 'required' => false ),
		);
		$plan     = Profiles::plan( array( 'features' => array( 'rest-menus', 'rest-vouchers', 'rest-catering' ) ), $features );
		$this->assertEqualsCanonicalizing( array( 'rest-menus', 'rest-security' ), $plan['enable'] );
		$this->assertSame( array( 'rest-apartments' ), $plan['disable'] );
		$this->assertSame( array( 'rest-catering' ), $plan['missing'] );
		$keep = Profiles::plan( array( 'features' => array( 'rest-menus' ) ), $features, false );
		$this->assertSame( array(), $keep['disable'] );
	}

	public function test_all_shipped_profiles_are_valid(): void {
		$files = glob( dirname( __DIR__, 2 ) . '/wp-content/plugins/rest-core/profiles/*.json' );
		$this->assertNotEmpty( $files );
		$plugins = array_map( 'basename', glob( dirname( __DIR__, 2 ) . '/wp-content/plugins/rest-*', GLOB_ONLYDIR ) );
		foreach ( $files as $file ) {
			$p = Profiles::parse( file_get_contents( $file ) );
			$this->assertNotNull( $p, basename( $file ) );
			$this->assertSame( basename( $file, '.json' ), $p['id'] );
			foreach ( $p['features'] as $slug ) {
				$this->assertContains( $slug, $plugins, "$slug in " . basename( $file ) . ' is not an installed feature' );
			}
		}
	}
}
