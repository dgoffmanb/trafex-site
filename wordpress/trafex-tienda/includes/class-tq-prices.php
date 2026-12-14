<?php
defined( 'ABSPATH' ) || exit;

/** Precios: "$990 + IVA" y debajo "$1.178 IVA incluido". Productos sin precio: solo cotizar. */
class TQ_Prices {
	public static function init() {
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'html' ), 20, 2 );
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'purchasable' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'block_cart' ) );
		add_filter( 'woocommerce_catalog_orderby', array( __CLASS__, 'orderby' ) );
	}
	/** Sin precios, no se ofrece ordenar por precio. */
	public static function orderby( $o ) {
		if ( TQ_Settings::quote_only() ) {
			unset( $o['price'], $o['price-desc'] );
		}
		return $o;
	}
	/** En modo cotizador, el carro y el checkout llevan al cotizador. */
	public static function block_cart() {
		if ( TQ_Settings::quote_only() && ( is_cart() || ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ) ) ) {
			wp_safe_redirect( get_permalink( (int) get_option( 'tq_page_id' ) ) ?: home_url( '/' ) );
			exit;
		}
	}
	public static function html( $html, $product ) {
		if ( TQ_Settings::quote_only() && ! is_admin() ) {
			return '';
		}
		if ( '' === $product->get_price() ) {
			return '<span class="tq-price-na">Precio a cotizar</span>';
		}
		$net = wc_get_price_excluding_tax( $product );
		$inc = round( $net * 1.19 );
		return '<span class="tq-price">' . wc_price( $net ) . '<small> + IVA</small></span><span class="tq-price-iva">' . wp_strip_all_tags( wc_price( $inc ) ) . ' IVA incluido</span>';
	}
	public static function purchasable( $p, $product ) {
		if ( TQ_Settings::quote_only() ) {
			return false;
		}
		return '' === $product->get_price() ? false : $p;
	}
}
