<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="topbar"><div class="wrap">
	<b><?php echo esc_html( tfx_opt( 'tfx_topbar' ) ); ?></b>
	<nav aria-label="Enlaces rápidos">
		<a href="tel:<?php echo esc_attr( tfx_opt( 'tfx_phone_link' ) ); ?>">Televentas <?php echo esc_html( tfx_opt( 'tfx_phone' ) ); ?></a>
		<a href="<?php echo esc_url( home_url( '/distribuidores/' ) ); ?>">Sé distribuidor</a>
		<a href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>">Contacto</a>
	</nav>
</div></div>
<header class="hdr">
	<div class="wrap">
		<button class="burger" aria-label="Abrir menú" aria-expanded="false" data-burger><?php echo tfx_icon( 'menu' ); // phpcs:ignore ?></button>
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Trafex, ir al inicio"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.png' ); ?>" alt="Trafex" width="231" height="30"></a>
		<form class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
			<label class="screen-reader-text" for="q">Buscar productos</label>
			<input id="q" name="s" type="search" placeholder="Busca tachas, conos, señales…" value="<?php echo esc_attr( get_search_query() ); ?>" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button aria-label="Buscar"><?php echo tfx_icon( 'search' ); // phpcs:ignore ?></button>
		</form>
		<div class="tools">
			<a class="tool" href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>"><span class="ic"><?php echo tfx_icon( 'phone' ); // phpcs:ignore ?></span><span class="lbl-t"><small>¿Te ayudamos?</small><b>Hablemos</b></span></a>
			<a class="tool" href="<?php echo esc_url( tfx_quote_url() ); ?>"><span class="ic"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?><span class="n" data-tq-count>0</span></span><span class="lbl-t"><small>Mi</small><b>Cotizador</b></span></a>
			<a class="tool" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open-cart><span class="ic"><?php echo tfx_icon( 'cart' ); // phpcs:ignore ?><span class="n" data-count-cart><?php echo (int) ( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span></span><span class="lbl-t"><small>Mi</small><b>Carro</b></span></a>
		</div>
	</div>
	<nav class="catnav" aria-label="Categorías" data-catnav>
		<ul>
			<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>>Todos los productos</a></li>
			<?php foreach ( tfx_categories() as $t ) : ?>
				<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo is_product_category( $t->slug ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
</header>
<main class="site-main">
