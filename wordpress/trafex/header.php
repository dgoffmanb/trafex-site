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
	<div class="tb-l">
		<span><?php echo tfx_icon( 'truck' ); // phpcs:ignore ?><?php echo 'Despacho a todo Chile' === tfx_opt( 'tfx_topbar' ) ? '<span>Despacho <span class="tb-x">express </span>a todo Chile</span>' : esc_html( tfx_opt( 'tfx_topbar' ) ); ?></span>
		<span class="tb-eta"><?php echo tfx_icon( 'clock' ); // phpcs:ignore ?>Entrega en 1 a 2 días hábiles</span>
	</div>
	<nav class="tb-r" aria-label="Enlaces rápidos">
		<a class="tb-phone" href="tel:<?php echo esc_attr( tfx_opt( 'tfx_phone_link' ) ); ?>"><?php echo tfx_icon( 'phone' ); // phpcs:ignore ?>Mesa Central <?php echo esc_html( tfx_opt( 'tfx_phone' ) ); ?></a>
		<a href="mailto:<?php echo esc_attr( tfx_opt( 'tfx_email' ) ); ?>"><?php echo tfx_icon( 'mail' ); // phpcs:ignore ?><?php echo esc_html( tfx_opt( 'tfx_email' ) ); ?></a>
		<a href="<?php echo esc_url( home_url( '/distribuidores/' ) ); ?>"><?php echo tfx_icon( 'store' ); // phpcs:ignore ?>Sé distribuidor</a>
		<a href="<?php echo esc_url( home_url( '/quienes-somos/' ) ); ?>"><?php echo tfx_icon( 'award' ); // phpcs:ignore ?>Quiénes somos</a>
		<a href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>"><?php echo tfx_icon( 'chat' ); // phpcs:ignore ?>Contacto</a>
	</nav>
</div></div>
<header class="hdr">
	<div class="wrap hdr-main">
		<button class="burger" aria-label="Abrir menú" aria-expanded="false" data-burger><?php echo tfx_icon( 'menu' ); // phpcs:ignore ?></button>
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Trafex, ir al inicio"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/trafex-logo.png' ); ?>" alt="Trafex" width="231" height="30"></a>
		<form class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
			<label class="screen-reader-text" for="q">Buscar productos</label>
			<input id="q" name="s" type="search" placeholder="Busca tachas, conos, señales…" value="<?php echo esc_attr( get_search_query() ); ?>" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button aria-label="Buscar"><?php echo tfx_icon( 'search' ); // phpcs:ignore ?></button>
		</form>
		<div class="tools">
			<a class="tool hdr-phone" href="tel:+56227385360"><span class="ic"><?php echo tfx_icon( 'phone' ); // phpcs:ignore ?></span><span class="lbl-t"><b>+56 2 2738 5360</b><small>Mesa Central</small></span></a>
			<a class="tool" href="<?php echo esc_url( tfx_quote_url() ); ?>"><span class="ic"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?><span class="n" data-tq-count>0</span></span><span class="lbl-t"><b>Mi cotización</b><small>Ver productos</small></span></a>
			<?php if ( ! tfx_quote_only() ) : ?>
			<a class="tool" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open-cart><span class="ic"><?php echo tfx_icon( 'cart' ); // phpcs:ignore ?><span class="n" data-count-cart><?php echo (int) ( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span></span><span class="lbl-t"><b>Mi carro</b><small>Ver productos</small></span></a>
			<?php endif; ?>
		</div>
	</div>
	<nav class="catnav" aria-label="Categorías" data-catnav>
		<ul>
			<li class="cn-all"><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php echo tfx_icon( 'grid' ); // phpcs:ignore ?>Todos los productos</a></li>
			<?php foreach ( tfx_categories() as $t ) : ?>
				<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo is_product_category( $t->slug ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?></a></li>
			<?php endforeach; ?>
			<li class="cn-egsa"><a href="https://www.egsa.cl" target="_blank" rel="noopener">¿Proyectos viales? <b>Visita EGSA</b> <?php echo tfx_icon( 'arrow' ); // phpcs:ignore ?></a></li>
		</ul>
	</nav>
</header>
<main class="site-main">
