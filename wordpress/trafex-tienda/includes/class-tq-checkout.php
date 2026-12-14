<?php
defined( 'ABSPATH' ) || exit;

/** Checkout chileno: RUT obligatorio y boleta o factura (razón social, RUT empresa, giro). */
class TQ_Checkout {
	public static function init() {
		add_filter( 'woocommerce_billing_fields', array( __CLASS__, 'fields' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'admin' ) );
		add_filter( 'woocommerce_email_order_meta_fields', array( __CLASS__, 'email' ), 10, 3 );
		add_action( 'wp_footer', array( __CLASS__, 'js' ), 30 );
		add_filter( 'woocommerce_default_address_fields', function ( $f ) {
			$f['city']['label'] = 'Comuna';
			unset( $f['postcode'] );
			if ( isset( $f['address_2'] ) ) { $f['address_2']['placeholder'] = 'Depto., oficina, block (opcional)'; }
			return $f;
		} );
		add_filter( 'default_checkout_billing_country', function () { return 'CL'; } );
	}
	public static function fields( $f ) {
		unset( $f['billing_company'] );
		$f['billing_rut'] = array( 'label' => 'RUT', 'required' => true, 'class' => array( 'form-row-first' ), 'priority' => 25, 'placeholder' => '12.345.678-9' );
		$f['billing_documento'] = array( 'type' => 'select', 'label' => 'Documento', 'required' => true, 'class' => array( 'form-row-last' ), 'priority' => 26, 'options' => array( 'Boleta' => 'Boleta', 'Factura' => 'Factura' ), 'default' => 'Boleta' );
		$f['billing_razon_social'] = array( 'label' => 'Razón social', 'required' => false, 'class' => array( 'form-row-wide', 'tq-factura' ), 'priority' => 27 );
		$f['billing_rut_empresa'] = array( 'label' => 'RUT empresa', 'required' => false, 'class' => array( 'form-row-first', 'tq-factura' ), 'priority' => 28, 'placeholder' => '76.123.456-7' );
		$f['billing_giro'] = array( 'label' => 'Giro', 'required' => false, 'class' => array( 'form-row-last', 'tq-factura' ), 'priority' => 29 );
		return $f;
	}
	public static function validate( $data, $errors ) {
		if ( ! empty( $data['billing_rut'] ) && ! TQ_Quote::rut_ok( $data['billing_rut'] ) ) {
			$errors->add( 'rut', '<strong>RUT</strong> no es válido.' );
		}
		if ( 'Factura' === ( $data['billing_documento'] ?? '' ) ) {
			if ( empty( $data['billing_razon_social'] ) ) $errors->add( 'rs', 'Para factura, ingresa la <strong>razón social</strong>.' );
			if ( empty( $data['billing_rut_empresa'] ) || ! TQ_Quote::rut_ok( $data['billing_rut_empresa'] ) ) $errors->add( 'rute', 'Para factura, ingresa un <strong>RUT de empresa</strong> válido.' );
			if ( empty( $data['billing_giro'] ) ) $errors->add( 'giro', 'Para factura, ingresa el <strong>giro</strong>.' );
		}
	}
	private static function rows( $order ) {
		$r = array( 'RUT' => $order->get_meta( '_billing_rut' ), 'Documento' => $order->get_meta( '_billing_documento' ) );
		if ( 'Factura' === $r['Documento'] ) {
			$r['Razón social'] = $order->get_meta( '_billing_razon_social' );
			$r['RUT empresa']  = $order->get_meta( '_billing_rut_empresa' );
			$r['Giro']         = $order->get_meta( '_billing_giro' );
		}
		return $r;
	}
	public static function admin( $order ) {
		foreach ( self::rows( $order ) as $k => $v ) {
			if ( $v ) echo '<p><strong>' . esc_html( $k ) . ':</strong> ' . esc_html( $v ) . '</p>';
		}
	}
	public static function email( $fields, $sent_to_admin, $order ) {
		foreach ( self::rows( $order ) as $k => $v ) {
			if ( $v ) $fields[ sanitize_title( $k ) ] = array( 'label' => $k, 'value' => $v );
		}
		return $fields;
	}
	public static function js() {
		if ( ! is_checkout() ) return;
		?>
		<script>
		(function(){var s=document.getElementById('billing_documento');if(!s)return;function t(){var f=s.value==='Factura';document.querySelectorAll('.tq-factura').forEach(function(r){r.style.display=f?'':'none';});}s.addEventListener('change',t);if(window.jQuery)jQuery(s).on('change',t);t();})();
		</script>
		<?php
	}
}
