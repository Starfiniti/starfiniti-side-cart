<?php
/**
 * Minimal WooCommerce test doubles used by isolated PHPUnit tests.
 *
 * @package StarfinitiCart
 */

if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product {
		public bool $sold_individually = false;
		private int $id = 0;
		/** @var list<int> */
		private array $upsell_ids = array();
		/** @var list<int> */
		private array $cross_sell_ids = array();

		public function __construct( int $id = 0 ) {
			$this->id = $id;
		}

		public function get_id(): int {
			return $this->id;
		}

		public function is_sold_individually(): bool {
			return $this->sold_individually;
		}

		/** @return list<int> */
		public function get_upsell_ids(): array {
			return $this->upsell_ids;
		}

		/** @param list<int> $ids Product identifiers. */
		public function set_upsell_ids( array $ids ): void {
			$this->upsell_ids = $ids;
		}

		/** @return list<int> */
		public function get_cross_sell_ids(): array {
			return $this->cross_sell_ids;
		}

		/** @param list<int> $ids Product identifiers. */
		public function set_cross_sell_ids( array $ids ): void {
			$this->cross_sell_ids = $ids;
		}

		public function save(): int {
			return $this->id;
		}
	}
}

if ( ! class_exists( 'WC_Cart' ) ) {
	class WC_Cart {
		public bool $needs_shipping = false;
		public bool $show_shipping = false;
		public string $shipping_total = '';

		public function needs_shipping(): bool {
			return $this->needs_shipping;
		}

		public function show_shipping(): bool {
			return $this->show_shipping;
		}

		public function get_cart_shipping_total(): string {
			return $this->shipping_total;
		}

		/** @var list<object> Fees as WooCommerce keeps them: name, total, tax. */
		public array $fees = array();
		public bool $prices_including_tax = true;
		public float $subtotal = 0.0;
		public float $contents_total = 0.0;
		public float $contents_tax = 0.0;
		public float $fee_total = 0.0;
		public float $fee_tax = 0.0;

		public function get_fees(): array {
			return $this->fees;
		}

		public function display_prices_including_tax(): bool {
			return $this->prices_including_tax;
		}

		public function get_subtotal(): float {
			return $this->subtotal;
		}

		public function get_cart_contents_total(): float {
			return $this->contents_total;
		}

		public function get_cart_contents_tax(): float {
			return $this->contents_tax;
		}

		public function get_fee_total(): float {
			return $this->fee_total;
		}

		public function get_fee_tax(): float {
			return $this->fee_tax;
		}

		public function get_coupon_discount_totals(): array {
			return array();
		}

		public function get_coupon_discount_tax_totals(): array {
			return array();
		}
	}
}

if ( ! function_exists( 'wc_price' ) ) {
	function wc_price( float $price ): string {
		return '<span class="amount"><bdi>' . number_format( $price, 2, ',', '.' ) . '&nbsp;<span>&euro;</span></bdi></span>';
	}
}

if ( ! class_exists( 'WC_Shipping_Rate' ) ) {
	class WC_Shipping_Rate {
		private string $id;
		private string $label;
		private string $cost;
		private string $method_id;

		public function __construct( string $id = '', string $label = '', float|string $cost = 0, array $taxes = array(), string $method_id = '', int|string $instance_id = 0 ) {
			unset( $taxes, $instance_id );
			$this->id        = $id;
			$this->label     = $label;
			$this->cost      = (string) $cost;
			$this->method_id = $method_id;
		}

		public function get_id(): string {
			return $this->id;
		}

		public function get_label(): string {
			return $this->label;
		}

		public function get_cost(): string {
			return $this->cost;
		}

		public function get_method_id(): string {
			return $this->method_id;
		}
	}
}

if ( ! function_exists( 'wc_get_quantity_input_args' ) ) {
	function wc_get_quantity_input_args( array $arguments, WC_Product $product ): array {
		return array_merge( $arguments, $GLOBALS['sfcart_test_quantity_args'] );
	}
}
