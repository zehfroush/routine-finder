<?php
/**
 * Plugin Name:       Routine Finder for WooCommerce
 * Description:       A "find your routine" quiz for WooCommerce: ask a few questions, recommend a set of products and add them all to the cart with a bundle discount. Questions, answers, products, colors and texts are editable in the dashboard.
 * Version:           1.1.0
 * Author:            Pouya Zehfroush
 * Text Domain:       routine-finder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   11.4
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'RTF_VERSION', '1.1.0' );
define( 'RTF_FILE', __FILE__ );
define( 'RTF_DIR', plugin_dir_path( __FILE__ ) );
define( 'RTF_URL', plugin_dir_url( __FILE__ ) );

require_once RTF_DIR . 'includes/class-rtf-settings.php';
require_once RTF_DIR . 'includes/class-rtf-frontend.php';
require_once RTF_DIR . 'includes/class-rtf-cart.php';
require_once RTF_DIR . 'includes/class-rtf-admin.php';
require_once RTF_DIR . 'includes/class-rtf-flatsome.php';

// Declare compatibility with WooCommerce HPOS and the block cart/checkout.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', RTF_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', RTF_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Routine Finder needs WooCommerce to work.', 'routine-finder' ) . '</p></div>';
				}
			);
			return;
		}
		RTF_Admin::init();
		RTF_Frontend::init();
		RTF_Cart::init();
		RTF_Flatsome::init();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=routine-finder' ) ) . '">' . esc_html__( 'Settings', 'routine-finder' ) . '</a>' );
		return $links;
	}
);
