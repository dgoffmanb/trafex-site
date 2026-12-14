<?php
/**
 * Tarjeta de producto (listados). Etiqueta "Precio empresas e instituciones" sobre la foto.
 */
defined( 'ABSPATH' ) || exit;
global $product;
if ( empty( $product ) || ! $product->is_visible() ) return;
$url = $product->get_permalink();
?>
<article <?php wc_product_class( 'card', $product ); ?> data-name="<?php echo esc_attr( $product->get_name() ); ?>">
	<a class="ph" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
		<span class="badge">Precio empresas e instituciones</span>
		<?php if ( $product->is_featured() ) : ?><span class="badge badge-2">Más vendido</span><?php endif; ?>
		<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
	</a>
	<div class="body">
		<h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<div class="price-wrap"><?php echo $product->get_price_html(); // phpcs:ignore ?></div>
		<div class="acts">
			<?php if ( $product->is_purchasable() && $product->is_in_stock() && $product->is_type( 'simple' ) ) : ?>
				<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-quantity="1" data-product_id="<?php echo (int) $product->get_id(); ?>" class="btn btn-red add_to_cart_button ajax_add_to_cart" rel="nofollow">Agregar al carro</a>
			<?php elseif ( $product->is_purchasable() ) : ?>
				<a href="<?php echo esc_url( $url ); ?>" class="btn btn-red">Ver opciones</a>
			<?php endif; ?>
			<?php do_action( 'woocommerce_after_shop_loop_item' ); ?>
		</div>
	</div>
</article>
