<?php
defined( 'ABSPATH' ) || exit;

/**
 * Configuración inicial en un clic (WooCommerce → Configurar Trafex):
 * moneda CLP, IVA 19%, despacho por %, pago por transferencia mientras no haya Webpay,
 * páginas de información y catálogo inicial con fotos.
 * También: formularios de contacto y distribuidores ([tq_form tipo="contacto"|"distribuidores"]).
 */
class TQ_Setup {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 61 );
		add_action( 'admin_post_tq_setup', array( __CLASS__, 'run' ) );
		add_shortcode( 'tq_form', array( __CLASS__, 'form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'form_submit' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', 'Configurar Trafex', 'Configurar Trafex', 'manage_woocommerce', 'tq-setup', array( __CLASS__, 'page' ) );
	}

	public static function page() {
		$done = get_option( 'tq_setup_done' );
		?>
		<div class="wrap"><h1>Configurar Trafex</h1>
		<?php if ( isset( $_GET['ok'] ) ) : ?><div class="notice notice-success"><p>Listo. La tienda quedó configurada.</p></div><?php endif; ?>
		<p>Deja la tienda lista en un paso: pesos chilenos sin decimales, IVA 19% (precios ingresados sin IVA), despacho por % según región, pago por transferencia mientras se conecta Webpay, carro y checkout clásicos, páginas de información y el catálogo inicial con fotos.</p>
		<p>Se puede ejecutar más de una vez: no duplica productos ni páginas.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'tq_setup' ); ?><input type="hidden" name="action" value="tq_setup">
			<p><label><input type="checkbox" name="catalog" value="1" <?php checked( ! $done ); ?>> Cargar el catálogo inicial (categorías y productos con fotos)</label></p>
			<?php submit_button( $done ? 'Volver a aplicar la configuración' : 'Configurar la tienda' ); ?>
		</form></div>
		<?php
	}

	public static function run() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'tq_setup' ) ) wp_die( 'No autorizado' );
		self::apply( ! empty( $_POST['catalog'] ) );
		wp_safe_redirect( admin_url( 'admin.php?page=tq-setup&ok=1' ) );
		exit;
	}

	public static function apply( $catalog = true ) {
		@set_time_limit( 300 ); // phpcs:ignore
		self::settings();
		self::tax();
		self::shipping();
		self::payments();
		self::pages();
		if ( $catalog ) self::catalog();
		self::spanish();
		update_option( 'tq_setup_done', time() );
	}

	/** Descarga el español de Chile para WordPress, WooCommerce y el tema (si el servidor tiene internet). */
	private static function spanish() {
		try {
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
			wp_download_language_pack( 'es_CL' );
			update_option( 'WPLANG', 'es_CL' );
			wp_clean_update_cache();
			wp_update_plugins();
			wp_update_themes();
			$up = new Language_Pack_Upgrader( new Automatic_Upgrader_Skin() );
			$up->bulk_upgrade();
		} catch ( \Throwable $e ) { // phpcs:ignore
		}
	}

	private static function settings() {
		$o = array(
			'woocommerce_default_country' => 'CL:CL-RM', 'woocommerce_currency' => 'CLP', 'woocommerce_currency_pos' => 'left',
			'woocommerce_price_thousand_sep' => '.', 'woocommerce_price_decimal_sep' => ',', 'woocommerce_price_num_decimals' => '0',
			'woocommerce_allowed_countries' => 'specific', 'woocommerce_specific_allowed_countries' => array( 'CL' ),
			'woocommerce_ship_to_countries' => 'specific', 'woocommerce_specific_ship_to_countries' => array( 'CL' ),
			'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'no', 'woocommerce_tax_display_shop' => 'excl',
			'woocommerce_tax_display_cart' => 'excl', 'woocommerce_tax_total_display' => 'itemized', 'woocommerce_tax_based_on' => 'base',
			'woocommerce_price_display_suffix' => '', 'woocommerce_enable_reviews' => 'no', 'woocommerce_manage_stock' => 'no',
			'woocommerce_enable_ajax_add_to_cart' => 'yes', 'woocommerce_cart_redirect_after_add' => 'no',
			'woocommerce_enable_guest_checkout' => 'yes', 'woocommerce_enable_checkout_login_reminder' => 'no',
			'woocommerce_coming_soon' => 'no', 'woocommerce_dimension_unit' => 'cm', 'woocommerce_weight_unit' => 'kg',
			'timezone_string' => 'America/Santiago', 'date_format' => 'd/m/Y', 'WPLANG' => 'es_CL', 'blogdescription' => 'Seguridad vial con despacho a todo Chile',
		);
		foreach ( $o as $k => $v ) update_option( $k, $v );
		update_option( 'permalink_structure', '/%postname%/' );
		update_option( 'woocommerce_permalinks', array( 'product_base' => 'producto', 'category_base' => 'categoria', 'tag_base' => 'etiqueta', 'attribute_base' => '', 'use_verbose_page_rules' => false ) );
	}

	private static function tax() {
		global $wpdb;
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT tax_rate_id FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_country=%s AND tax_rate_name=%s", 'CL', 'IVA' ) );
		if ( ! $exists ) {
			WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'CL', 'tax_rate_state' => '', 'tax_rate' => '19.0000', 'tax_rate_name' => 'IVA', 'tax_rate_priority' => 1, 'tax_rate_compound' => 0, 'tax_rate_shipping' => 1, 'tax_rate_order' => 0, 'tax_rate_class' => '' ) );
		}
	}

	private static function shipping() {
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			if ( 'Chile' === $z['zone_name'] ) return;
		}
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'Chile' );
		$zone->set_zone_order( 0 );
		$zone->add_location( 'CL', 'country' );
		$zone->save();
		$zone->add_shipping_method( 'tq_porcentaje' );
	}

	private static function payments() {
		$bacs = get_option( 'woocommerce_bacs_settings', array() );
		$bacs = array_merge( (array) $bacs, array(
			'enabled' => 'yes', 'title' => 'Transferencia bancaria',
			'description' => 'Al confirmar te enviamos por correo el detalle del pedido y los datos para transferir. Despachamos una vez confirmado el pago.',
			'instructions' => 'Te contactaremos con los datos para el pago. Despachamos una vez confirmado.',
		) );
		update_option( 'woocommerce_bacs_settings', $bacs );
		foreach ( array( 'cod', 'cheque' ) as $g ) {
			$s = (array) get_option( "woocommerce_{$g}_settings", array() ); $s['enabled'] = 'no'; update_option( "woocommerce_{$g}_settings", $s );
		}
	}

	private static function mkpage( $slug, $title, $content ) {
		$p = get_page_by_path( $slug );
		if ( $p ) return $p->ID;
		return wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content ) );
	}

	private static function pages() {
		// Carro y checkout clásicos (los campos de RUT y factura usan el checkout clásico).
		foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $k => $sc ) {
			$id = wc_get_page_id( $k );
			if ( $id > 0 ) wp_update_post( array( 'ID' => $id, 'post_content' => '<!-- wp:shortcode -->' . $sc . '<!-- /wp:shortcode -->' ) );
		}
		$shop = wc_get_page_id( 'shop' );
		if ( $shop > 0 ) wp_update_post( array( 'ID' => $shop, 'post_title' => 'Todos los productos', 'post_name' => 'productos' ) );
		$cart = wc_get_page_id( 'cart' ); if ( $cart > 0 ) wp_update_post( array( 'ID' => $cart, 'post_title' => 'Tu carro', 'post_name' => 'carro' ) );
		$co = wc_get_page_id( 'checkout' ); if ( $co > 0 ) wp_update_post( array( 'ID' => $co, 'post_title' => 'Finalizar compra', 'post_name' => 'checkout' ) );

		$qid = (int) get_option( 'tq_page_id' );
		if ( ! $qid || ! get_post( $qid ) ) { $qid = self::mkpage( 'cotizador', 'Tu cotización', '[tq_cotizador]' ); update_option( 'tq_page_id', $qid ); }
		else { wp_update_post( array( 'ID' => $qid, 'post_title' => 'Tu cotización' ) ); }

		$home = self::mkpage( 'inicio', 'Inicio', '' );
		update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $home );

		$rows = '';
		$st = WC()->countries->get_states( 'CL' );
		foreach ( (array) TQ_Settings::get( 'ship_regions' ) as $code => $r ) {
			if ( isset( $st[ $code ] ) && '' !== $r['pct'] ) $rows .= '<tr><td>' . esc_html( $st[ $code ] ) . '</td><td>' . esc_html( $r['pct'] ) . '% del neto</td><td>' . esc_html( $r['dias'] ) . '</td></tr>';
		}
		self::mkpage( 'despacho', 'Despacho', '<p>Despachamos a todo Chile. El costo es un porcentaje del valor neto de tu compra según la región, con un mínimo de $' . number_format( (int) TQ_Settings::get( 'ship_min' ), 0, ',', '.' ) . ' + IVA. Puedes calcularlo en cada producto.</p><table><thead><tr><th>Región</th><th>Costo</th><th>Plazo</th></tr></thead><tbody>' . $rows . '</tbody></table><p><small>Los plazos corren desde la confirmación del pago.</small></p>' );
		self::mkpage( 'quienes-somos', 'Quiénes somos', '<p>Trafex vende productos de seguridad vial para empresas, constructoras, municipios, instituciones y particulares en todo Chile: tachas, tachones, conos, delineadores, barreras, señales y pegamentos para instalarlos.</p><p>Puedes comprar en línea o pedir una cotización formal, y calcular el costo del despacho en cada producto.</p><p>[TEXTO POR COMPLETAR]</p>' );
		self::mkpage( 'contacto', 'Contacto', '<p>Escríbenos y te respondemos a la brevedad en horario hábil.</p>[tq_form tipo="contacto"]' );
		self::mkpage( 'distribuidores', 'Sé distribuidor', '<p>¿Vendes productos de seguridad vial o ferretería? Cuéntanos sobre tu empresa y te contactamos con condiciones para distribuidores.</p>[tq_form tipo="distribuidores"]' );
		self::mkpage( 'terminos-y-condiciones', 'Términos y condiciones', '<h2>Precios</h2><p>Los precios se muestran en pesos chilenos. El valor “+ IVA” es neto; el total con IVA se indica junto a cada precio y en el resumen de compra.</p><h2>Pedidos y pago</h2><p>Al confirmar un pedido te enviamos por correo el detalle y los datos para pagar. El pedido se despacha una vez confirmado el pago.</p><h2>Cotizaciones</h2><p>Las cotizaciones se envían por correo y tienen la vigencia indicada en cada una.</p><h2>Despacho</h2><p>El costo y plazo de despacho dependen de la región de entrega. Ver <a href="/despacho/">despacho</a>.</p><h2>Cambios y devoluciones</h2><p>[TEXTO POR COMPLETAR]</p>' );
		flush_rewrite_rules();
	}

	private static function catalog() {
		$file = TQ_DIR . 'catalogo/catalogo.json';
		if ( ! file_exists( $file ) ) return;
		$data = json_decode( file_get_contents( $file ), true ); // phpcs:ignore
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$cat_ids = array();
		foreach ( $data['categorias'] as $i => $c ) {
			$t = term_exists( $c['slug'], 'product_cat' );
			if ( ! $t ) $t = wp_insert_term( $c['nombre'], 'product_cat', array( 'slug' => $c['slug'], 'description' => $c['intro'] ) );
			$tid = (int) ( is_array( $t ) ? $t['term_id'] : $t );
			$cat_ids[ $c['slug'] ] = $tid;
			update_term_meta( $tid, 'order', $i );
			if ( 'sin-foto' !== $c['img'] && ! get_term_meta( $tid, 'thumbnail_id', true ) ) {
				$aid = self::image( $c['img'] ); if ( $aid ) update_term_meta( $tid, 'thumbnail_id', $aid );
			}
		}
		$ids = array();
		foreach ( $data['productos'] as $i => $p ) {
			$existing = get_page_by_path( $p['slug'], OBJECT, 'product' );
			$prod = $existing ? wc_get_product( $existing->ID ) : new WC_Product_Simple();
			if ( ! $existing ) {
				$prod->set_name( $p['nombre'] );
				$prod->set_slug( $p['slug'] );
				$prod->set_status( 'publish' );
				$prod->set_short_description( $p['descripcion'] );
				$prod->set_description( '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $p['specs'] ) ) . '</li></ul>' );
				$prod->set_regular_price( $p['precio'] ? (string) $p['precio'] : '' );
				$prod->set_sku( 'TFX-' . ( 101 + $i ) );
				$prod->set_featured( ! empty( $p['destacado'] ) );
				$prod->set_menu_order( $i );
				$prod->set_tax_status( 'taxable' );
				$prod->set_category_ids( array( $cat_ids[ $p['cat'] ] ) );
				if ( 'sin-foto' !== $p['img'] ) { $aid = self::image( $p['img'] ); if ( $aid ) $prod->set_image_id( $aid ); }
				if ( ! empty( $p['grupo'] ) ) { $prod->update_meta_data( '_tq_grupo', $p['grupo'] ); $prod->update_meta_data( '_tq_color', $p['color'] ?? '' ); }
				$prod->save();
			}
			$ids[ $p['slug'] ] = $prod->get_id();
		}
		foreach ( $data['productos'] as $p ) {
			if ( ! empty( $p['complemento'] ) && isset( $ids[ $p['complemento'] ] ) ) {
				$prod = wc_get_product( $ids[ $p['slug'] ] );
				if ( ! $prod->get_cross_sell_ids() ) { $prod->set_cross_sell_ids( array( $ids[ $p['complemento'] ] ) ); $prod->save(); }
			}
		}
	}

	private static function image( $key ) {
		static $cache = array();
		if ( isset( $cache[ $key ] ) ) return $cache[ $key ];
		$found = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_tq_src', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $found ) return $cache[ $key ] = $found[0];
		$src = TQ_DIR . 'catalogo/img/' . $key . '.webp';
		if ( ! file_exists( $src ) ) return 0;
		$up = wp_upload_bits( $key . '.webp', null, file_get_contents( $src ) ); // phpcs:ignore
		if ( ! empty( $up['error'] ) ) return 0;
		$aid = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $key, 'post_status' => 'inherit' ), $up['file'] );
		wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $up['file'] ) );
		update_post_meta( $aid, '_tq_src', $key );
		return $cache[ $key ] = $aid;
	}

	/* ---------------------------------------------------------------- formularios simples */

	public static function form( $atts ) {
		$tipo = ( 'distribuidores' === ( $atts['tipo'] ?? '' ) ) ? 'distribuidores' : 'contacto';
		if ( isset( $_GET['enviado'] ) ) {
			return '<div class="tq-done"><div class="tq-ok">✓</div><h2>¡Mensaje enviado!</h2><p>Gracias por escribirnos. Te responderemos a la brevedad en horario hábil.</p></div>';
		}
		$f = 'contacto' === $tipo
			? array( 'nombre' => array( 'Nombre', 1, 'text' ), 'email' => array( 'Correo electrónico', 1, 'email' ), 'telefono' => array( 'Teléfono', 0, 'tel' ), 'empresa' => array( 'Empresa', 0, 'text' ), 'mensaje' => array( 'Mensaje', 1, 'textarea' ) )
			: array( 'empresa' => array( 'Empresa', 1, 'text' ), 'rut_empresa' => array( 'RUT empresa', 1, 'text' ), 'nombre' => array( 'Nombre de contacto', 1, 'text' ), 'ciudad' => array( 'Ciudad', 1, 'text' ), 'telefono' => array( 'Teléfono', 1, 'tel' ), 'email' => array( 'Correo electrónico', 1, 'email' ), 'mensaje' => array( 'Cuéntanos sobre tu negocio', 0, 'textarea' ) );
		ob_start();
		?>
		<form class="tq-form" method="post" data-tq-form novalidate>
			<?php wp_nonce_field( 'tq_form', 'tq_form_nonce' ); ?>
			<input type="hidden" name="tq_form" value="<?php echo esc_attr( $tipo ); ?>">
			<p class="tq-hp"><label>No llenar <input name="tq_web" tabindex="-1" autocomplete="off"></label></p>
			<?php if ( isset( $_GET['tq_error'] ) ) : ?><p class="tq-alert">Revisa los campos marcados e inténtalo de nuevo.</p><?php endif; ?>
			<div class="tq-grid">
			<?php foreach ( $f as $k => $d ) : ?>
				<div class="tq-f<?php echo 'textarea' === $d[2] ? ' tq-full' : ''; ?>"><label for="tf-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $d[0] ); ?> <?php echo $d[1] ? '<em>*</em>' : '<small>(opcional)</small>'; ?></label>
				<?php if ( 'textarea' === $d[2] ) : ?><textarea id="tf-<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $k ); ?>" rows="4"<?php echo $d[1] ? ' required' : ''; ?>></textarea>
				<?php else : ?><input id="tf-<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $k ); ?>" type="<?php echo esc_attr( $d[2] ); ?>"<?php echo $d[1] ? ' required' : ''; ?><?php echo 'rut_empresa' === $k ? ' data-rut' : ''; ?>><?php endif; ?>
				<span class="tq-msg">Revisa este campo.</span></div>
			<?php endforeach; ?>
			</div>
			<button type="submit" class="btn btn-red">Enviar</button>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function form_submit() {
		if ( empty( $_POST['tq_form'] ) || empty( $_POST['tq_form_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tq_form_nonce'] ) ), 'tq_form' ) ) return;
		$ref  = isset( $_POST['_wp_http_referer'] ) ? home_url( wp_parse_url( sanitize_text_field( wp_unslash( $_POST['_wp_http_referer'] ) ), PHP_URL_PATH ) ) : home_url( '/' );
		$back = remove_query_arg( array( 'enviado', 'tq_error' ), $ref );
		if ( ! empty( $_POST['tq_web'] ) ) { wp_safe_redirect( add_query_arg( 'enviado', 1, $back ) ); exit; }
		$tipo = 'distribuidores' === $_POST['tq_form'] ? 'distribuidores' : 'contacto';
		$in = wp_unslash( $_POST ); $lines = array();
		foreach ( array( 'empresa', 'rut_empresa', 'nombre', 'ciudad', 'telefono', 'email', 'mensaje' ) as $k ) {
			if ( isset( $in[ $k ] ) && '' !== trim( $in[ $k ] ) ) $lines[ $k ] = 'mensaje' === $k ? sanitize_textarea_field( $in[ $k ] ) : sanitize_text_field( $in[ $k ] );
		}
		if ( empty( $lines['nombre'] ) || empty( $lines['email'] ) || ! is_email( $lines['email'] ) || ( 'contacto' === $tipo && empty( $lines['mensaje'] ) ) ) {
			wp_safe_redirect( add_query_arg( 'tq_error', 1, $back ) ); exit;
		}
		$body = ( 'contacto' === $tipo ? "Nuevo mensaje de contacto\n\n" : "Nueva solicitud de distribuidor\n\n" );
		foreach ( $lines as $k => $v ) $body .= ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . $v . "\n";
		$to = array_filter( array_map( 'trim', explode( ',', (string) TQ_Settings::get( 'quote_emails' ) ) ) );
		wp_mail( $to ?: get_option( 'admin_email' ), ( 'contacto' === $tipo ? 'Contacto web — ' : 'Distribuidor — ' ) . $lines['nombre'], $body, array( 'Reply-To: ' . $lines['email'] ) );
		wp_safe_redirect( add_query_arg( 'enviado', 1, $back ) ); exit;
	}
}
