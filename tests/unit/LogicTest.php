<?php
/**
 * Unit tests for the plugin's pure logic (inc/logic.php).
 *
 * @package Rashel_Hanukkah
 */

declare( strict_types = 1 );

use PHPUnit\Framework\TestCase;

/**
 * Prices, the countdown, marked-up copy, CSV cells, the Turnstile answer,
 * secret sealing and webhook signatures.
 */
final class LogicTest extends TestCase {

	/**
	 * Phone numbers are reduced to digits, with the plus kept only on request.
	 */
	public function test_phone_digits(): void {
		$this->assertSame( '0549420423', rsh_phone_digits( '054-9420423' ) );
		$this->assertSame( '0549420423', rsh_phone_digits( '054-9420423', true ) );
		$this->assertSame( '+972549420423', rsh_phone_digits( '+972 54 942 0423', true ) );
		$this->assertSame( '972549420423', rsh_phone_digits( '+972 54 942 0423' ) );
		$this->assertSame( '', rsh_phone_digits( 'javascript:alert()' ) );
	}

	/**
	 * A phone number needs nine to fifteen digits.
	 *
	 * @dataProvider phones
	 *
	 * @param string $phone Phone as typed.
	 * @param bool   $valid Expected verdict.
	 */
	public function test_phone_valid( string $phone, bool $valid ): void {
		$this->assertSame( $valid, rsh_phone_valid( $phone ) );
	}

	/**
	 * Phones for test_phone_valid().
	 *
	 * @return array<string, array{0:string, 1:bool}>
	 */
	public static function phones(): array {
		return array(
			'mobile'          => array( '054-9420423', true ),
			'landline'        => array( '03-1234567', true ),
			'international'   => array( '+972 54 942 0423', true ),
			'too short'       => array( '12345678', false ),
			'too long'        => array( '1234567890123456', false ),
			'letters only'    => array( 'call me', false ),
			'empty'           => array( '', false ),
			'script, 9 chars' => array( '<script>', false ),
		);
	}

	/**
	 * Prices print the way the design does.
	 */
	public function test_format_price(): void {
		$this->assertSame( '480 ₪', rsh_format_price( 480 ) );
		$this->assertSame( '2,160 ₪', rsh_format_price( 2160 ) );
		$this->assertSame( '0 ₪', rsh_format_price( -5 ) );
	}

	/**
	 * The original price is the stored one, or the sale price scaled by the discount.
	 */
	public function test_original_price(): void {
		$this->assertSame( 960, rsh_original_price( 480, 0, 50 ) );
		$this->assertSame( 1392, rsh_original_price( 696, 0, 50 ) );
		$this->assertSame( 1000, rsh_original_price( 480, 1000, 50 ) );
		$this->assertSame( 640, rsh_original_price( 480, 0, 25 ) );
		// A stored original that is not above the sale price is ignored.
		$this->assertSame( 960, rsh_original_price( 480, 400, 50 ) );
		// A discount outside 1 to 99 is clamped, never a division by zero.
		$this->assertSame( 48000, rsh_original_price( 480, 0, 100 ) );
		$this->assertSame( 485, rsh_original_price( 480, 0, 0 ) );
	}

	/**
	 * Asterisks wrap the highlighted words; everything else is plain text.
	 */
	public function test_parse_marked_line(): void {
		$this->assertSame(
			array(
				array(
					'text' => 'אוהבת את עולם ',
					'mark' => false,
				),
				array(
					'text' => 'הקולינריה והעיצוב',
					'mark' => true,
				),
			),
			rsh_parse_marked_line( 'אוהבת את עולם *הקולינריה והעיצוב*' )
		);

		$this->assertSame(
			array(
				array(
					'text' => 'בלי סימון',
					'mark' => false,
				),
			),
			rsh_parse_marked_line( 'בלי סימון' )
		);

		// An unmatched asterisk stays as text, and markup is never interpreted.
		$this->assertSame(
			array(
				array(
					'text' => '2 * 3 <b>',
					'mark' => false,
				),
			),
			rsh_parse_marked_line( '2 * 3 <b>' )
		);
	}

