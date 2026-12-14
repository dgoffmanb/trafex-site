<?php
defined( 'ABSPATH' ) || exit;

/** Detalle de cada cotización en el panel. */
class TQ_Admin {
	public static function init() {
		add_action( 'add_meta_boxes_' . TQ_Quote::CPT, array( __CLASS__, 'box' ) );
		add_filter( 'manage_' . TQ_Quote::CPT . '_posts_columns', array( __CLASS__, 'cols' ) );
		add_action( 'manage_' . TQ_Quote::CPT . '_posts_custom_column', array( __CLASS__, 'col' ), 10, 2 );
	}
	public static function cols( $c ) {
		return array( 'cb' => $c['cb'], 'title' => 'Cotización', 'tq_contacto' => 'Contacto', 'tq_items' => 'Productos', 'date' => 'Fecha' );
	}
	public static function col( $col, $id ) {
		$d = (array) get_post_meta( $id, '_tq_data', true );
		if ( 'tq_contacto' === $col ) {
			echo esc_html( ( $d['email'] ?? '' ) . ' · ' . ( $d['telefono'] ?? '' ) . ' · ' . ( $d['region_nombre'] ?? '' ) );
		} elseif ( 'tq_items' === $col ) {
			echo (int) count( (array) get_post_meta( $id, '_tq_items', true ) );
		}
	}
	public static function box() {
		add_meta_box( 'tq_detalle', 'Detalle de la solicitud', array( __CLASS__, 'render' ), TQ_Quote::CPT, 'normal', 'high' );
	}
	public static function render( $post ) {
		$d = (array) get_post_meta( $post->ID, '_tq_data', true );
		$items = (array) get_post_meta( $post->ID, '_tq_items', true );
		$labels = array( 'numero' => 'Número', 'nombre' => 'Nombre', 'apellidos' => 'Apellidos', 'rut' => 'RUT', 'empresa' => 'Empresa', 'region_nombre' => 'Región', 'telefono' => 'Teléfono', 'email' => 'Correo', 'para_cuando' => '¿Para cuándo?', 'comentarios' => 'Comentarios' );
		echo '<table class="widefat striped" style="max-width:720px"><tbody>';
		foreach ( $labels as $k => $l ) {
			$v = $d[ $k ] ?? '';
			if ( 'email' === $k && $v ) $v = '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
			elseif ( 'telefono' === $k && $v ) $v = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $v ) ) . '">' . esc_html( $v ) . '</a>';
			else $v = nl2br( esc_html( $v ) );
			echo '<tr><th style="width:160px">' . esc_html( $l ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore
		}
		echo '</tbody></table><h3>Productos</h3><table class="widefat striped" style="max-width:720px"><thead><tr><th>Cant.</th><th>Producto</th><th>SKU</th><th>Precio lista</th></tr></thead><tbody>';
		foreach ( $items as $it ) {
			echo '<tr><td>' . (int) $it['qty'] . '</td><td><a href="' . esc_url( get_edit_post_link( $it['id'] ) ) . '">' . esc_html( $it['name'] ) . '</a></td><td>' . esc_html( $it['sku'] ) . '</td><td>' . esc_html( $it['price'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
