<?php
/**
 * Toggle button template - Remove button
 *
 * Add or remove an item from Wishlist
 *
 * @version 3.1.7
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) )
	exit; // Exit if accessed directly
?>
<?php
$current_tab_id = '-99';

$view = Alg_WC_Wish_List_Query_Vars::get_view();
if ( $view['tab_id'] > 0 ) {
	$current_tab_id = $view['tab_id'];
}
?>

<div role="button" tabindex="0" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Remove %s', 'wish-list-for-woocommerce' ), wp_strip_all_tags( get_the_title() ) ) ); ?>" data-wtab_id="<?php echo esc_attr( $current_tab_id ); ?>" data-item_id="<?php echo absint( get_the_ID() ); ?>" data-action="<?php echo esc_attr( $params['btn_data_action'] ); ?>" class="<?php echo esc_attr( $params['btn_class'] ); ?>">
	<div class="alg-wc-wl-view-state alg-wc-wl-view-state-add">
		<i class="<?php echo esc_attr( $params['remove_btn_icon_class'] ); ?>" aria-hidden="true"></i>
	</div>
	<div class="alg-wc-wl-view-state alg-wc-wl-view-state-remove">
		<i class="<?php echo esc_attr( $params['remove_btn_icon_class'] ); ?>" aria-hidden="true"></i>
	</div>
	<i class="loading fas fa-sync-alt fa-spin fa-fw"></i>
</div>