	/**
	 * Each text line becomes one visual line; blank lines are dropped.
	 */
	public function test_parse_marked_text(): void {
		$lines = rsh_parse_marked_text( "רוצה ללמוד *תחום אחד לעומק,*\r\n\r\n  בצורה יסודית ומקצועית,  \n" );

		$this->assertCount( 2, $lines );
		$this->assertTrue( $lines[0][1]['mark'] );
		$this->assertSame( 'בצורה יסודית ומקצועית,', $lines[1][0]['text'] );
		$this->assertSame( array(), rsh_parse_marked_text( "  \n " ) );
	}

	/**
	 * A site in a subdirectory does not get that directory twice.
	 */
	public function test_request_url(): void {
		$this->assertSame( 'https://example.test/campaign/hanukkah/', rsh_request_url( 'https://example.test/campaign', '/campaign/hanukkah/' ) );
		$this->assertSame( 'https://example.test/campaign/', rsh_request_url( 'https://example.test/campaign/', '/campaign/' ) );
		$this->assertSame( 'https://example.test/', rsh_request_url( 'https://example.test', '/' ) );
		$this->assertSame( 'https://example.test/', rsh_request_url( 'https://example.test', '' ) );
		$this->assertSame( 'http://127.0.0.1:8089/landing/', rsh_request_url( 'http://127.0.0.1:8089', '/landing/' ) );
		// A path can never move the address to another host.
		$this->assertSame( 'https://example.test/evil.test/x', rsh_request_url( 'https://example.test', '//evil.test/x' ) );
		$this->assertSame( '', rsh_request_url( 'not a url', '/' ) );
	}

	/**
	 * Only a dotted public DNS name passes as a webhook host.
	 *
	 * @dataProvider hosts
	 *
	 * @param string $host     Hostname.
	 * @param bool   $expected Expected verdict.
	 */
	public function test_public_host( string $host, bool $expected ): void {
		$this->assertSame( $expected, rsh_public_host( $host ) );
	}

	/**
	 * Hosts for test_public_host().
	 *
	 * @return array<string, array{0:string, 1:bool}>
	 */
	public static function hosts(): array {
		return array(
			'domain'          => array( 'crm.example.co.il', true ),
			'upper case'      => array( 'CRM.Example.com', true ),
			'ipv4'            => array( '127.0.0.1', false ),
			'private ipv4'    => array( '10.0.0.5', false ),
			'metadata ipv4'   => array( '169.254.169.254', false ),
			'ipv6'            => array( '[::1]', false ),
			'localhost'       => array( 'localhost', false ),
			'sub.localhost'   => array( 'app.localhost', false ),
			'mdns'            => array( 'printer.local', false ),
			'internal'        => array( 'db.internal', false ),
			'single label'    => array( 'intranet', false ),
			'empty'           => array( '', false ),
			'trailing hyphen' => array( 'bad-.example.com', false ),
			'with path'       => array( 'example.com/x', false ),
		);
	}

	/**
	 * A syllabus is one item per line; the last pipe separates title and text.
	 */
	public function test_parse_syllabus(): void {
		$items = rsh_parse_syllabus( "מאפים | נלמד להכין\r\n\r\nשיעור 2 | בר בסיסי | תלמדי לייצר קומפוזיציה\n* בונוס | עיצוב מיני בר | נלמד לעצב\nכותרת בלבד\n | רק תיאור" );

		$this->assertCount( 4, $items );
		$this->assertSame(
			array(
				'number' => '01',
				'title'  => 'מאפים',
				'text'   => 'נלמד להכין',
				'bonus'  => false,
			),
			$items[0]
		);
		// A title may contain a pipe: the text starts after the last one.
		$this->assertSame( 'שיעור 2 | בר בסיסי', $items[1]['title'] );
		$this->assertSame( 'תלמדי לייצר קומפוזיציה', $items[1]['text'] );
		// A bonus is marked with an asterisk and shares the running number.
		$this->assertTrue( $items[2]['bonus'] );
		$this->assertSame( 'בונוס | עיצוב מיני בר', $items[2]['title'] );
		$this->assertSame( '03', $items[2]['number'] );
		// A line without a pipe is a title with no text; a line without a title is dropped.
		$this->assertSame( 'כותרת בלבד', $items[3]['title'] );
		$this->assertSame( '', $items[3]['text'] );
		$this->assertSame( array(), rsh_parse_syllabus( " \n " ) );
	}

