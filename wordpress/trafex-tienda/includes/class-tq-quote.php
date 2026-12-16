<?php
defined( 'ABSPATH' ) || exit;

/**
 * Cotizador: lista de productos separada del carro de compra (como Offispace).
 * - Botón "Agregar al cotizador" en fichas y listados.
 * - Ventana "Tu cotización" al agregar.
 * - Página /cotizador/ con la lista editable y el formulario de datos.
 * - Cada solicitud se guarda (Cotizaciones) y se envía por correo.
 */
class TQ_Quote {

	const SESSION = 'tq_quote';
	const CPT     = 'tq_cotizacion';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'single_button' ) );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_button' ), 15 );
		add_shortcode( 'tq_cotizador', array( __CLASS__, 'shortcode_page' ) );
		add_shortcode( 'tq_contador', array( __CLASS__, 'shortcode_count' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'tq_quote_add', 'tq_quote_update', 'tq_quote_get' ) as $a ) {
			add_action( 'wp_ajax_' . $a, array( __CLASS__, str_replace( 'tq_quote_', 'ajax_', $a ) ) );
			add_action( 'wp_ajax_nopriv_' . $a, array( __CLASS__, str_replace( 'tq_quote_', 'ajax_', $a ) ) );
		}
		add_action( 'wp_ajax_tq_nonces', array( __CLASS__, 'ajax_nonces' ) );
		add_action( 'wp_ajax_nopriv_tq_nonces', array( __CLASS__, 'ajax_nonces' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_submit' ) );
		add_action( 'wp_footer', array( __CLASS__, 'modal' ) );
	}

	public static function register_cpt() {
		register_post_type( self::CPT, array(
			'labels'       => array( 'name' => 'Cotizaciones', 'singular_name' => 'Cotización', 'menu_name' => 'Cotizaciones', 'all_items' => 'Cotizaciones' ),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'woocommerce',
			'supports'     => array( 'title' ),
			'capability_type' => 'post',
			'capabilities' => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap' => true,
		) );
	}

	/* ------------------------------------------------------------------ sesión */

	private static function session() {
		if ( ! WC()->session ) {
			return null;
		}
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		return WC()->session;
	}

	public static function items() {
		$s = self::session();
		$items = $s ? (array) $s->get( self::SESSION, array() ) : array();
		$out = array();
		foreach ( $items as $pid => $qty ) {
			$pid = absint( $pid ); $qty = max( 0, min( 9999, absint( $qty ) ) );
			if ( $pid && $qty && wc_get_product( $pid ) ) {
				$out[ $pid ] = $qty;
			}
		}
		return $out;
	}

	private static function save( $items ) {
		$s = self::session();
		if ( $s ) {
			$s->set( self::SESSION, $items );
		}
	}

	public static function count() {
		return count( self::items() );
	}

	/* ------------------------------------------------------------------ botones */

	private static function button_html( $product, $qty_selector = '' ) {
		if ( ! $product ) return '';
		return sprintf(
			'<button type="button" class="tq-add button btn btn-out" data-product="%d"%s>%s</button>',
			$product->get_id(),
			$qty_selector ? ' data-qty-from="' . esc_attr( $qty_selector ) . '"' : '',
			esc_html( TQ_Settings::get( 'button_text' ) )
		);
	}

	public static function single_button() {
		global $product;
		echo self::button_html( $product, 'form.cart input.qty' ); // phpcs:ignore
	}

	public static function loop_button() {
		global $product;
		echo self::button_html( $product ); // phpcs:ignore
	}

	public static function shortcode_count() {
		return '<span class="tq-count" data-tq-count>' . (int) self::count() . '</span>';
	}

	/* ------------------------------------------------------------------ AJAX */

	public static function ajax_add() {
		check_ajax_referer( 'tq_nonce', 'nonce' );
		$pid = absint( $_POST['product_id'] ?? 0 );
		$qty = max( 1, min( 9999, absint( $_POST['qty'] ?? 1 ) ) );
		if ( ! $pid || ! wc_get_product( $pid ) ) {
			wp_send_json_error();
		}
		$items = self::items();
		$items[ $pid ] = min( 9999, ( $items[ $pid ] ?? 0 ) + $qty );
		self::save( $items );
		wp_send_json_success( self::payload() );
	}

	public static function ajax_update() {
		check_ajax_referer( 'tq_nonce', 'nonce' );
		$pid = absint( $_POST['product_id'] ?? 0 );
		$qty = min( 9999, absint( $_POST['qty'] ?? 0 ) );
		$items = self::items();
		if ( $qty > 0 ) { $items[ $pid ] = $qty; } else { unset( $items[ $pid ] ); }
		self::save( $items );
		wp_send_json_success( self::payload() );
	}

	/* Nonces frescos: la página puede venir de la caché de Kinsta con nonces de otra sesión. */
	public static function ajax_nonces() {
		nocache_headers();
		self::session();
		wp_send_json_success( array(
			'nonce'  => wp_create_nonce( 'tq_nonce' ),
			'submit' => wp_create_nonce( 'tq_submit' ),
			'form'   => wp_create_nonce( 'tq_form' ),
		) );
	}

	public static function ajax_get() {
		check_ajax_referer( 'tq_nonce', 'nonce' );
		wp_send_json_success( self::payload() );
	}

	private static function payload() {
		$lines = array();
		foreach ( self::items() as $pid => $qty ) {
			$p = wc_get_product( $pid );
			$lines[] = array(
				'id'    => $pid,
				'qty'   => $qty,
				'name'  => $p->get_name(),
				'url'   => get_permalink( $pid ),
				'img'   => wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src(),
				'price' => $p->get_price() ? wp_strip_all_tags( wc_price( wc_get_price_excluding_tax( $p ) ) ) . ' + IVA' : '',
			);
		}
		return array( 'count' => count( $lines ), 'lines' => $lines, 'page' => get_permalink( (int) get_option( 'tq_page_id' ) ) );
	}

	/* ------------------------------------------------------------------ assets + modal */

	public static function assets() {
		wp_enqueue_style( 'tq', TQ_URL . 'assets/tq.css', array(), TQ_VERSION );
		wp_enqueue_script( 'tq', TQ_URL . 'assets/tq.js', array(), TQ_VERSION, true );
		wp_localize_script( 'tq', 'TQ', array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'tq_nonce' ),
			'page'  => get_permalink( (int) get_option( 'tq_page_id' ) ),
		) );
	}

	public static function modal() {
		?>
		<div class="tq-scrim" data-tq-scrim hidden></div>
		<div class="tq-modal" data-tq-modal role="dialog" aria-modal="true" aria-labelledby="tq-modal-t" hidden>
			<button type="button" class="tq-x" data-tq-close aria-label="Cerrar">×</button>
			<h2 id="tq-modal-t">Tu cotización</h2>
			<p class="tq-sub">Cuando envíes tu solicitud, te respondemos por correo a la brevedad (en horario hábil).</p>
			<div data-tq-modal-lines></div>
			<div class="tq-acts">
				<button type="button" class="btn btn-out" data-tq-close>Seguir mirando</button>
				<a class="btn btn-dark" data-tq-continue href="<?php echo esc_url( get_permalink( (int) get_option( 'tq_page_id' ) ) ); ?>">Continuar con la cotización</a>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ página del cotizador */

	public static function regions() {
		return WC()->countries->get_states( 'CL' );
	}

	public static function shortcode_page() {
		ob_start();
		if ( isset( $_GET['enviada'] ) ) {
			$n = sanitize_text_field( wp_unslash( $_GET['enviada'] ) );
			?>
			<div class="tq-done">
				<div class="tq-ok">✓</div>
				<h2>¡Solicitud enviada!</h2>
				<p>Tu solicitud <b><?php echo esc_html( $n ); ?></b> llegó bien. Te enviaremos la cotización por correo a la brevedad (horario hábil).</p>
				<a class="btn btn-red" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Seguir mirando</a>
			</div>
			<?php
			return ob_get_clean();
		}
		$items = self::items();
		$err   = isset( $_GET['tq_error'] );
		?>
		<div class="tq-page">
			<p class="tq-lead">Déjanos tus datos y te mandamos la cotización formal por correo a la brevedad (en horario hábil).</p>
			<div data-tq-page-lines><?php echo self::lines_html( $items ); // phpcs:ignore ?></div>
			<?php if ( $items ) : ?>
			<form class="tq-form" method="post" novalidate data-tq-form>
				<?php wp_nonce_field( 'tq_submit', 'tq_nonce_f' ); ?>
				<input type="hidden" name="tq_submit" value="1">
				<p class="tq-hp"><label>No llenar <input name="tq_web" tabindex="-1" autocomplete="off"></label></p>
				<h2>Tus datos de contacto</h2>
				<?php if ( $err ) : ?><p class="tq-alert">Revisa los campos marcados e inténtalo de nuevo.</p><?php endif; ?>
				<div class="tq-grid">
					<?php
					self::field( 'nombre', 'Nombre', true, 'text', 'given-name' );
					self::field( 'apellidos', 'Apellidos', true, 'text', 'family-name' );
					self::field( 'rut', 'RUT', true, 'text', '', '12.345.678-9' );
					self::field( 'empresa', 'Empresa', false, 'text', 'organization' );
					?>
					<div class="tq-f"><label for="tq-region">Región <em>*</em></label>
						<select id="tq-region" name="region" required><option value="">Selecciona tu región</option>
						<?php foreach ( self::regions() as $c => $n ) : ?><option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $n ); ?></option><?php endforeach; ?>
						</select><span class="tq-msg">Selecciona una región.</span></div>
					<?php
					self::field( 'telefono', 'Teléfono', true, 'tel', 'tel', '+56 9 1234 5678' );
					self::field( 'email', 'Correo electrónico', true, 'email', 'email' );
					?>
					<div class="tq-f tq-full"><label for="tq-com">Comentarios <small>(opcional)</small></label><textarea id="tq-com" name="comentarios" rows="4"></textarea></div>
				</div>
				<button type="submit" class="btn btn-dark">Solicitar cotización</button>
			</form>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function field( $name, $label, $req, $type = 'text', $ac = '', $ph = '' ) {
		printf(
			'<div class="tq-f"><label for="tq-%1$s">%2$s %3$s</label><input id="tq-%1$s" name="%1$s" type="%4$s"%5$s%6$s%7$s%8$s><span class="tq-msg">Revisa este campo.</span></div>',
			esc_attr( $name ), esc_html( $label ), $req ? '<em>*</em>' : '<small>(opcional)</small>', esc_attr( $type ),
			$req ? ' required' : '', $ac ? ' autocomplete="' . esc_attr( $ac ) . '"' : '', $ph ? ' placeholder="' . esc_attr( $ph ) . '"' : '',
			'rut' === $name ? ' data-rut' : ''
		);
	}

	public static function lines_html( $items ) {
		if ( ! $items ) {
			return '<div class="tq-empty"><p>Tu cotizador está vacío. En cada producto encontrarás el botón “Agregar al cotizador”.</p><a class="btn btn-red" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Ver productos</a></div>';
		}
		$h = '<div class="tq-lines">';
		foreach ( $items as $pid => $qty ) {
			$p = wc_get_product( $pid );
			$h .= '<div class="tq-line" data-id="' . (int) $pid . '">'
				. '<a href="' . esc_url( get_permalink( $pid ) ) . '">' . $p->get_image( 'woocommerce_thumbnail' ) . '</a>'
				. '<div class="tq-nm"><a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( $p->get_name() ) . '</a>'
				. ( $p->get_price() && TQ_Settings::get( 'show_prices' ) && ! TQ_Settings::quote_only() ? '<div class="tq-u">' . wc_price( wc_get_price_excluding_tax( $p ) ) . ' + IVA c/u</div>' : '' ) . '</div>'
				. '<div class="tq-qty"><button type="button" data-step="-1" aria-label="Menos">−</button><input type="number" min="1" max="9999" value="' . (int) $qty . '" aria-label="Cantidad"><button type="button" data-step="1" aria-label="Más">+</button></div>'
				. '<button type="button" class="tq-rm" aria-label="Quitar">×</button></div>';
		}
		return $h . '</div>';
	}

	/* ------------------------------------------------------------------ envío */

	public static function rut_ok( $v ) {
		$v = strtoupper( preg_replace( '/[.\s-]/', '', (string) $v ) );
		if ( ! preg_match( '/^\d{7,8}[0-9K]$/', $v ) ) return false;
		$b = substr( $v, 0, -1 ); $d = substr( $v, -1 ); $s = 0; $m = 2;
		for ( $i = strlen( $b ) - 1; $i >= 0; $i-- ) { $s += (int) $b[ $i ] * $m; $m = 7 === $m ? 2 : $m + 1; }
		$r = 11 - ( $s % 11 );
		$dv = 11 === $r ? '0' : ( 10 === $r ? 'K' : (string) $r );
		return $dv === $d;
	}

	public static function handle_submit() {
		if ( empty( $_POST['tq_submit'] ) ) return;
		if ( ! isset( $_POST['tq_nonce_f'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tq_nonce_f'] ) ), 'tq_submit' ) ) return;
		$page = get_permalink( (int) get_option( 'tq_page_id' ) );
		if ( ! empty( $_POST['tq_web'] ) ) { wp_safe_redirect( add_query_arg( 'enviada', 'OK', $page ) ); exit; }
		$in = wp_unslash( $_POST );
		$d = array();
		foreach ( array( 'nombre', 'apellidos', 'rut', 'empresa', 'para_cuando', 'region', 'telefono', 'email' ) as $k ) {
			$d[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
		$d['comentarios'] = sanitize_textarea_field( $in['comentarios'] ?? '' );
		$items = self::items();
		$ok = $items && $d['nombre'] && $d['apellidos'] && self::rut_ok( $d['rut'] ) && is_email( $d['email'] )
			&& strlen( preg_replace( '/\D/', '', $d['telefono'] ) ) >= 8 && isset( self::regions()[ $d['region'] ] );
		if ( ! $ok ) { wp_safe_redirect( add_query_arg( 'tq_error', 1, $page ) ); exit; }

		$num = 'COT-' . wp_date( 'ymd' ) . '-' . strtoupper( wp_generate_password( 4, false ) );
		$rows = array(); $txt = array(); $ctx = array();
		foreach ( $items as $pid => $qty ) {
			$p = wc_get_product( $pid );
			$price = $p->get_price() ? wp_strip_all_tags( wc_price( wc_get_price_excluding_tax( $p ) ) ) . ' + IVA c/u' : 'sin precio publicado';
			$rows[] = array( 'id' => $pid, 'name' => $p->get_name(), 'sku' => $p->get_sku(), 'qty' => $qty, 'price' => $price );
			$txt[]  = $qty . ' × ' . $p->get_name() . ( $p->get_sku() ? ' (SKU ' . $p->get_sku() . ')' : '' ) . ' — ' . $price;
			$ctx[]  = $qty . ' × ' . $p->get_name() . ( $p->get_sku() ? ' (SKU ' . $p->get_sku() . ')' : '' ) . ( TQ_Settings::quote_only() ? '' : ' — ' . $price );
		}
		$region = self::regions()[ $d['region'] ];
		$post_id = wp_insert_post( array(
			'post_type' => self::CPT, 'post_status' => 'publish',
			'post_title' => $num . ' — ' . $d['nombre'] . ' ' . $d['apellidos'] . ( $d['empresa'] ? ' (' . $d['empresa'] . ')' : '' ),
		) );
		update_post_meta( $post_id, '_tq_data', $d + array( 'region_nombre' => $region, 'numero' => $num ) );
		update_post_meta( $post_id, '_tq_items', $rows );

		$body = "Nueva solicitud de cotización $num\n\n"
			. "Nombre: {$d['nombre']} {$d['apellidos']}\nRUT: {$d['rut']}\nEmpresa: {$d['empresa']}\nRegión: $region\n"
			. "Teléfono: {$d['telefono']}\nCorreo: {$d['email']}\n\nProductos:\n" . implode( "\n", $txt )
			. ( $d['comentarios'] ? "\n\nComentarios:\n{$d['comentarios']}" : '' )
			. "\n\nVer en el panel: " . admin_url( 'post.php?post=' . $post_id . '&action=edit' );
		$to = array_filter( array_map( 'trim', explode( ',', (string) TQ_Settings::get( 'quote_emails' ) ) ) );
		wp_mail( $to ?: get_option( 'admin_email' ), "Cotización $num — {$d['nombre']} {$d['apellidos']}", $body, array( 'Reply-To: ' . $d['nombre'] . ' <' . $d['email'] . '>' ) );
		wp_mail( $d['email'], 'Recibimos tu solicitud de cotización ' . $num,
			"Hola {$d['nombre']},\n\nRecibimos tu solicitud $num. Te enviaremos la cotización a la brevedad (horario hábil).\n\nProductos:\n" . implode( "\n", $ctx ) . "\n\n" . get_bloginfo( 'name' ) );
		self::save( array() );
		wp_safe_redirect( add_query_arg( 'enviada', rawurlencode( $num ), $page ) );
		exit;
	}
}
