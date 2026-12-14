<?php
/**
 * Tema Trafex.
 */
defined( 'ABSPATH' ) || exit;

define( 'TFX_VER', '1.0.0' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 600, 'single_image_width' => 900, 'product_grid' => array( 'default_columns' => 4, 'default_rows' => 6 ) ) );
	register_nav_menus( array( 'footer_help' => 'Pie de página: Ayuda' ) );
} );

/* ---------------------------------------------------------------- assets */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'trafex', get_stylesheet_uri(), array(), TFX_VER );
	wp_enqueue_script( 'trafex', get_template_directory_uri() . '/assets/theme.js', array(), TFX_VER, true );
	wp_dequeue_style( 'wc-blocks-style' );
	if ( function_exists( 'is_woocommerce' ) && ! is_woocommerce() && ! is_cart() && ! is_checkout() && ! is_account_page() ) {
		wp_dequeue_style( 'woocommerce-general' );
	}
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
	wp_enqueue_script( 'wc-cart-fragments' );
}, 20 );
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_action( 'wp_head', function () {
	echo '<link rel="icon" type="image/png" href="' . esc_url( get_template_directory_uri() . '/assets/img/favicon.png' ) . '">' . "\n";
	echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/source-sans-3-latin-400-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 2 );

/* ---------------------------------------------------------------- textos editables (Apariencia → Personalizar → Trafex) */
function tfx_opt( $k ) {
	$d = array(
		'tfx_topbar'      => '🚚 Despacho express a todo Chile',
		'tfx_phone'       => '[TELÉFONO]',
		'tfx_phone_link'  => '+56900000000',
		'tfx_email'       => 'ventas@trafex.cl',
		'tfx_address'     => '[DIRECCIÓN]',
		'tfx_hero_title'  => 'Señaliza tu obra, calle o estacionamiento <span>sin complicarte</span>',
		'tfx_hero_text'   => 'Tachas, conos, barreras y señales listas para despacho. Cómpralas en minutos o pídenos una cotización y te asesoramos gratis.',
		'tfx_footer_text' => 'Te ayudamos a señalizar tu obra, calle o estacionamiento. Compra o cotiza en línea y te lo llevamos a todo Chile.',
	);
	return get_theme_mod( $k, $d[ $k ] ?? '' );
}
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'tfx', array( 'title' => 'Trafex: textos y contacto', 'priority' => 30 ) );
	$fields = array(
		'tfx_topbar' => 'Barra superior', 'tfx_phone' => 'Teléfono (como se muestra)', 'tfx_phone_link' => 'Teléfono (para llamar, ej. +56912345678)',
		'tfx_email' => 'Correo de ventas', 'tfx_address' => 'Dirección', 'tfx_hero_title' => 'Título del inicio', 'tfx_hero_text' => 'Texto del inicio', 'tfx_footer_text' => 'Texto del pie de página',
	);
	foreach ( $fields as $k => $label ) {
		$c->add_setting( $k, array( 'default' => tfx_opt( $k ), 'sanitize_callback' => 'tfx_hero_title' === $k ? 'wp_kses_post' : 'sanitize_text_field' ) );
		$c->add_control( $k, array( 'label' => $label, 'section' => 'tfx', 'type' => in_array( $k, array( 'tfx_hero_text', 'tfx_footer_text' ), true ) ? 'textarea' : 'text' ) );
	}
} );

/* ---------------------------------------------------------------- categorías del menú */
function tfx_categories() {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0, 'orderby' => 'term_order' ) );
	return is_wp_error( $terms ) ? array() : array_values( array_filter( $terms, function ( $t ) { return 'uncategorized' !== $t->slug && 'sin-categorizar' !== $t->slug; } ) );
}
function tfx_cat_img( $term, $size = 'woocommerce_thumbnail' ) {
	$id = get_term_meta( $term->term_id, 'thumbnail_id', true );
	return $id ? wp_get_attachment_image_url( $id, $size ) : wc_placeholder_img_src( $size );
}

