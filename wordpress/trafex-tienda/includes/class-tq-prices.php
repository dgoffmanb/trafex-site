<?php
defined( 'ABSPATH' ) || exit;

/** Precios: "$990 + IVA" y debajo "$1.178 IVA incluido". Productos sin precio: solo cotizar. */
class TQ_Prices {
	public static function init() {
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'html' ), 20, 2 );
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'purchasable' ), 10, 2 );
	}
	public static function html( $html, $product ) {
		if ( '' === $product->get_price() ) {
			return '<span class="tq-price-na">Precio a cotizar</span>';
		}
		$net = wc_get_price_excluding_tax( $product );
		$inc = round( $net * 1.19 );
		return '<span class="tq-price">' . wc_price( $net ) . '<small> + IVA</small></span><span class="tq-price-iva">' . wp_strip_all_tags( wc_price( $inc ) ) . ' IVA incluido</span>';
	}
	public static function purchasable( $p, $product ) {
		return '' === $product->get_price() ? false : $p;
	}
}