	/**
	 * Ring text is placed character by character, with digit runs reversed.
	 */
	public function test_ring_chars(): void {
		$this->assertSame(
			array( 'מ', 'ב', 'צ', 'ע', ' ', 'ח', 'נ', 'ו', 'כ', 'ה', ' ', '✦', ' ', '%', '0', '5', ' ', 'ה', 'נ', 'ח', 'ה', ' ', '✦', ' ' ),
			rsh_ring_chars( 'מבצע חנוכה ✦ 50% הנחה ✦ ' )
		);
		$this->assertSame( array( 'א', ' ', '5', '2' ), rsh_ring_chars( 'א 25' ) );
		$this->assertSame( array(), rsh_ring_chars( '' ) );
	}

	/**
	 * Every course accent has a shade on which small white text reaches 4.5:1.
	 */
	public function test_course_color(): void {
		$luminance = static function ( string $hex ): float {
			$channels = array_map(
				static function ( string $pair ): float {
					$value = hexdec( $pair ) / 255;

					return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
				},
				str_split( ltrim( $hex, '#' ), 2 )
			);

			return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
		};

		$this->assertSame( '#667a65', rsh_course_color( 0 )['base'] );
		$this->assertSame( '#4f8fa3', rsh_course_color( 3 )['base'] );
		$this->assertSame( rsh_course_color( 0 ), rsh_course_color( 6 ) );
		$this->assertSame( rsh_course_color( 0 ), rsh_course_color( 11 ) );
		$this->assertSame( 'olive', rsh_course_color( -4 )['name'] );

		for ( $index = 0; $index < 11; $index++ ) {
			$color = rsh_course_color( $index );

			$this->assertGreaterThanOrEqual( 4.5, 1.05 / ( $luminance( $color['strong'] ) + 0.05 ), $color['name'] . ': small white text on the strong shade' );
			$this->assertGreaterThanOrEqual( 3.0, 1.05 / ( $luminance( $color['base'] ) + 0.05 ), $color['name'] . ': large white text on the design shade' );
		}
	}

	/**
	 * The countdown splits the time left and stops at zero.
	 */
	public function test_countdown_parts(): void {
		$now = 1_000_000;

		$this->assertSame(
			array(
				'days'    => '20',
				'hours'   => '14',
				'minutes' => '52',
				'seconds' => '07',
			),
			rsh_countdown_parts( $now + 20 * 86400 + 14 * 3600 + 52 * 60 + 7, $now )
		);

		$zero = array(
			'days'    => '00',
			'hours'   => '00',
			'minutes' => '00',
			'seconds' => '00',
		);

		$this->assertSame( $zero, rsh_countdown_parts( $now, $now ) );
		$this->assertSame( $zero, rsh_countdown_parts( $now - 500, $now ) );
		$this->assertSame( '123', rsh_countdown_parts( $now + 123 * 86400, $now )['days'] );
	}

	/**
	 * Cells a spreadsheet would run as a formula are defused.
	 *
	 * @dataProvider cells
	 *
	 * @param string $cell     Cell.
	 * @param string $expected Defused cell.
	 */
	public function test_csv_cell( string $cell, string $expected ): void {
		$this->assertSame( $expected, rsh_csv_cell( $cell ) );
	}

