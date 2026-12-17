<?php
/* Contacto: formulario de Trafex + datos de contacto + vínculo con EGSA para proyectos viales. */
get_header();
$addr = tfx_opt( 'tfx_address' );
?>
<section class="pg-hero">
	<div class="wrap">
		<p class="eyebrow">Contacto</p>
		<h1>Hablemos de lo que necesitas</h1>
		<p class="pg-tag">Expertos desde el 2003 en vialidad</p>
		<p class="pg-lead">Escríbenos y te respondemos a la brevedad en horario hábil. Si ya sabes qué productos necesitas, el cotizador es el camino más rápido.</p>
		<?php tfx_egsa_badge(); ?>
	</div>
</section>

<section class="wrap sec ct-grid">
	<div class="ct-form">
		<h2>Escríbenos</h2>
		<?php echo do_shortcode( '[tq_form tipo="contacto"]' ); // phpcs:ignore ?>
	</div>
	<aside class="ct-side">
		<a class="ct-card" href="tel:<?php echo esc_attr( tfx_opt( 'tfx_phone_link' ) ); ?>"><span class="ic"><?php echo tfx_icon( 'phone' ); // phpcs:ignore ?></span><span><small>Mesa Central</small><b><?php echo esc_html( tfx_opt( 'tfx_phone' ) ); ?></b></span></a>
		<a class="ct-card" href="mailto:<?php echo esc_attr( tfx_opt( 'tfx_email' ) ); ?>"><span class="ic"><?php echo tfx_icon( 'mail' ); // phpcs:ignore ?></span><span><small>Ventas</small><b><?php echo esc_html( tfx_opt( 'tfx_email' ) ); ?></b></span></a>
		<a class="ct-card" href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode( $addr . ', Santiago, Chile' ); ?>" target="_blank" rel="noopener"><span class="ic"><?php echo tfx_icon( 'store' ); // phpcs:ignore ?></span><span><small>Bodega</small><b><?php echo esc_html( $addr ); ?></b><em>Ver en Google Maps</em></span></a>
		<div class="ct-card ct-plain"><span class="ic"><?php echo tfx_icon( 'truck' ); // phpcs:ignore ?></span><span><small>Despacho a todo Chile</small><b>1 a 2 días hábiles en Santiago</b><em>2 a 5 días hábiles en regiones</em></span></div>
		<a class="ct-cta" href="<?php echo esc_url( home_url( '/cotizador/' ) ); ?>"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?>Ir al cotizador</a>
		<a class="ct-egsa" href="https://www.egsa.cl" target="_blank" rel="noopener"><small>Trafex es la marca de insumos de EGSA. ¿Necesitas señalización, demarcación o estudios en terreno?</small><b>Contacta a EGSA en egsa.cl <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></b></a>
	</aside>
</section>
<?php get_footer();
