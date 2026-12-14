<?php
defined( 'ABSPATH' ) || exit;

/** "En stock" y tiempo de entrega en la ficha. Texto general en ajustes; cada producto puede tener el suyo. */
class TQ_Delivery {
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}
	public static function field() {
		woocommerce_wp_text_input( array(
			'id'          => '_tq_entrega',
			'label'       => 'Tiempo de entrega',
			'placeholder' => TQ_Settings::get( 'delivery_text' ),
			'desc_tip'    => true,
			'description' => 'Déjalo vacío para usar el texto general (WooCommerce → Cotizador y despacho).',
		) );
	}
	public static function save( $product ) {
		if ( isset( $_POST['_tq_entrega'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$product->update_meta_data( '_tq_entrega', sanitize_text_field( wp_unslash( $_POST['_tq_entrega'] ) ) ); // phpcs:ignore
		}
	}
	/** Texto de entrega del producto. */
	public static function text( $product ) {
		$t = trim( (string) $product->get_meta( '_tq_entrega' ) );
		return '' !== $t ? $t : (string) TQ_Settings::get( 'delivery_text' );
	}
	/** Bloque para la ficha. */
	public static function html( $product ) {
		$in = $product->is_in_stock();
		$t  = self::text( $product );
		return '<div class="tq-avail"><span class="tq-stock' . ( $in ? '' : ' no' ) . '"><i></i>' . ( $in ? 'En stock' : 'A pedido' ) . '</span>'
			. ( $t ? '<span class="tq-eta"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 4h13v12H1zM14 8h4l4 4v4h-8z"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>Entrega: ' . esc_html( $t ) . '</span>' : '' )
			. '</div>';
	}
}
