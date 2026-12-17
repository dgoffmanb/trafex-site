<?php
/* Quiénes somos: Trafex + EGSA. Solo datos confirmados del sitio de EGSA o entregados por Daniel. */
get_header();
$shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$quote = home_url( '/cotizador/' );
?>
<section class="pg-hero pg-hero-img">
	<div class="wrap">
		<div class="pg-hero-txt">
		<p class="eyebrow">Quiénes somos</p>
		<h1>Trafex es una marca de EGSA</h1>
		<p class="pg-lead">Trafex es la marca de insumos de seguridad vial de EGSA. Llevamos su experiencia a una tienda simple: eliges, cotizas en línea y te lo despachamos a todo Chile.</p>
		<?php tfx_egsa_badge(); ?>
		</div>
		<div class="pg-carr" aria-label="EGSA: bodega y proyectos">
			<?php $n = 0; foreach ( array( 'galpon-egsa' => 'Galpón de EGSA en Quilicura', 'ruta-los-vilos-la-serena' => 'Ruta Los Vilos – La Serena', 'demarcacion-vial-maquina-egsa' => 'Demarcación vial', 'galeria-flota-v2' => 'Flota de EGSA', 'servicio-senalizacion' => 'Señalización vertical', 'servicio-defensas' => 'Defensas camineras' ) as $f => $alt ) : ?>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/qs-' . $f . '-sm.webp' ); ?>" alt="<?php echo esc_attr( $alt ); ?>" width="640" height="360" style="animation-delay:<?php echo 4 * $n++; ?>s"<?php echo $n > 1 ? ' loading="lazy"' : ''; ?>>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="wrap sec ab-two">
	<div class="ab-txt">
		<h2>Líderes en seguridad vial</h2>
		<p>Tachas, tachones, conos, delineadores, barreras, señales y pegamentos para obras, calles y estacionamientos. Productos con stock disponible para que no tengas que esperar.</p>
		<p>EGSA suma más de 23 años en señalización y seguridad vial: señalización vertical, demarcación vial, defensas camineras y estudios de impacto vial a lo largo de Chile.</p>
		<div class="ab-ctas"><a class="btn btn-red" href="<?php echo esc_url( $shop ); ?>">Ver productos</a><a class="btn btn-out" href="<?php echo esc_url( $quote ); ?>">Ir al cotizador</a></div>
	</div>
	<div class="ab-egsa">
		<p class="ab-egsa-t">Sobre EGSA: expertos desde el 2003 en vialidad</p>
		<p class="ab-egsa-p">EGSA es una empresa chilena fundada en 2003. Fabrica, instala y mantiene señales de tránsito, demarcación y pórticos para concesiones, obras públicas, aeropuertos e industria, con fábrica propia en Quilicura.</p>
		<div class="ab-stats">
			<div><b>23 años</b><span>desde 2003</span></div>
			<div><b>+170.000</b><span>señales de tránsito fabricadas</span></div>
			<div><b>+1.800 kms</b><span>de demarcación vial ejecutados</span></div>
			<div><b>+5.000</b><span>clientes</span></div>
		</div>
		<a class="ab-egsa-l" href="https://www.egsa.cl" target="_blank" rel="noopener">Conoce EGSA en egsa.cl <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></a>
	</div>
</section>

<div class="wrap"><section class="trust trust-4 trust-light" aria-label="Por qué Trafex">
	<div><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?><span><b>Cotiza online</b>Te contactamos en minutos</span></div>
	<div><?php echo tfx_icon( 'shield' ); // phpcs:ignore ?><span><b>Stock disponible</b>Disponibilidad inmediata</span></div>
	<div><?php echo tfx_icon( 'chat' ); // phpcs:ignore ?><span><b>Asesoría sin costo</b>Te ayudamos a elegir</span></div>
	<div><?php echo tfx_icon( 'truck' ); // phpcs:ignore ?><span><b>Despacho a todo Chile</b>1 a 2 días hábiles en Santiago</span></div>
</section></div>

<section class="wrap sec clientes" aria-label="Clientes de EGSA">
	<div class="sec-h"><h2><?php echo tfx_icon( 'award' ); // phpcs:ignore ?>Han confiado en EGSA</h2></div>
	<?php tfx_clientes_marquee(); ?>
</section>
<?php get_footer();
