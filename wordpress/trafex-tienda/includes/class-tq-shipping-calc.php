<?php
defined( 'ABSPATH' ) || exit;

/**
 * Despacho calculado como % del precio neto, por región (y opcionalmente por comuna).
 * - Calculador en la ficha de producto.
 * - Método de envío de WooCommerce para carrito y checkout.
 */
class TQ_Shipping_Calc {

	public static function init() {
		add_action( 'woocommerce_shipping_init', array( __CLASS__, 'load_method' ) );
		add_filter( 'woocommerce_shipping_methods', array( __CLASS__, 'register_method' ) );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'product_calculator' ) );
		add_action( 'wp_ajax_tq_ship_estimate', array( __CLASS__, 'ajax_estimate' ) );
		add_action( 'wp_ajax_nopriv_tq_ship_estimate', array( __CLASS__, 'ajax_estimate' ) );
	}

	public static function rm_comunas() {
		return array( 'Alhué', 'Buin', 'Calera de Tango', 'Cerrillos', 'Cerro Navia', 'Colina', 'Conchalí', 'Curacaví', 'El Bosque', 'El Monte', 'Estación Central', 'Huechuraba', 'Independencia', 'Isla de Maipo', 'La Cisterna', 'La Florida', 'La Granja', 'La Pintana', 'La Reina', 'Lampa', 'Las Condes', 'Lo Barnechea', 'Lo Espejo', 'Lo Prado', 'Macul', 'Maipú', 'María Pinto', 'Melipilla', 'Ñuñoa', 'Padre Hurtado', 'Paine', 'Pedro Aguirre Cerda', 'Peñaflor', 'Peñalolén', 'Pirque', 'Providencia', 'Pudahuel', 'Puente Alto', 'Quilicura', 'Quinta Normal', 'Recoleta', 'Renca', 'San Bernardo', 'San Joaquín', 'San José de Maipo', 'San Miguel', 'San Pedro', 'San Ramón', 'Santiago', 'Talagante', 'Tiltil', 'Vitacura' );
	}

	private static function norm( $s ) {
		return strtolower( trim( remove_accents( (string) $s ) ) );
	}

	/** Overrides por comuna: [comuna_normalizada => pct]. */
	public static function comuna_overrides() {
		$out = array();
		foreach ( preg_split( '/\r\n|\n|\r/', (string) TQ_Settings::get( 'ship_comunas' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( 2 === count( $parts ) && '' !== $parts[0] && is_numeric( str_replace( ',', '.', $parts[1] ) ) ) {
				$out[ self::norm( $parts[0] ) ] = (float) str_replace( ',', '.', $parts[1] );
			}
		}
		return $out;
	}

	/**
	 * % y días para un destino. Devuelve null si la región no tiene % configurado.
	 */
	public static function rate( $state, $city = '' ) {
		$regions = (array) TQ_Settings::get( 'ship_regions' );
		if ( empty( $regions[ $state ] ) || '' === $regions[ $state ]['pct'] ) {
			return null;
		}
		$pct  = (float) $regions[ $state ]['pct'];
		$over = self::comuna_overrides();
		if ( $city && isset( $over[ self::norm( $city ) ] ) ) {
			$pct = $over[ self::norm( $city ) ];
		}
		return array( 'pct' => $pct, 'dias' => $regions[ $state ]['dias'] );
	}

	/** % propio del producto (campo en la pestaña Envío del producto), o null. */
	public static function product_pct( $product_id ) {
		$v = get_post_meta( $product_id, '_tq_ship_pct', true );
		return ( '' === $v || null === $v ) ? null : (float) $v;
	}

	/**
	 * Costo para una lista de líneas [ [product_id, monto_neto], ... ].
	 * Devuelve array( cost, dias ) o null si no hay despacho a ese destino.
	 */
	public static function cost( array $lines, $state, $city = '' ) {
		$rate = self::rate( $state, $city );
		if ( null === $rate ) {
			return null;
		}
		$total = 0; $cost = 0;
		foreach ( $lines as $l ) {
			list( $pid, $amount ) = $l;
			$pct    = self::product_pct( $pid );
			$pct    = null === $pct ? $rate['pct'] : $pct;
			$cost  += $amount * $pct / 100;
			$total += $amount;
		}
		$free = (int) TQ_Settings::get( 'ship_free_over' );
		if ( $free > 0 && $total >= $free ) {
			return array( 'cost' => 0, 'dias' => $rate['dias'] );
		}
		$cost = max( (int) TQ_Settings::get( 'ship_min' ), (int) round( $cost ) );
		return array( 'cost' => $cost, 'dias' => $rate['dias'] );
	}

	/* ---------------------------------------------------------------- ficha de producto */

	public static function product_calculator() {
		if ( TQ_Settings::quote_only() ) return;
		global $product;
		if ( ! $product || ! $product->needs_shipping() ) {
			return;
		}
		$states = WC()->countries->get_states( 'CL' );
		$has_comunas = '' !== trim( (string) TQ_Settings::get( 'ship_comunas' ) );
		?>
		<div class="tq-ship" data-product="<?php echo esc_attr( $product->get_id() ); ?>">
			<div class="tq-ship__title">Calcular envío</div>
			<p class="tq-ship__hint">Selecciona tu región para estimar el despacho.</p>
			<div class="tq-ship__row">
				<select class="tq-ship__state" aria-label="Región">
					<option value="">Selecciona una región</option>
					<?php foreach ( $states as $code => $name ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( $has_comunas ) : ?>
				<select class="tq-ship__city" aria-label="Comuna" hidden>
					<option value="">Selecciona una comuna</option>
					<?php foreach ( self::rm_comunas() as $c ) : ?>
						<option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>
				<button type="button" class="tq-ship__btn button">Calcular envío</button>
			</div>
			<div class="tq-ship__result" aria-live="polite"></div>
		</div>
		<?php
	}

	public static function ajax_estimate() {
		check_ajax_referer( 'tq_nonce', 'nonce' );
		$pid   = absint( $_POST['product_id'] ?? 0 );
		$qty   = max( 1, absint( $_POST['qty'] ?? 1 ) );
		$state = sanitize_text_field( wp_unslash( $_POST['state'] ?? '' ) );
		$city  = sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) );
		$product = wc_get_product( $pid );
		if ( ! $product || ! $state ) {
			wp_send_json_error( array( 'html' => 'Selecciona una región.' ) );
		}
		$net = (float) wc_get_price_excluding_tax( $product, array( 'qty' => $qty ) );
		$res = self::cost( array( array( $pid, $net ) ), $state, $city );
		if ( null === $res ) {
			wp_send_json_success( array( 'html' => 'Para esta región cotizamos el despacho caso a caso. Agrégalo al cotizador y te respondemos a la brevedad.' ) );
		}
		$html  = '<strong>Despacho estimado: ' . ( $res['cost'] > 0 ? wc_price( $res['cost'] ) . ' + IVA' : 'gratis' ) . '</strong>';
		$html .= $qty > 1 ? ' <span>(' . $qty . ' unidades)</span>' : '';
		
		if ( $res['dias'] ) {
			$html .= '<br><small>' . esc_html( $res['dias'] ) . '</small>';
		}
		wp_send_json_success( array( 'html' => $html ) );
	}

	/* ---------------------------------------------------------------- método de envío */

	public static function load_method() {
		require_once TQ_DIR . 'includes/class-tq-shipping-method.php';
	}

	public static function register_method( $methods ) {
		$methods['tq_porcentaje'] = 'TQ_Shipping_Method';
		return $methods;
	}
}
