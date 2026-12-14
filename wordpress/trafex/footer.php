</main>
<footer class="foot">
	<div class="wrap">
		<div>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/trafex-logo-blanco.png' ); ?>" alt="Trafex" width="200" height="26">
			<p><?php echo esc_html( tfx_opt( 'tfx_footer_text' ) ); ?></p>
		</div>
		<div>
			<h4>Productos</h4>
			<ul><?php foreach ( array_slice( tfx_categories(), 0, 6 ) as $t ) : ?><li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li><?php endforeach; ?></ul>
		</div>
		<div>
			<h4>Ayuda</h4>
			<?php if ( has_nav_menu( 'footer_help' ) ) : wp_nav_menu( array( 'theme_location' => 'footer_help', 'container' => false, 'depth' => 1 ) ); else : ?>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/despacho/' ) ); ?>">Despacho</a></li>
				<li><a href="<?php echo esc_url( tfx_quote_url() ); ?>">Cotizador</a></li>
				<li><a href="<?php echo esc_url( home_url( '/terminos-y-condiciones/' ) ); ?>">Términos y condiciones</a></li>
				<li><a href="<?php echo esc_url( home_url( '/quienes-somos/' ) ); ?>">Quiénes somos</a></li>
				<li><a href="<?php echo esc_url( home_url( '/distribuidores/' ) ); ?>">Sé distribuidor</a></li>
			</ul>
			<?php endif; ?>
		</div>
		<div>
			<h4>Contacto</h4>
			<ul>
				<li><a href="tel:<?php echo esc_attr( tfx_opt( 'tfx_phone_link' ) ); ?>"><?php echo esc_html( tfx_opt( 'tfx_phone' ) ); ?></a></li>
				<li><a href="mailto:<?php echo esc_attr( tfx_opt( 'tfx_email' ) ); ?>"><?php echo esc_html( tfx_opt( 'tfx_email' ) ); ?></a></li>
				<li><?php echo esc_html( tfx_opt( 'tfx_address' ) ); ?></li>
			</ul>
		</div>
	</div>
	<div class="legal wrap">© <?php echo esc_html( wp_date( 'Y' ) ); ?> Trafex.<?php if ( ! tfx_quote_only() ) : ?> Precios en pesos chilenos. Los valores + IVA son netos.<?php endif; ?></div>
</footer>
<?php if ( ! tfx_quote_only() ) : ?>
<div class="scrim" data-scrim></div>
<aside class="drawer tfx-drawer" data-drawer aria-label="Tu carro" aria-hidden="true">
	<header><h2>Tu carro</h2><button class="x" data-close aria-label="Cerrar">×</button></header>
	<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
</aside>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
