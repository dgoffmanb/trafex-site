<?php
defined( 'ABSPATH' ) || exit;

/**
 * Ajustes del plugin: WooCommerce → Cotizador y despacho.
 */
class TQ_Settings {

	const OPTION = 'tq_settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_post_tq_save_settings', array( __CLASS__, 'save' ) );
	}

	/** Valores por defecto (porcentajes de ejemplo: ajustarlos en el panel). */
	public static function defaults() {
		$regions = array(
			'CL-RM' => array( 5, '1 a 2 días hábiles' ),
			'CL-VS' => array( 8, '2 a 3 días hábiles' ),
			'CL-LI' => array( 8, '2 a 3 días hábiles' ),
			'CL-ML' => array( 9, '2 a 3 días hábiles' ),
			'CL-NB' => array( 10, '2 a 4 días hábiles' ),
			'CL-BI' => array( 10, '2 a 4 días hábiles' ),
			'CL-CO' => array( 10, '2 a 4 días hábiles' ),
			'CL-AR' => array( 11, '3 a 4 días hábiles' ),
			'CL-AT' => array( 11, '3 a 4 días hábiles' ),
			'CL-LR' => array( 12, '3 a 5 días hábiles' ),
			'CL-LL' => array( 12, '3 a 5 días hábiles' ),
			'CL-AN' => array( 12, '3 a 4 días hábiles' ),
			'CL-TA' => array( 13, '4 a 5 días hábiles' ),
			'CL-AP' => array( 14, '4 a 6 días hábiles' ),
			'CL-AI' => array( 18, '5 a 8 días hábiles' ),
			'CL-MA' => array( 18, '5 a 8 días hábiles' ),
		);
		$r = array();
		foreach ( $regions as $code => $v ) {
			$r[ $code ] = array( 'pct' => $v[0], 'dias' => $v[1] );
		}
		return array(
			'store_mode'      => 'cotizador',
			'quote_emails'    => get_option( 'admin_email' ),
			'show_prices'     => 1,
			'floating_button' => 1,
			'button_text'     => 'Agregar al cotizador',
			'ship_min'        => 3990,
			'ship_free_over'  => 0,
			'ship_label'      => 'Despacho a domicilio',
			'delivery_text'   => '1 a 2 días hábiles en Santiago, 2 a 8 en regiones',
			'ship_regions'    => $r,
			'ship_comunas'    => '',
		);
	}

	/** Solo cotizador: sin precios, sin carro ni checkout. */
	public static function quote_only() {
		return 'tienda' !== self::get( 'store_mode' );
	}

	public static function get( $key = null ) {
		$s = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return null === $key ? $s : ( isset( $s[ $key ] ) ? $s[ $key ] : null );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', 'Cotizador y despacho', 'Cotizador y despacho', 'manage_woocommerce', 'tq-settings', array( __CLASS__, 'page' ) );
	}

	public static function page() {
		$s       = self::get();
		$states  = WC()->countries->get_states( 'CL' );
		$saved   = isset( $_GET['saved'] );
		?>
		<div class="wrap tq-admin">
			<h1>Cotizador y despacho</h1>
			<?php if ( $saved ) : ?><div class="notice notice-success"><p>Cambios guardados.</p></div><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tq_save_settings' ); ?>
				<input type="hidden" name="action" value="tq_save_settings">

				<h2>Modo de la tienda</h2>
				<table class="form-table">
					<tr><th>¿Cómo vende el sitio?</th>
						<td><label><input type="radio" name="store_mode" value="cotizador" <?php checked( 'tienda' !== $s['store_mode'] ); ?>> Solo cotizador: sin precios ni carro, cada producto tiene "Agregar al cotizador"</label><br>
						<label><input type="radio" name="store_mode" value="tienda" <?php checked( 'tienda' === $s['store_mode'] ); ?>> Tienda: muestra precios, carro y pago en línea, además del cotizador</label></td></tr>
				</table>

				<h2>Cotizador</h2>
				<table class="form-table">
					<tr><th>Correos que reciben las cotizaciones</th>
						<td><input type="text" class="regular-text" name="quote_emails" value="<?php echo esc_attr( $s['quote_emails'] ); ?>">
						<p class="description">Separados por coma.</p></td></tr>
					<tr><th>Tiempo de entrega (ficha de producto)</th>
						<td><input type="text" class="regular-text" name="delivery_text" value="<?php echo esc_attr( $s['delivery_text'] ); ?>">
						<p class="description">Se muestra como "Entrega: …" en cada producto. Cada producto puede tener su propio texto en Productos → editar → pestaña General.</p></td></tr>
					<tr><th>Texto del botón</th>
						<td><input type="text" class="regular-text" name="button_text" value="<?php echo esc_attr( $s['button_text'] ); ?>"></td></tr>
					<tr><th>Mostrar precios de referencia en el cotizador</th>
						<td><label><input type="checkbox" name="show_prices" value="1" <?php checked( $s['show_prices'] ); ?>> Sí</label></td></tr>
					<tr><th>Botón flotante del cotizador</th>
						<td><label><input type="checkbox" name="floating_button" value="1" <?php checked( $s['floating_button'] ); ?>> Mostrar un botón con el número de productos cotizados</label>
						<p class="description">También puede usar el shortcode <code>[tq_contador]</code> en el encabezado.</p></td></tr>
				</table>

				<h2>Despacho por porcentaje</h2>
				<p>El costo de despacho es el % indicado sobre el precio neto de los productos, según la región de destino. Se aplica el mínimo si el resultado es menor.</p>
				<table class="form-table">
					<tr><th>Nombre en el carrito</th>
						<td><input type="text" class="regular-text" name="ship_label" value="<?php echo esc_attr( $s['ship_label'] ); ?>"></td></tr>
					<tr><th>Despacho mínimo ($)</th>
						<td><input type="number" min="0" step="1" name="ship_min" value="<?php echo esc_attr( $s['ship_min'] ); ?>"></td></tr>
					<tr><th>Despacho gratis sobre ($)</th>
						<td><input type="number" min="0" step="1" name="ship_free_over" value="<?php echo esc_attr( $s['ship_free_over'] ); ?>">
						<p class="description">0 = desactivado.</p></td></tr>
				</table>

				<table class="widefat striped tq-regions" style="max-width:760px">
					<thead><tr><th>Región</th><th style="width:110px">% despacho</th><th>Tiempo estimado</th></tr></thead>
					<tbody>
					<?php foreach ( $states as $code => $name ) :
						$row = isset( $s['ship_regions'][ $code ] ) ? $s['ship_regions'][ $code ] : array( 'pct' => '', 'dias' => '' ); ?>
						<tr>
							<td><?php echo esc_html( $name ); ?></td>
							<td><input type="number" min="0" step="0.1" style="width:90px" name="ship_regions[<?php echo esc_attr( $code ); ?>][pct]" value="<?php echo esc_attr( $row['pct'] ); ?>"> %</td>
							<td><input type="text" class="regular-text" name="ship_regions[<?php echo esc_attr( $code ); ?>][dias]" value="<?php echo esc_attr( $row['dias'] ); ?>"></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<h3>Porcentaje por comuna (opcional)</h3>
				<p class="description">Una comuna por línea, con el formato <code>Comuna|%</code>. Si la comuna está aquí, se usa este % en vez del de su región. Ejemplo: <code>Colina|7</code></p>
				<textarea name="ship_comunas" rows="6" cols="50"><?php echo esc_textarea( $s['ship_comunas'] ); ?></textarea>

				<?php submit_button( 'Guardar cambios' ); ?>
			</form>
		</div>
		<?php
	}

	public static function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'tq_save_settings' ) ) {
			wp_die( 'No autorizado' );
		}
		$in = wp_unslash( $_POST );
		$s  = self::get();
		$s['store_mode']      = ( $in['store_mode'] ?? '' ) === 'tienda' ? 'tienda' : 'cotizador';
		$s['quote_emails']    = sanitize_text_field( $in['quote_emails'] ?? '' );
		$s['delivery_text']   = sanitize_text_field( $in['delivery_text'] ?? '' );
		$s['button_text']     = sanitize_text_field( $in['button_text'] ?? 'Agregar al cotizador' );
		$s['show_prices']     = empty( $in['show_prices'] ) ? 0 : 1;
		$s['floating_button'] = empty( $in['floating_button'] ) ? 0 : 1;
		$s['ship_label']      = sanitize_text_field( $in['ship_label'] ?? 'Despacho' );
		$s['ship_min']        = max( 0, (int) ( $in['ship_min'] ?? 0 ) );
		$s['ship_free_over']  = max( 0, (int) ( $in['ship_free_over'] ?? 0 ) );
		$s['ship_comunas']    = sanitize_textarea_field( $in['ship_comunas'] ?? '' );
		$regions = array();
		foreach ( (array) ( $in['ship_regions'] ?? array() ) as $code => $row ) {
			$code = sanitize_text_field( $code );
			$regions[ $code ] = array(
				'pct'  => '' === ( $row['pct'] ?? '' ) ? '' : max( 0, (float) $row['pct'] ),
				'dias' => sanitize_text_field( $row['dias'] ?? '' ),
			);
		}
		$s['ship_regions'] = $regions;
		update_option( self::OPTION, $s );
		wp_safe_redirect( admin_url( 'admin.php?page=tq-settings&saved=1' ) );
		exit;
	}
}
