<?php
/**
 * Tarjeta de producto (listados). Un botón principal y uno secundario.
 */
defined( 'ABSPATH' ) || exit;
global $product;
if ( empty( $product ) || ! $product->is_visible() ) return;
$url = $product->get_permalink();
$buy = $product->is_purchasable() && $product->is_in_stock() && $product->is_type( 'simple' );
?>
<article <?php wc_product_class( 'card', $product ); ?> data-name="<?php echo esc_attr( $product->get_name() ); ?>">
	<a class="ph" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( ! tfx_quote_only() ) : ?><span class="badge">Precio empresas e instituciones</span><?php endif; ?>
		<?php if ( $product->is_in_stock() ) : ?><span class="badge-stock"><i></i>Disponibilidad inmediata</span><?php endif; ?>
		<?php if ( $product->is_featured() ) : ?><span class="badge badge-2"><?php echo tfx_icon( 'star' ); // phpcs:ignore ?>Más vendido</span><?php endif; ?>
		<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
	</a>
	<div class="body">
		<h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<?php if ( ! tfx_quote_only() ) : ?><div class="price-wrap"><?php echo $product->get_price_html(); // phpcs:ignore ?></div><?php endif; ?>
		<div class="acts">
			<?php if ( $buy ) : ?>
				<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-quantity="1" data-product_id="<?php echo (int) $product->get_id(); ?>" class="btn btn-red add_to_cart_button ajax_add_to_cart" rel="nofollow"><?php echo tfx_icon( 'cart' ); // phpcs:ignore ?><span class="lg">Agregar al carro</span><span class="sm">Carro</span></a>
				<button type="button" class="tq-add tq-sec" data-product="<?php echo (int) $product->get_id(); ?>"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?><span class="lg">Agregar al cotizador</span><span class="sm">Cotizar</span></button>
			<?php else : ?>
				<button type="button" class="tq-add tq-main" data-product="<?php echo (int) $product->get_id(); ?>"><?php echo tfx_icon( 'quote' ); // phpcs:ignore ?>Agregar al cotizador</button>
			<?php endif; ?>
		</div>
	</div>
</article>
