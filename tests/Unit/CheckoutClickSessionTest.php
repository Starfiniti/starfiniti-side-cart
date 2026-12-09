<?php
/**
 * A checkout click must leave the WooCommerce session untouched.
 *
 * @package StarfinitiCart
 */

declare(strict_types=1);

namespace Starfiniti\Cart\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Starfiniti\Cart\Analytics\Recorder;
use Starfiniti\Cart\Analytics\Repository;

/**
 * The browser already loads the checkout while the click is recorded, and the WooCommerce
 * checkout refuses a session that changed in the meantime ("Your cart changed during checkout").
 */
final class CheckoutClickSessionTest extends TestCase {

	/**
	 * Previous wpdb global.
	 *
	 * @var mixed
	 */
	private mixed $previous_wpdb;

	/** Install a database double. */
	protected function setUp(): void {
		$this->previous_wpdb = $GLOBALS['wpdb'] ?? null;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Isolated analytics unit test.
		$GLOBALS['wpdb'] = $this->database();
	}

	/** Restore the previous database global. */
	protected function tearDown(): void {
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Isolated analytics unit test.
		$GLOBALS['wpdb'] = $this->previous_wpdb;
	}

	/** Reading the identifier gives the same value as storing it, without a write. */
	public function test_identifier_can_be_read_without_writing(): void {
		$session                                     = $this->session();
		$GLOBALS['sfcart_test_woocommerce']->session = $session;

		$read = Recorder::session_identifier( false );
		self::assertMatchesRegularExpression( '/^[a-f0-9]{16}$/', $read );
		self::assertSame( 0, $session->writes );

		self::assertSame( $read, Recorder::session_identifier() );
		self::assertSame( 1, $session->writes );
	}

	/** The checkout click is recorded, the session is not written. */
	public function test_checkout_click_does_not_write_the_session(): void {
		$session                                     = $this->session();
		$GLOBALS['sfcart_test_woocommerce']->session = $session;

		Recorder::record_cart_event( 'checkout_click', 'click-1', 'non_empty' );

		self::assertSame( 0, $session->writes );
		self::assertNotEmpty( $GLOBALS['wpdb']->queries );
	}

	/** Other drawer events still remember the identifier. */
	public function test_other_events_still_remember_the_identifier(): void {
		$session                                     = $this->session();
		$GLOBALS['sfcart_test_woocommerce']->session = $session;

		Recorder::record_cart_event( 'cart_open', 'open-1', 'non_empty' );

		self::assertSame( 1, $session->writes );
	}

	/** A recorded click is found by session and type. */
	public function test_recorded_click_is_found(): void {
		$GLOBALS['wpdb']->found = '7';
		self::assertTrue( Repository::has_conversion( 'abcdef0123456789', 'checkout_click' ) );

		$GLOBALS['wpdb']->found = null;
		self::assertFalse( Repository::has_conversion( 'abcdef0123456789', 'checkout_click' ) );
		self::assertFalse( Repository::has_conversion( '', 'checkout_click' ) );
	}

	/** Return a WooCommerce session double that counts writes. */
	private function session(): object {
		return new class() {
			/**
			 * Number of writes.
			 *
			 * @var int
			 */
			public int $writes = 0;

			/**
			 * Stored values.
			 *
			 * @var array<string, mixed>
			 */
			private array $values = array();

			/**
			 * Read one stored value.
			 *
			 * @param string $key      Storage key.
			 * @param mixed  $fallback Fallback value.
			 */
			public function get( string $key, mixed $fallback = null ): mixed {
				return $this->values[ $key ] ?? $fallback;
			}

			/**
			 * Store one value.
			 *
			 * @param string $key   Storage key.
			 * @param mixed  $value Stored value.
			 */
			public function set( string $key, mixed $value ): void {
				++$this->writes;
				$this->values[ $key ] = $value;
			}

			/** Return the guest customer identifier. */
			public function get_customer_id(): string {
				return 't_0123456789abcdef0123456789abcd';
			}
		};
	}

	/** Return a database double that accepts every write. */
	private function database(): object {
		return new class() {
			/**
			 * Table prefix.
			 *
			 * @var string
			 */
			public string $prefix = 'wp_';

			/**
			 * Last insert identifier.
			 *
			 * @var int
			 */
			public int $insert_id = 1;

			/**
			 * Value returned by lookups.
			 *
			 * @var string|null
			 */
			public ?string $found = null;

			/**
			 * Executed queries.
			 *
			 * @var array<int, string>
			 */
			public array $queries = array();

			/**
			 * Return the query with its values.
			 *
			 * @param string $query Query.
			 * @param mixed  ...$values Values.
			 */
			public function prepare( string $query, mixed ...$values ): string {
				return $query . ' ' . wp_json_encode( $values );
			}

			/**
			 * Run one query.
			 *
			 * @param string $query Query.
			 */
			public function query( string $query ): int {
				$this->queries[] = $query;
				return 1;
			}

			/**
			 * Return one value.
			 *
			 * @param string $query Query.
			 */
			public function get_var( string $query ): ?string {
				$this->queries[] = $query;
				return $this->found;
			}
		};
	}
}
