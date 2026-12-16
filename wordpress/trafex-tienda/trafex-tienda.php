<?php
/**
 * Plugin Name: Trafex Tienda
 * Description: Cotizador separado del carro, despacho como % del precio por región/comuna y precios + IVA para la tienda Trafex.
 * Version: 1.1.3
 * Author: Trafex
 * Text Domain: trafex-tienda
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'TQ_VERSION', '1.1.3' );
define( 'TQ_FILE', __FILE__ );
define( 'TQ_DIR', plugin_dir_path( __FILE__ ) );
define( 'TQ_URL', plugin_dir_url( __FILE__ ) );

require_once TQ_DIR . 'includes/class-tq-settings.php';
require_once TQ_DIR . 'includes/class-tq-shipping-calc.php';
require_once TQ_DIR . 'includes/class-tq-quote.php';
require_once TQ_DIR . 'includes/class-tq-admin.php';
require_once TQ_DIR . 'includes/class-tq-prices.php';
require_once TQ_DIR . 'includes/class-tq-checkout.php';
require_once TQ_DIR . 'includes/class-tq-setup.php';
require_once TQ_DIR . 'includes/class-tq-delivery.php';

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TQ_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TQ_FILE, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	TQ_Settings::init();
	TQ_Shipping_Calc::init();
	TQ_Quote::init();
	TQ_Admin::init();
	TQ_Prices::init();
	TQ_Checkout::init();
	TQ_Setup::init();
	TQ_Delivery::init();
} );

register_activation_hook( __FILE__, function () {
	// Página del cotizador.
	if ( ! get_option( 'tq_page_id' ) || ! get_post( (int) get_option( 'tq_page_id' ) ) ) {
		$id = wp_insert_post( array(
			'post_title'   => 'Tu cotización',
			'post_name'    => 'cotizador',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '[tq_cotizador]',
		) );
		update_option( 'tq_page_id', $id );
	}
	if ( false === get_option( 'tq_settings' ) ) {
		update_option( 'tq_settings', TQ_Settings::defaults() );
	}
} );