	/**
	 * Cells for test_csv_cell().
	 *
	 * @return array<string, array{0:string, 1:string}>
	 */
	public static function cells(): array {
		return array(
			'formula'  => array( '=HYPERLINK("http://evil.test")', "'=HYPERLINK(\"http://evil.test\")" ),
			'plus'     => array( '+972549420423', "'+972549420423" ),
			'minus'    => array( '-1+1', "'-1+1" ),
			'at'       => array( '@SUM(A1)', "'@SUM(A1)" ),
			'tab'      => array( "\t=1", "'\t=1" ),
			'plain'    => array( 'רחל כהן', 'רחל כהן' ),
			'phone'    => array( '054-9420423', '054-9420423' ),
			'empty'    => array( '', '' ),
			'mid sign' => array( 'a=b', 'a=b' ),
		);
	}

	/**
	 * The campaign source keeps letters, digits and separators only.
	 */
	public function test_webhook_payload(): void {
		$fields = array(
			'id'    => 7,
			'name'  => 'דנה כהן',
			'phone' => '054-1234567',
			'utm'   => 'facebook / cpc / חנוכה & more',
		);

		$form = rsh_webhook_payload( $fields, 'form' );
		$this->assertSame( 'application/x-www-form-urlencoded; charset=utf-8', $form['type'] );
		parse_str( $form['body'], $parsed );
		$this->assertSame(
			array(
				'id'    => '7',
				'name'  => 'דנה כהן',
				'phone' => '054-1234567',
				'utm'   => 'facebook / cpc / חנוכה & more',
			),
			$parsed
		);
		$this->assertStringNotContainsString( '{', $form['body'] );

		$json = rsh_webhook_payload( $fields, 'json' );
		$this->assertSame( 'application/json; charset=utf-8', $json['type'] );
		$this->assertSame( $fields, json_decode( $json['body'], true ) );

		$this->assertSame( $form, rsh_webhook_payload( $fields, 'anything else' ) );
	}

	/**
	 * A stored campaign source splits back into its three parts.
	 */
	public function test_split_utm(): void {
		$this->assertSame(
			array(
				'source'   => 'facebook',
				'medium'   => 'cpc',
				'campaign' => 'hanukkah-2026',
			),
			rsh_split_utm( 'facebook / cpc / hanukkah-2026' )
		);
		$this->assertSame(
			array(
				'source'   => 'instagram',
				'medium'   => '',
				'campaign' => '',
			),
			rsh_split_utm( 'instagram /  / ' )
		);
		$this->assertSame(
			array(
				'source'   => '',
				'medium'   => '',
				'campaign' => 'חנוכה / מבצע',
			),
			rsh_split_utm( ' /  / חנוכה / מבצע' )
		);
		$this->assertSame(
			array(
				'source'   => '',
				'medium'   => '',
				'campaign' => '',
			),
			rsh_split_utm( '' )
		);
	}

	/**
	 * A campaign source is kept as plain words: no markup, no control characters.
	 */
	public function test_clean_utm(): void {
		$this->assertSame( 'facebook / cpc / hanukkah-2026', rsh_clean_utm( 'facebook / cpc / hanukkah-2026' ) );
		$this->assertSame( 'scriptalert1/script', rsh_clean_utm( '<script>alert(1)</script>' ) );
		$this->assertSame( 'פייסבוק', rsh_clean_utm( '  פייסבוק  ' ) );
		$this->assertSame( 200, mb_strlen( rsh_clean_utm( str_repeat( 'a', 500 ) ) ) );
	}

	/**
	 * The page builder, its add-ons, the Astra theme's add-ons and accessibility
	 * toolbars stay out of the landing page until the administrator decides
	 * otherwise; other plugins stay in.
	 */
	public function test_blocked_by_default(): void {
		foreach ( array( 'elementor', 'elementor-pro', 'header-footer-elementor', 'essential-addons-for-elementor-lite', 'astra-addon', 'astra-sites', 'pojo-accessibility', 'wp-accessibility', 'userway-accessibility-widget', 'nagishli', 'a11y-toolbar' ) as $slug ) {
			$this->assertTrue( rsh_blocked_by_default( $slug ), $slug );
		}

		foreach ( array( 'woocommerce', 'litespeed-cache', 'google-site-kit', 'complianz-gdpr', 'castra-forms' ) as $slug ) {
			$this->assertFalse( rsh_blocked_by_default( $slug ), $slug );
		}
	}

