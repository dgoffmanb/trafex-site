<?php get_header(); ?>
<div class="wrap page-content">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<article <?php post_class(); ?>><h1 class="entry-title"><?php the_title(); ?></h1><div class="prose"><?php the_content(); ?></div></article>
<?php endwhile; else : ?>
	<h1 class="entry-title">No encontramos esta página</h1><p><a class="btn btn-red" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver productos</a></p>
<?php endif; ?>
</div>
<?php get_footer();
