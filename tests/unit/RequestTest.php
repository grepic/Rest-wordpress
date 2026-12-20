<?php
use Grepic\Rest\Reservations\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase {

	private const NOW   = 1800000000;
	private const TODAY = '2027-01-15';

	private function valid( array $over = array() ): array {
		return array_merge(
			array(
				'type'    => 'table',
				'name'    => '  Jana   Nováková ',
				'email'   => 'jana@example.cz',
				'phone'   => '+420 777 123 456',
				'date'    => '2027-01-20',
				'time'    => '19:30',
				'people'  => '4',
				'consent' => '1',
				'started' => (string) ( self::NOW - 30 ),
			),
			$over
		);
	}

	public function test_valid_table_reservation(): void {
		$r = Request::validate( $this->valid(), self::NOW, self::TODAY );
		$this->assertSame( array(), $r['errors'] );
		$this->assertFalse( $r['spam'] );
		$this->assertSame( 'Jana Nováková', $r['data']['name'] );
	}

	public function test_errors_name_each_problem(): void {
		$r = Request::validate( $this->valid( array( 'name' => '', 'email' => 'x', 'date' => '2027-01-10', 'time' => '25:00', 'people' => '0', 'consent' => '', 'phone' => 'call me' ) ), self::NOW, self::TODAY );
		$this->assertSame(
			array( 'name' => 'name_required', 'email' => 'email_invalid', 'phone' => 'phone_invalid', 'date' => 'date_past', 'time' => 'time_invalid', 'people' => 'people_invalid', 'consent' => 'consent_required' ),
			$r['errors']
		);
		$this->assertSame( 'date_invalid', Request::validate( $this->valid( array( 'date' => '2027-02-30' ) ), self::NOW, self::TODAY )['errors']['date'] );
	}

	public function test_voucher_needs_no_date_or_time(): void {
		$r = Request::validate( $this->valid( array( 'type' => 'voucher', 'date' => '', 'time' => '', 'people' => '' ) ), self::NOW, self::TODAY );
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame( 'table', Request::validate( $this->valid( array( 'type' => 'evil' ) ), self::NOW, self::TODAY )['data']['type'] );
	}

	public function test_spam_traps(): void {
		$this->assertTrue( Request::validate( $this->valid( array( 'website' => 'http://spam' ) ), self::NOW, self::TODAY )['spam'] );
		$this->assertTrue( Request::validate( $this->valid( array( 'started' => (string) ( self::NOW - 1 ) ) ), self::NOW, self::TODAY )['spam'] );
	}
}
