<?php get_header(); ?>
<?php $wc = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ); ?>
<div class="wrap page-content<?php echo $wc ? ' wc-page' : ''; ?>">
<?php while ( have_posts() ) : the_post(); ?>
	<h1 class="entry-title"><?php the_title(); ?></h1>
	<div class="<?php echo $wc ? 'wc-content' : 'prose'; ?>"><?php the_content(); ?></div>
<?php endwhile; ?>
</div>
<?php get_footer();
