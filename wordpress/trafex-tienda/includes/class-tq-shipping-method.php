<?php
defined( 'ABSPATH' ) || exit;

/**
 * Método de envío "Despacho por %" para las zonas de envío de WooCommerce.
 */
class TQ_Shipping_Method extends WC_Shipping_Method {

	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'tq_porcentaje';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = 'Despacho por % (Trafex)';
		$this->method_description = 'Cobra el despacho como % del precio neto según región y comuna. Los % se configuran en WooCommerce → Cotizador y despacho.';
		$this->supports           = array( 'shipping-zones', 'instance-settings' );
		$this->instance_form_fields = array(
			'title' => array(
				'title'   => 'Nombre',
				'type'    => 'text',
				'default' => TQ_Settings::get( 'ship_label' ),
			),
		);
		$this->init_settings();
		$this->title = $this->get_option( 'title', TQ_Settings::get( 'ship_label' ) );
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function calculate_shipping( $package = array() ) {
		$state = $package['destination']['state'] ?? '';
		$city  = $package['destination']['city'] ?? '';
		if ( ! $state ) {
			return;
		}
		$lines = array();
		foreach ( $package['contents'] as $item ) {
			$pid     = $item['product_id'];
			$lines[] = array( $pid, (float) $item['line_total'] );
		}
		$res = TQ_Shipping_Calc::cost( $lines, $state, $city );
		if ( null === $res ) {
			return;
		}
		$label = $this->title;
		if ( $res['dias'] ) {
			$label .= ' (' . $res['dias'] . ')';
		}
		$this->add_rate( array(
			'id'      => $this->get_rate_id(),
			'label'   => $label,
			'cost'    => $res['cost'],
			'package' => $package,
		) );
	}
}
