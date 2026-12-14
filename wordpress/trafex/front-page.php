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
<section class="wrap h-top">
	<a class="promo promo-hero" href="<?php echo esc_url( $shop ); ?>">
		<div class="pt">
			<p class="eyebrow">Seguridad vial para obras, calles y estacionamientos</p>
			<h1><?php echo wp_kses_post( tfx_opt( 'tfx_hero_title' ) ); ?></h1>
			<p class="pp"><?php echo esc_html( tfx_opt( 'tfx_hero_text' ) ); ?></p>
			<span class="pill pill-white">Ver productos <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></span>
		</div>
		<div class="pimgs">
			<span class="pi pi-1"><?php echo $img( 'cono-vial-70-cm' ); // phpcs:ignore ?></span>
			<span class="pi pi-2"><?php echo $img( 'barrera-plastica-expandible' ); // phpcs:ignore ?></span>
			<span class="pi pi-3"><?php echo $img( 'tacha-reflectante-bidireccional-amarilla' ); // phpcs:ignore ?></span>
		</div>
	</a>
	<div class="h-side">
		<a class="promo promo-red" href="<?php echo esc_url( $quote ); ?>">
			<div class="pt"><p class="eyebrow">Empresas e instituciones</p><h2>Cotiza en minutos</h2><p class="pp">Arma tu lista y te enviamos la cotización formal por correo.</p><span class="pill">Ir al cotizador <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></span></div>
			<span class="pi"><?php echo $img( 'tacha-solar-led-amarilla' ); // phpcs:ignore ?></span>
		</a>
		<a class="promo promo-dark" href="<?php echo esc_url( home_url( '/despacho/' ) ); ?>">
			<div class="pt"><p class="eyebrow">Despacho a todo Chile</p><h2>En Santiago, en 1 a 2 días hábiles</h2><span class="pill">Ver despacho <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></span></div>
			<span class="pi"><?php echo $img( 'tambor-de-senalizacion' ); // phpcs:ignore ?></span>
		</a>
	</div>
</section>

<nav class="wrap quick" aria-label="Accesos rápidos">
	<a href="<?php echo esc_url( $quote ); ?>"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?>Cotizador</a>
	<a href="<?php echo esc_url( home_url( '/despacho/' ) ); ?>"><?php echo tfx_icon( 'truck' ); // phpcs:ignore ?>Despacho</a>
	<a href="#mas-vendidos"><?php echo tfx_icon( 'star' ); // phpcs:ignore ?>Más vendidos</a>
	<a href="<?php echo esc_url( home_url( '/distribuidores/' ) ); ?>"><?php echo tfx_icon( 'store' ); // phpcs:ignore ?>Sé distribuidor</a>
	<a href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>"><?php echo tfx_icon( 'chat' ); // phpcs:ignore ?>Hablemos</a>
</nav>

<div class="wrap"><section class="trust" aria-label="Por qué Trafex">
	<div><?php echo tfx_icon( 'shield' ); // phpcs:ignore ?><span><b>Respaldo de EGSA</b>En seguridad vial desde 2000</span></div>
	<div><?php echo tfx_icon( 'tag' ); // phpcs:ignore ?><span><b>Precio empresa</b>Para obras e instituciones</span></div>
	<p class="trust-mid">La tienda de seguridad vial<br>para obras, calles y estacionamientos</p>
	<div><?php echo tfx_icon( 'chat' ); // phpcs:ignore ?><span><b>Asesoría sin costo</b>Te ayudamos a elegir</span></div>
	<div><?php echo tfx_icon( 'truck' ); // phpcs:ignore ?><span><b>Despacho a todo Chile</b>Calcúlalo en cada producto</span></div>
</section></div>

<section class="wrap sec">
	<div class="sec-h"><h2><?php echo tfx_icon( 'grid' ); // phpcs:ignore ?>Categorías</h2><a class="pill pill-red" href="<?php echo esc_url( $shop ); ?>">Ver todo <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></a></div>
	<div class="tiles">
	<?php foreach ( $cats as $t ) : ?>
		<a class="tile" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><img src="<?php echo esc_url( tfx_cat_img( $t ) ); ?>" alt="" loading="lazy"><span><?php echo esc_html( $t->name ); ?></span></a>
	<?php endforeach; ?>
	</div>
</section>

<section class="wrap sec" id="mas-vendidos">
	<div class="sec-h"><h2><?php echo tfx_icon( 'trend' ); // phpcs:ignore ?>Lo más vendido</h2><a class="pill pill-red" href="<?php echo esc_url( $shop ); ?>">Ver todo <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></a></div>
	<div class="grid">
	<?php foreach ( $featured as $p ) { $GLOBALS['product'] = $p; $GLOBALS['post'] = get_post( $p->get_id() ); setup_postdata( $GLOBALS['post'] ); wc_get_template_part( 'content', 'product' ); } wp_reset_postdata(); ?>
	</div>
</section>

<section class="wrap duo2">
	<a class="promo promo-dark" href="<?php echo esc_url( home_url( '/distribuidores/' ) ); ?>">
		<div class="pt"><p class="eyebrow">Para ferreterías y distribuidores</p><h2>Vende Trafex en tu negocio</h2><p class="pp">Precio de distribuidor y despacho a todo Chile.</p><span class="pill">Quiero ser distribuidor <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></span></div>
		<span class="pi"><?php echo $img( 'barrera-plastica-new-jersey' ); // phpcs:ignore ?></span>
	</a>
	<a class="promo promo-red" href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>">
		<div class="pt"><p class="eyebrow">Asesoría sin costo</p><h2>¿No sabes qué producto usar?</h2><p class="pp">Cuéntanos tu obra y te recomendamos lo que necesitas.</p><span class="pill">Hablemos <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></span></div>
		<span class="pi"><?php echo $img( 'senal-velocidad-maxima-30' ); // phpcs:ignore ?></span>
	</a>
</section>
<?php get_footer();