	/**
	 * A path is blocked only when it lies inside one of the folders: a folder
	 * whose name merely starts the same is a different folder.
	 */
	public function test_path_blocked(): void {
		$dirs = array( '/site/wp-content/themes/host/', '/site/wp-content/plugins/elementor/' );

		$this->assertTrue( rsh_path_blocked( '/site/wp-content/themes/host/functions.php', $dirs ) );
		$this->assertTrue( rsh_path_blocked( '/site/wp-content/plugins/elementor/includes/frontend.php', $dirs ) );
		$this->assertFalse( rsh_path_blocked( '/site/wp-content/plugins/elementor-pro/plugin.php', $dirs ) );
		$this->assertFalse( rsh_path_blocked( '/site/wp-content/themes/host-child/style.css', $dirs ) );
		$this->assertFalse( rsh_path_blocked( '/site/wp-includes/default-filters.php', $dirs ) );
		$this->assertFalse( rsh_path_blocked( '', $dirs ) );
		$this->assertFalse( rsh_path_blocked( '/anything', array( '' ) ) );
	}

	/**
	 * A sealed secret opens only with the same key and for the same field.
	 */
	public function test_seal_round_trip(): void {
		$key    = random_bytes( 32 );
		$sealed = rsh_seal( 'secret-value', $key, 'turnstile_secret' );

		$this->assertNotSame( '', $sealed );
		$this->assertStringNotContainsString( 'secret-value', $sealed );
		$this->assertSame( 'secret-value', rsh_unseal( $sealed, $key, 'turnstile_secret' ) );
		// Sealing twice never gives the same text (a fresh nonce each time).
		$this->assertNotSame( $sealed, rsh_seal( 'secret-value', $key, 'turnstile_secret' ) );
	}

	/**
	 * Anything wrong with the key, the field or the text opens to nothing.
	 */
	public function test_unseal_refuses(): void {
		$key    = random_bytes( 32 );
		$sealed = rsh_seal( 'secret-value', $key, 'turnstile_secret' );

		$this->assertSame( '', rsh_unseal( $sealed, random_bytes( 32 ), 'turnstile_secret' ) );
		$this->assertSame( '', rsh_unseal( $sealed, $key, 'webhook_secret' ) );
		$this->assertSame( '', rsh_unseal( $sealed, 'short', 'turnstile_secret' ) );
		$this->assertSame( '', rsh_unseal( 'not base64 !!', $key, 'turnstile_secret' ) );
		$this->assertSame( '', rsh_unseal( '', $key, 'turnstile_secret' ) );
		$this->assertSame( '', rsh_unseal( substr( $sealed, 0, -4 ) . 'AAAA', $key, 'turnstile_secret' ) );
		$this->assertSame( '', rsh_seal( '', $key, 'turnstile_secret' ) );
		$this->assertSame( '', rsh_seal( 'secret-value', 'short', 'turnstile_secret' ) );
	}

	/**
	 * The webhook signature is an HMAC over the timestamp and the body.
	 */
	public function test_sign_payload(): void {
		$signature = rsh_sign_payload( '{"id":1}', 1700000000, 'shared' );

		$this->assertSame( 't=1700000000,v1=' . hash_hmac( 'sha256', '1700000000.{"id":1}', 'shared' ), $signature );
		$this->assertNotSame( $signature, rsh_sign_payload( '{"id":2}', 1700000000, 'shared' ) );
		$this->assertNotSame( $signature, rsh_sign_payload( '{"id":1}', 1700000001, 'shared' ) );
		$this->assertNotSame( $signature, rsh_sign_payload( '{"id":1}', 1700000000, 'other' ) );
	}
}