/* ---------------------------------------------------------------- WooCommerce: estructura */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_filter( 'woocommerce_show_page_title', '__return_false' );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
add_filter( 'loop_shop_per_page', function () { return 24; } );
add_filter( 'woocommerce_breadcrumb_defaults', function ( $d ) { $d['delimiter'] = ' / '; $d['home'] = 'Inicio'; return $d; } );

// Botones con el texto de Offispace adaptado.
add_filter( 'woocommerce_product_add_to_cart_text', function ( $t, $p ) { return $p->is_purchasable() && $p->is_in_stock() ? 'Agregar al carro' : 'Ver producto'; }, 10, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', function () { return 'Agregar al carro'; } );
// Sin etiquetas de stock.
add_filter( 'woocommerce_get_stock_html', '__return_empty_string' );
// Sin etiqueta de oferta.
add_filter( 'woocommerce_sale_flash', '__return_empty_string' );

// Al agregar al carro, abrir el carro lateral (no redirigir).
add_filter( 'woocommerce_add_to_cart_redirect', '__return_false' );
add_filter( 'pre_option_woocommerce_cart_redirect_after_add', function () { return 'no'; } );
add_filter( 'pre_option_woocommerce_enable_ajax_add_to_cart', function () { return 'yes'; } );

// Contador del carro en el encabezado (se actualiza con fragments).
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['span[data-count-cart]'] = '<span class="n" data-count-cart>' . (int) WC()->cart->get_cart_contents_count() . '</span>';
	return $f;
} );

/* ---------------------------------------------------------------- ficha de producto */
// "Complétalo con": productos de venta cruzada (Productos → Productos vinculados → Ventas cruzadas).
function tfx_complement( $product ) {
	$ids = $product->get_cross_sell_ids();
	if ( ! $ids ) return;
	$c = wc_get_product( $ids[0] );
	if ( ! $c ) return;
	$cat = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	$why = in_array( 'senales', (array) $cat, true ) ? 'Agrega el poste para instalarla' : 'Necesario para instalarlas';
	echo '<div class="plus">' . $c->get_image( 'woocommerce_thumbnail' ) . '<div class="t"><small>Complétalo con · ' . esc_html( $why ) . '</small><a href="' . esc_url( $c->get_permalink() ) . '">' . esc_html( $c->get_name() ) . '</a></div>';
	if ( $c->is_purchasable() ) {
		echo '<a href="' . esc_url( $c->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . (int) $c->get_id() . '" class="btn btn-out add_to_cart_button ajax_add_to_cart">Agregar</a>';
	} else {
		echo '<button type="button" class="tq-add btn btn-out" data-product="' . (int) $c->get_id() . '">Cotizar</button>';
	}
	echo '</div>';
}
add_filter( 'woocommerce_product_tabs', function ( $tabs ) { unset( $tabs['reviews'], $tabs['additional_information'] ); return $tabs; }, 98 );

/* ---------------------------------------------------------------- checkout: pago pendiente mientras no haya Webpay */
add_action( 'woocommerce_review_order_before_submit', function () {
	$gws = WC()->payment_gateways ? WC()->payment_gateways->get_available_payment_gateways() : array();
	if ( isset( $gws['bacs'] ) && count( $gws ) === 1 ) {
		echo '<div class="tfx-pending-pay"><b>Pago:</b> al confirmar te enviamos el detalle y los datos para pagar. El pago en línea estará disponible pronto.</div>';
	}
} );
add_filter( 'woocommerce_order_button_text', function () { return 'Confirmar pedido'; } );

/* ---------------------------------------------------------------- utilidades de plantilla */
function tfx_icon( $name ) {
	$i = array(
		'search' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
		'phone'  => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>',
		'quote'  => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>',
		'cart'   => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.6L22 7H6"/></svg>',
		'menu'   => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>',
	);
	return $i[ $name ] ?? '';
}
function tfx_quote_url() {
	$id = (int) get_option( 'tq_page_id' );
	return $id ? get_permalink( $id ) : home_url( '/cotizador/' );
}
