<?php get_header(); ?>
<div class="wrap">
<?php
if ( is_singular( 'product' ) ) {
	woocommerce_breadcrumb();
	woocommerce_content();
} else {
	woocommerce_breadcrumb();
	$title = is_search() ? sprintf( 'Resultados para “%s”', get_search_query() ) : woocommerce_page_title( false );
	$desc  = is_product_category() ? term_description() : '';
	?>
	<div class="cathead tfx-cathead">
		<div><h1><?php echo esc_html( $title ); ?></h1><?php if ( $desc ) : ?><div class="cat-desc"><?php echo wp_kses_post( $desc ); ?></div><?php endif; ?></div>
		<div class="sortbar"><?php woocommerce_catalog_ordering(); ?></div>
	</div>
	<?php
	if ( woocommerce_product_loop() ) {
		woocommerce_output_all_notices();
		echo '<div class="grid">';
		while ( have_posts() ) { the_post(); wc_get_template_part( 'content', 'product' ); }
		echo '</div>';
		woocommerce_pagination();
	} else {
		echo '<div class="empty" style="margin:24px 0 56px"><p>No encontramos productos. Prueba con “tacha”, “cono” o “señal”.</p><a class="btn btn-red" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Ver todos los productos</a></div>';
	}
}
?>
</div>
<?php get_footer();
