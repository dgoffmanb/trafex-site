<?php get_header(); ?>
<div class="wrap page-content" style="max-width:760px">
	<h1 class="entry-title">Página no encontrada</h1>
	<p>La página que buscas no existe o cambió de dirección.</p>
	<a class="btn btn-red" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver productos</a>
</div>
<?php get_footer();
