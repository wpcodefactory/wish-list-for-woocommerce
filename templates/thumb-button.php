<?php
/**
 * Toggle button template - Thumbnail button
 *
 * Add or remove an item from Wishlist
 *
 * @version 1.7.2
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) )
	exit; // Exit if accessed directly
?>

<div role="button" tabindex="0" aria-pressed="<?php echo in_array( 'remove', explode( ' ', $params['btn_class'] ), true ) ? 'true' : 'false'; ?>" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Wishlist: %s', 'wish-list-for-woocommerce' ), wp_strip_all_tags( get_the_title( $params['product_id'] ) ) ) ); ?>" data-item_id="<?php echo esc_attr( $params['product_id'] ); ?>" data-action="<?php echo esc_attr( $params['btn_data_action'] ); ?>" class="<?php echo esc_attr( $params['btn_class'] ); ?>">
	<div class="alg-wc-wl-view-state alg-wc-wl-view-state-add">
		<i class="<?php echo esc_attr( $params['btn_icon_class'] ); ?>" aria-hidden="true"></i>
	</div>
	<div class="alg-wc-wl-view-state alg-wc-wl-view-state-remove">
		<i class="<?php echo esc_attr( $params['btn_icon_class_added'] ); ?>" aria-hidden="true"></i>
	</div>
	<?php if ( $params['show_loading'] ): ?>
		<i class="loading fas fa-sync-alt fa-spin fa-fw"></i>
	<?php endif; ?>
</div>