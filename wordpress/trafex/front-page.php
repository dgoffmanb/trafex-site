<?php get_header();
$cats = tfx_categories();
$featured = wc_get_products( array( 'featured' => true, 'limit' => 8, 'status' => 'publish' ) );
if ( count( $featured ) < 8 ) {
	$more = wc_get_products( array( 'limit' => 8 - count( $featured ), 'status' => 'publish', 'exclude' => array_map( function ( $p ) { return $p->get_id(); }, $featured ), 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	$featured = array_merge( $featured, $more );
}
$shop  = wc_get_page_permalink( 'shop' );
$quote = tfx_quote_url();
$img   = function ( $slug ) { $u = tfx_prod_img( $slug ); return $u ? '<img src="' . esc_url( $u ) . '" alt="" loading="eager">' : ''; };
?>
<?php /* Banner principal y accesos rápidos desactivados (16 dic 2026): la portada parte directo en la franja de beneficios. Para volver, cambiar false por true. */ if ( false ) : ?>
<section class="wrap h-top">
	<div class="hero2" style="--bg:url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/hero-ruta.webp' ); ?>)">
		<div class="pt">
			<p class="eyebrow">Seguridad vial para obras, calles y estacionamientos</p>
			<h1><?php echo wp_kses_post( tfx_opt( 'tfx_hero_title' ) ); ?></h1>
			<p class="pp"><?php echo esc_html( tfx_opt( 'tfx_hero_text' ) ); ?></p>
			<div class="ctas"><a class="btn btn-red" href="<?php echo esc_url( $shop ); ?>">Ver productos</a><a class="btn btn-ghost" href="<?php echo esc_url( $quote ); ?>">Cotiza aquí</a></div>
		</div>
	</div>
</section>


<?php endif; ?>
<div class="wrap"><section class="trust" aria-label="Por qué Trafex">
	<div><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?><span><b>Cotiza online</b>Te contactamos en minutos</span></div>
	<div><?php echo tfx_icon( 'award' ); // phpcs:ignore ?><span><b>Expertos desde 2003</b>23 años en seguridad vial</span></div>
	<h1 class="trust-mid">La tienda de seguridad vial<br>para obras, calles y estacionamientos</h1>
	<div><?php echo tfx_icon( 'shield' ); // phpcs:ignore ?><span><b>Stock disponible</b>Disponibilidad inmediata</span></div>
	<div><?php echo tfx_icon( 'chat' ); // phpcs:ignore ?><span><b>Asesoría sin costo</b>Te ayudamos a elegir</span></div>
</section></div>

<section class="wrap sec">
	<div class="sec-h"><h2><?php echo tfx_icon( 'grid' ); // phpcs:ignore ?>Categorías</h2><a class="pill pill-red" href="<?php echo esc_url( $shop ); ?>">Ver todo <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></a></div>
	<div class="tiles">
	<?php foreach ( $cats as $t ) : ?>
		<a class="tile" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><img src="<?php echo esc_url( tfx_cat_img( $t ) ); ?>" alt="" loading="lazy"><span><?php echo esc_html( $t->name ); ?></span></a>
	<?php endforeach; ?>
	</div>
</section>

<nav class="wrap quick" aria-label="Accesos rápidos">
	<a href="<?php echo esc_url( $quote ); ?>"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?>Cotizador</a>
	<a href="<?php echo esc_url( home_url( '/despacho/' ) ); ?>"><?php echo tfx_icon( 'truck' ); // phpcs:ignore ?>Despacho</a>
	<a href="#mas-vendidos"><?php echo tfx_icon( 'star' ); // phpcs:ignore ?>Más vendidos</a>
	<a href="<?php echo esc_url( home_url( '/distribuidores/' ) ); ?>"><?php echo tfx_icon( 'store' ); // phpcs:ignore ?>Sé distribuidor</a>
</nav>

<section class="wrap sec" id="mas-vendidos">
	<div class="sec-h"><h2><?php echo tfx_icon( 'trend' ); // phpcs:ignore ?>Lo más vendido</h2><a class="pill pill-red" href="<?php echo esc_url( $shop ); ?>">Ver todo <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></a></div>
	<div class="grid">
	<?php foreach ( $featured as $p ) { $GLOBALS['product'] = $p; $GLOBALS['post'] = get_post( $p->get_id() ); setup_postdata( $GLOBALS['post'] ); wc_get_template_part( 'content', 'product' ); } wp_reset_postdata(); ?>
	</div>
</section>

<?php /* Clientes: logos rotando (por ahora los mismos de EGSA). Archivos en assets/img/clientes/. */
$tfx_clientes = array(
		array( 'Sacyr', 'sacyr', 29 ),
		array( 'Ferrovial', 'ferrovial', 32 ),
		array( 'Ministerio de Obras Públicas', 'mop', 40 ),
		array( 'Echeverría Izquierdo', 'echeverria', 33 ),
		array( 'Icafal', 'icafal', 30 ),
		array( 'Ingeniería Civil Vicente', 'icv', 33 ),
		array( 'Autopista del Sol', 'autopistasantiagosanantonio', 29 ),
		array( 'Aeropuerto Nuevo Pudahuel', 'nuevopudahuel', 27 ),
); ?>
<section class="wrap sec clientes" aria-label="Clientes">
	<div class="sec-h"><h2><?php echo tfx_icon( 'award' ); // phpcs:ignore ?>Confían en nosotros</h2></div>
	<div class="cl-marquee"><div class="cl-track">
		<?php for ( $rep = 0; $rep < 2; $rep++ ) : foreach ( $tfx_clientes as $c ) : ?>
		<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/clientes/cliente-' . $c[1] . '.png' ); ?>" alt="<?php echo $rep ? '' : esc_attr( $c[0] ); ?>" style="height:<?php echo (int) $c[2]; ?>px" loading="lazy"<?php echo $rep ? ' aria-hidden="true"' : ''; ?>>
		<?php endforeach; endfor; ?>
	</div></div>
</section>
<?php get_footer();
