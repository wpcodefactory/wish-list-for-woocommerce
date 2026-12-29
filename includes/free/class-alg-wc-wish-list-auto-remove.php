<?php
/**
 * Wishlist for WooCommerce - Auto Remove option.
 *
 * Removes purchased products from wish list
 *
 * @version 4.0.0
 * @since   1.2.9
 * @author  WPFactory.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Auto_Remove' ) ) {

	class Alg_WC_Wish_List_Auto_Remove {

		/**
		 * Initializes class.
		 *
		 * @version 2.0.8
		 * @since   2.0.8
		 */
		function init() {
			// On new order.
			add_action( 'woocommerce_checkout_order_processed', array( $this, 'save_wishlist_user_id_on_order_processed' ), 999 );
			add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'save_wishlist_user_id_on_order_processed' ), 999 );
			// On order status change.
			add_action( 'woocommerce_order_status_changed', array( $this, 'remove_wishlist_item_on_order_status_change' ), 11, 3 );
			// On added to cart
			add_action( 'woocommerce_add_to_cart', array( $this, 'remove_on_added_to_cart' ), 10, 4 );
		}

		/**
		 * remove_on_added_to_cart.
		 *
		 * @version 3.1.8
		 * @since   2.0.8
		 *
		 * @param $cart_id
		 * @param $product_id
		 * @param $qty
		 * @param $variation_id
		 *
		 * @throws Exception
		 */
		function remove_on_added_to_cart( $cart_id, $product_id, $qty, $variation_id ) {
			if ( 'yes' === get_option( 'alg_wc_wl_remove_if_added_to_cart', 'no' ) ) {
				$user_id                   = is_user_logged_in() ? get_current_user_id() : null;
				$use_id_from_unlogged_user = is_user_logged_in() ? false : true;
				$wishlisted_items          = Alg_WC_Wish_List::get_wish_list( $user_id, $use_id_from_unlogged_user, true );

				if ( 'yes' === get_option( 'alg_wc_wl_multiple_wishlist_enabled', 'no' ) ) {
					if( !$user_id ){
						$user_id = Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id();
					}
					$multiple_wishlisted_items = Alg_WC_Wish_List::get_multiple_wishlist_unique_items( $user_id );

					if ( is_array( $wishlisted_items ) && count( $wishlisted_items ) > 0 && is_array( $multiple_wishlisted_items ) && count( $multiple_wishlisted_items ) > 0 ) {
						// Merge the arrays
						$merged_items = array_merge( $wishlisted_items, $multiple_wishlisted_items );

						// Remove duplicates
						$wishlisted_items = array_unique( $merged_items );
					} else if ( is_array( $multiple_wishlisted_items ) && count( $multiple_wishlisted_items ) > 0 ) {
						$wishlisted_items = $multiple_wishlisted_items;
					}
				}

				if ( ! empty( $wishlisted_items ) && is_array( $wishlisted_items ) ) {
					$items_to_check = array( $variation_id, $product_id );
					foreach ( $items_to_check as $item_id ) {
						if ( in_array( $item_id, $wishlisted_items ) ) {
							Alg_WC_Wish_List_Item::remove_item_from_wish_list( $item_id, $user_id, $use_id_from_unlogged_user, true );
							break;
						}
					}
				}
			}
		}

		/**
		 * Saves wish list user id in order.
		 *
		 * @version 4.0.0
		 * @since   1.2.9
		 *
		 * @param   int|WC_Order  $order_id  The Checkout block sends the order itself.
		 *
		 * @throws Exception
		 */
		public function save_wishlist_user_id_on_order_processed( $order_id ) {
			$order = $order_id instanceof WC_Order ? $order_id : wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}
			$order->update_meta_data( Alg_WC_Wish_List_Order_Metas::WISH_LIST_USER_ID, Alg_WC_Wish_List_Store::current_owner() );
			$order->update_meta_data( Alg_WC_Wish_List_Order_Metas::WISH_LIST_USER_UNLOGGED, ! is_user_logged_in() );
			$order->save_meta_data();
		}

		/**
		 * Returns the owner of the lists of the person who placed the order.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   WC_Order  $order
		 *
		 * @return int|string
		 */
		public static function get_order_owner( $order ) {
			$owner    = $order->get_meta( Alg_WC_Wish_List_Order_Metas::WISH_LIST_USER_ID );
			$unlogged = $order->get_meta( Alg_WC_Wish_List_Order_Metas::WISH_LIST_USER_UNLOGGED );
			if ( empty( $owner ) ) {
				// Orders placed before 4.0.0.
				$owner    = get_post_meta( $order->get_id(), Alg_WC_Wish_List_Order_Metas::WISH_LIST_USER_ID, true );
				$unlogged = get_post_meta( $order->get_id(), Alg_WC_Wish_List_Order_Metas::WISH_LIST_USER_UNLOGGED, true );
			}
			// Guests who get an account during the checkout, and orders made by the store.
			if ( $order->get_customer_id() && ( empty( $owner ) || $unlogged ) ) {
				return (int) $order->get_customer_id();
			}

			return $unlogged ? (string) $owner : (int) $owner;
		}

		/**
		 * Removes the products of an order from the wish lists after the order gets one of the chosen statuses.
		 *
		 * @version 4.0.0
		 * @since   1.2.9
		 *
		 * @param   int     $order_id
		 * @param   string  $transition_from
		 * @param   string  $transition_to
		 */
		public function remove_wishlist_item_on_order_status_change( $order_id, $transition_from, $transition_to ) {
			$order_status = (array) get_option( Alg_WC_Wish_List_Settings_List::OPTION_REMOVE_IF_BOUGHT_STATUS, array( 'wc-completed', 'wc-processing' ) );
			if (
				! in_array( 'wc-' . $transition_to, $order_status, true ) ||
				! filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_REMOVE_IF_BOUGHT, 'no' ), FILTER_VALIDATE_BOOLEAN )
			) {
				return;
			}
			$order = wc_get_order( $order_id );
			$owner = $order ? self::get_order_owner( $order ) : '';
			if ( empty( $owner ) ) {
				return;
			}
			foreach ( $order->get_items() as $order_item ) {
				foreach ( array_filter( array( $order_item->get_product_id(), $order_item->get_variation_id() ) ) as $item_id ) {
					Alg_WC_Wish_List_Item::remove_item_from_wish_list( $item_id, $owner, ! Alg_WC_Wish_List_Store::is_user( $owner ), true );
				}
			}
		}
	}
}
