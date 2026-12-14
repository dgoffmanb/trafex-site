<?php
/**
 * Ficha de producto. La etiqueta va sobre la foto, como en Offispace.
 */
defined( 'ABSPATH' ) || exit;
global $product;
do_action( 'woocommerce_before_single_product' );
if ( post_password_required() ) { echo get_the_password_form(); return; } // phpcs:ignore
$gallery = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'pdp', $product ); ?>>
	<div>
		<div class="ph">
			<?php if ( ! tfx_quote_only() ) : ?><span class="badge">Precio empresas e instituciones</span><?php endif; ?>
			<?php if ( $product->is_featured() ) : ?><span class="badge badge-2">Más vendido</span><?php endif; ?>
			<?php echo $product->get_image( 'woocommerce_single', array( 'data-main' => '1' ) ); // phpcs:ignore ?>
		</div>
		<?php if ( count( $gallery ) > 1 ) : ?>
		<div class="thumbs">
			<?php foreach ( $gallery as $gid ) : ?>
				<button type="button" data-full="<?php echo esc_url( wp_get_attachment_image_url( $gid, 'woocommerce_single' ) ); ?>"><?php echo wp_get_attachment_image( $gid, 'woocommerce_gallery_thumbnail' ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
	<div>
		<h1><?php the_title(); ?></h1>
		<?php if ( $product->get_sku() ) : ?><p class="sku">SKU: <?php echo esc_html( $product->get_sku() ); ?></p><?php endif; ?>
		<?php if ( class_exists( 'TQ_Delivery' ) ) echo TQ_Delivery::html( $product ); // phpcs:ignore ?>
		<div class="lead woocommerce-product-details__short-description"><?php echo apply_filters( 'woocommerce_short_description', $product->get_short_description() ); // phpcs:ignore ?></div>
		<?php if ( ! tfx_quote_only() ) : ?><div class="pbox"><?php echo $product->get_price_html(); // phpcs:ignore ?></div><?php endif; ?>
		<?php
		$grupo = $product->get_meta( '_tq_grupo' );
		if ( $grupo ) {
			$vars = wc_get_products( array( 'limit' => 10, 'status' => 'publish', 'meta_key' => '_tq_grupo', 'meta_value' => $grupo, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
			$tono = array( 'Amarilla' => '#F2C230', 'Blanca' => '#FFFFFF', 'Roja' => '#CE362B', 'Amarillo' => '#F2C230', 'Blanco' => '#FFFFFF', 'Rojo' => '#CE362B', 'Naranja' => '#F07D2B', 'Azul' => '#1F5FA8', 'Verde' => '#2E8B57', 'Negro' => '#1A1B1E' );
			if ( count( $vars ) > 1 ) {
				echo '<div class="opt"><span class="lbl">Color: ' . esc_html( $product->get_meta( '_tq_color' ) ) . '</span><div class="chips">';
				foreach ( $vars as $v ) {
					$c = $v->get_meta( '_tq_color' );
					echo '<a class="chip" href="' . esc_url( $v->get_permalink() ) . '" aria-current="' . ( $v->get_id() === $product->get_id() ? 'true' : 'false' ) . '"><i style="background:' . esc_attr( $tono[ $c ] ?? '#ccc' ) . '"></i>' . esc_html( $c ) . '</a>';
				}
				echo '</div></div>';
			}
		}
		?>
		<?php woocommerce_template_single_add_to_cart(); ?>
		<?php if ( ! $product->is_purchasable() ) : ?>
			<div class="buyrow"><?php do_action( 'woocommerce_after_add_to_cart_button' ); ?></div>
			<p class="only-quote"><?php echo tfx_quote_only() ? 'Agrégalo al cotizador y te enviamos el precio por correo.' : 'Precio en actualización: agrégalo al cotizador y te enviamos el valor.'; ?></p>
		<?php endif; ?>
		<div class="pdp-contact">
			<p class="pc-t"><?php echo tfx_icon( 'chat' ); // phpcs:ignore ?>¿Tienes dudas sobre este producto? Te asesoramos.</p>
			<div class="pc-l">
				<a href="tel:<?php echo esc_attr( tfx_opt( 'tfx_phone_link' ) ); ?>"><?php echo tfx_icon( 'phone' ); // phpcs:ignore ?><span><small>Llámanos</small><?php echo esc_html( tfx_opt( 'tfx_phone' ) ); ?></span></a>
				<a href="mailto:<?php echo esc_attr( tfx_opt( 'tfx_email' ) ); ?>?subject=<?php echo rawurlencode( 'Consulta: ' . $product->get_name() ); ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/></svg><span><small>Escríbenos</small><?php echo esc_html( tfx_opt( 'tfx_email' ) ); ?></span></a>
			</div>
		</div>
		<?php tfx_complement( $product ); ?>
		<?php if ( $product->get_description() ) : ?>
		<details class="acc" open><summary>Especificaciones</summary><div class="in"><?php the_content(); ?></div></details>
		<?php endif; ?>
	</div>
</div>
<?php
$related = wc_get_related_products( $product->get_id(), 4 );
if ( $related ) :
	$cats = wc_get_product_terms( $product->get_id(), 'product_cat' );
	?>
	<section class="sec" style="padding-top:8px">
		<div class="sec-h"><h2><?php echo esc_html( $cats ? 'También en ' . $cats[0]->name : 'Te puede interesar' ); ?></h2></div>
		<div class="grid">
		<?php foreach ( $related as $rid ) { $GLOBALS['product'] = wc_get_product( $rid ); $post_object = get_post( $rid ); setup_postdata( $GLOBALS['post'] = $post_object ); wc_get_template_part( 'content', 'product' ); } wp_reset_postdata(); ?>
		</div>
	</section>
<?php endif; ?>
<?php do_action( 'woocommerce_after_single_product' );
