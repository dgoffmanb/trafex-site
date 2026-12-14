<?php get_header();
$cats = tfx_categories();
$hero = array_slice( array_filter( $cats, function ( $t ) { return get_term_meta( $t->term_id, 'thumbnail_id', true ); } ), 0, 4 );
$featured = wc_get_products( array( 'featured' => true, 'limit' => 8, 'status' => 'publish' ) );
if ( count( $featured ) < 8 ) {
	$more = wc_get_products( array( 'limit' => 8 - count( $featured ), 'status' => 'publish', 'exclude' => array_map( function ( $p ) { return $p->get_id(); }, $featured ), 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	$featured = array_merge( $featured, $more );
}
?>
<section class="hero"><div class="wrap">
	<div>
		<h1><?php echo wp_kses_post( tfx_opt( 'tfx_hero_title' ) ); ?></h1>
		<p><?php echo esc_html( tfx_opt( 'tfx_hero_text' ) ); ?></p>
		<div class="ctas"><a class="btn btn-red" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver productos</a><a class="btn btn-out hero-out" href="<?php echo esc_url( tfx_quote_url() ); ?>">Cotiza aquí</a></div>
	</div>
	<div class="hero-imgs">
		<?php foreach ( $hero as $t ) : ?><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><img src="<?php echo esc_url( tfx_cat_img( $t ) ); ?>" alt="<?php echo esc_attr( $t->name ); ?>" width="600" height="600"><span><?php echo esc_html( $t->name ); ?></span></a><?php endforeach; ?>
	</div>
</div></section>

<section class="sec"><div class="wrap">
	<div class="sec-h"><h2>Categorías</h2><a class="link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver todo →</a></div>
	<div class="cats">
	<?php foreach ( $cats as $t ) : ?>
		<a class="cat" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><img src="<?php echo esc_url( tfx_cat_img( $t ) ); ?>" alt="" width="76" height="76" loading="lazy"><span><b><?php echo esc_html( $t->name ); ?></b><small><?php echo (int) $t->count; ?> productos →</small></span></a>
	<?php endforeach; ?>
	</div>
</div></section>

<section class="sec band"><div class="wrap">
	<div class="sec-h"><h2>Lo más vendido</h2><a class="link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver todo →</a></div>
	<div class="grid">
	<?php foreach ( $featured as $p ) { $GLOBALS['product'] = $p; $GLOBALS['post'] = get_post( $p->get_id() ); setup_postdata( $GLOBALS['post'] ); wc_get_template_part( 'content', 'product' ); } wp_reset_postdata(); ?>
	</div>
</div></section>

<section class="sec"><div class="wrap duo">
	<div class="panel"><h3>¿Compras para tu empresa?</h3><p>Arma tu cotizador con lo que necesitas y te enviamos la cotización formal por correo. Si tienes dudas sobre qué producto usar, te asesoramos sin costo.</p><a class="btn btn-dark" href="<?php echo esc_url( tfx_quote_url() ); ?>">Ir al cotizador</a></div>
	<div class="panel"><h3>Te lo llevamos a todo Chile</h3><p>Calcula el envío directo en cada producto. En Santiago llega en 1 a 2 días hábiles.</p><a class="btn btn-out" href="<?php echo esc_url( home_url( '/despacho/' ) ); ?>">Ver despacho</a></div>
</div></section>
<?php get_footer();
