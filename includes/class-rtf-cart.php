<?php
/**
 * Cart: add a whole routine with one request and give the routine discount
 * while every product of that routine is still in the cart.
 */

defined( 'ABSPATH' ) || exit;

class RTF_Cart {

	const KEY = 'rtf_routine';

	public static function init() {
		add_action( 'wc_ajax_rtf_add_routine', array( __CLASS__, 'ajax_add' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'apply_discount' ) );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 10, 3 );
	}

	public static function ajax_add() {
		$id      = isset( $_POST['routine'] ) ? sanitize_key( wp_unslash( $_POST['routine'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- same as WooCommerce's own add-to-cart endpoint.
		$routine = $id ? RTF_Settings::find_routine( $id ) : null;
		$error   = RTF_Settings::get()['texts']['error'];

		if ( ! $routine || empty( $routine['enabled'] ) || empty( $routine['items'] ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => $error ) );
		}

		// Check everything first, so either the whole routine is added or nothing is.
		$lines = array();
		foreach ( $routine['items'] as $item ) {
			$product = wc_get_product( $item['product_id'] );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				wp_send_json_error( array( 'message' => RTF_Settings::get()['texts']['unavailable'] ) );
			}
			if ( $product->is_type( 'variation' ) ) {
				$lines[] = array( $product->get_parent_id(), $product->get_id(), $product->get_variation_attributes() );
			} elseif ( $product->is_type( 'simple' ) || ! $product->is_type( array( 'variable', 'grouped', 'external' ) ) ) {
				$lines[] = array( $product->get_id(), 0, array() );
			} else {
				wp_send_json_error( array( 'message' => $error ) );
			}
		}

		$added = array();
		foreach ( $lines as $line ) {
			try {
				$key = WC()->cart->add_to_cart( $line[0], 1, $line[1], $line[2], array( self::KEY => $routine['id'] ) );
			} catch ( Exception $e ) {
				$key = false;
			}
			if ( ! $key ) {
				foreach ( $added as $k ) {
					WC()->cart->set_quantity( $k, max( 0, WC()->cart->get_cart_item( $k )['quantity'] - 1 ) );
				}
				$notices = wc_get_notices( 'error' );
				wc_clear_notices();
				$message = $error;
				if ( $notices ) {
					$first   = end( $notices );
					$message = wp_strip_all_tags( is_array( $first ) ? $first['notice'] : $first );
				}
				wp_send_json_error( array( 'message' => $message ) );
			}
			$added[] = $key;
		}

		wc_clear_notices();
		do_action( 'woocommerce_ajax_added_to_cart', $routine['items'][0]['product_id'] );

		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();

		wp_send_json_success(
			array(
				'fragments' => apply_filters(
					'woocommerce_add_to_cart_fragments',
					array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' )
				),
				'cart_hash' => WC()->cart->get_cart_hash(),
				'cart_url'  => wc_get_cart_url(),
				'redirect'  => 'cart' === RTF_Settings::get()['layout']['after_add'] || 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ),
			)
		);
	}

	/**
	 * One negative fee per routine whose products are all in the cart.
	 * When quantities differ, the discount covers only complete sets.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function apply_discount( $cart ) {
		$groups = array();
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item[ self::KEY ] ) ) {
				continue;
			}
			$pid = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$groups[ $item[ self::KEY ] ][ $pid ] = array(
				'qty'   => (int) $item['quantity'],
				'price' => (float) wc_get_price_to_display( $item['data'] ),
			);
		}

		$decimals = wc_get_price_decimals();
		$label    = RTF_Settings::get()['texts']['fee_label'];
		foreach ( $groups as $rid => $lines ) {
			$routine = RTF_Settings::find_routine( $rid );
			if ( ! $routine || empty( $routine['enabled'] ) || count( $routine['items'] ) < 2 ) {
				continue;
			}
			$percent = RTF_Settings::routine_discount( $routine );
			if ( $percent <= 0 ) {
				continue;
			}
			$sets = PHP_INT_MAX;
			$sum  = 0.0;
			foreach ( $routine['items'] as $item ) {
				$pid = (int) $item['product_id'];
				if ( ! isset( $lines[ $pid ] ) ) {
					$sets = 0;
					break;
				}
				$sets = min( $sets, $lines[ $pid ]['qty'] );
				$sum += $lines[ $pid ]['price'];
			}
			if ( $sets < 1 ) {
				continue;
			}
			$total      = $sum * $sets;
			$discounted = round( $sum * ( 100 - $percent ) / 100, $decimals ) * $sets;
			$amount     = round( $total - $discounted, $decimals );
			if ( $amount > 0 ) {
				$cart->add_fee( str_replace( '{routine}', $routine['title'], $label ), -$amount, false );
			}
		}
	}

	public static function item_data( $data, $item ) {
		if ( ! empty( $item[ self::KEY ] ) && ! empty( RTF_Settings::get()['layout']['show_in_cart'] ) ) {
			$routine = RTF_Settings::find_routine( $item[ self::KEY ] );
			if ( $routine ) {
				$data[] = array(
					'key'   => RTF_Settings::get()['texts']['cart_meta'],
					'value' => esc_html( $routine['title'] ),
				);
			}
		}
		return $data;
	}

	public static function order_item_meta( $order_item, $cart_item_key, $values ) {
		if ( ! empty( $values[ self::KEY ] ) ) {
			$routine = RTF_Settings::find_routine( $values[ self::KEY ] );
			$order_item->add_meta_data( '_rtf_routine', $routine ? $routine['title'] : $values[ self::KEY ], true );
		}
	}
}
