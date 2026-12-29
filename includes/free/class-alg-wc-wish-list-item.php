<?php
/**
 * Wishlist for WooCommerce - Wishlist Item.
 *
 * @version 4.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) )
	exit; // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Item' ) ) {

	class Alg_WC_Wish_List_Item {

		/**
		 * Changes how many customers have the product in a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int   $item_id
		 * @param   bool  $logged_user
		 * @param   int   $change  1 or -1.
		 */
		public static function change_count( $item_id, $logged_user, $change ) {
			if ( empty( $item_id ) ) {
				return;
			}
			$meta  = $logged_user ? '_alg_wc_wl_added_by_registered_users_count' : '_alg_wc_wl_added_by_unregistered_users_count';
			$count = (int) get_post_meta( $item_id, $meta, true );
			update_post_meta( $item_id, $meta, max( 0, $count + $change ) );
		}

		/**
		 * Add item to wishlist user.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 *
		 * @param         $item_id
		 * @param   null  $user_id
		 * @param   bool  $use_id_from_unlogged_user
		 *
		 * @throws Exception
		 * @return false|int
		 */
		public static function add_item_to_wish_list( $item_id, $user_id = null, $use_id_from_unlogged_user = false ) {
			$item_id = absint( $item_id );
			$owner   = $use_id_from_unlogged_user ? ( $user_id ? $user_id : Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id( true ) ) : (int) $user_id;
			if ( in_array( $item_id, Alg_WC_Wish_List_Store::get_items( $owner ), true ) ) {
				return $item_id;
			}
			$response = Alg_WC_Wish_List_Store::change( $owner, function () use ( $item_id, $owner, $use_id_from_unlogged_user ) {
				if ( ! $use_id_from_unlogged_user ) {
					return add_user_meta( $owner, Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM, $item_id, false );
				}
				$wish_list   = Alg_WC_Wish_List_Store::get_items( $owner );
				$wish_list[] = $item_id;
				Alg_WC_Wish_List_Unlogged_User::save_guest_wishlist( Alg_WC_Wish_List_Transients::WISH_LIST . $owner, $owner, $wish_list );

				return $item_id;
			} );
			do_action( 'alg_wc_wl_item_added', $item_id, $use_id_from_unlogged_user, $user_id );

			return $response;
		}

		/**
		 * Add metas to wishlist item.
		 *
		 * @version 4.0.0
		 * @since   1.2.6
		 *
		 * @param         $item_id
		 * @param         $meta_key
		 * @param         $meta_value
		 * @param   null  $user_id
		 * @param   bool  $use_id_from_unlogged_user
		 *
		 * @throws Exception
		 * @return bool|int
		 */
		public static function update_wish_list_item_metas( $item_id, $meta_key, $meta_value, $user_id = null, $use_id_from_unlogged_user = false ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only tab identifier used internally, no destructive action taken here; calling AJAX handlers verify their own nonce.
			$index = Alg_WC_Wish_List_Store::tab_to_index( isset( $_POST['wltab_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wltab_id'] ) ) : 0 );
			if ( $use_id_from_unlogged_user && ! $user_id ) {
				$user_id = Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id( true );
			}
			$owner = $use_id_from_unlogged_user ? $user_id : (int) $user_id;
			if ( ! Alg_WC_Wish_List_Store::list_exists( $owner, $index ) ) {
				return false;
			}
			$metas = Alg_WC_Wish_List_Store::get_metas( $owner, $index );
			if ( ! isset( $metas[ $item_id ] ) || ! is_array( $metas[ $item_id ] ) ) {
				$metas[ $item_id ] = array();
			}
			$metas[ $item_id ][ $meta_key ] = $meta_value;

			// If there is nothing left for the item, erase it from database.
			if ( empty( array_filter( $metas[ $item_id ] ) ) ) {
				unset( $metas[ $item_id ] );
			}
			Alg_WC_Wish_List_Store::set_metas( $owner, $index, $metas );

			return $item_id;
		}

		/**
		 * Remove item from wishlist user.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 *
		 * @param         $item_id
		 * @param   null  $user_id
		 * @param   bool  $use_id_from_unlogged_user
		 *
		 * @throws Exception
		 * @return bool
		 */
		public static function remove_item_from_wish_list( $item_id, $user_id = null, $use_id_from_unlogged_user = false, $automatic = false ) {
			if ( $use_id_from_unlogged_user && ! $user_id ) {
				$user_id = Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id( true );
			}
			$owner   = $use_id_from_unlogged_user ? $user_id : (int) $user_id;
			$removed = Alg_WC_Wish_List_Store::change( $owner, function () use ( $owner, $item_id, $automatic ) {
				/**
				 * Filters if a list keeps a product that was bought or added to the cart.
				 *
				 * @since 4.0.0
				 */
				$keep    = function ( $index ) use ( $owner, $item_id, $automatic ) {
					return $automatic && apply_filters( 'alg_wc_wl_keep_item', false, $owner, $index, $item_id );
				};
				$removed = ! $keep( null ) && Alg_WC_Wish_List_Store::remove_item( $owner, $item_id );
				if ( Alg_WC_Wish_List_Store::has_named_lists() ) {
					foreach ( array_keys( Alg_WC_Wish_List_Store::read( $owner, 'items' ) ) as $index ) {
						$removed = ( ! $keep( $index ) && Alg_WC_Wish_List_Store::remove_item( $owner, $item_id, $index ) ) || $removed;
					}
				}

				return $removed;
			} );
			if ( $removed ) {
				do_action( 'alg_wc_wl_item_removed', $item_id, $use_id_from_unlogged_user, $user_id );
			}

			return $removed;
		}

		/**
		 * Check if an item is already in the user wishlist.
		 *
		 * @version 3.0.10
		 * @since   1.0.0
		 *
		 * @param         $item_id
		 * @param   null  $user_id
		 * @param   bool  $use_id_from_unlogged_user
		 *
		 * @throws Exception
		 * @return bool
		 */
		public static function is_item_in_wish_list( $item_id, $user_id = null, $use_id_from_unlogged_user = false ) {

			$wishlisted_items = Alg_WC_Wish_List::get_wish_list( $user_id, $use_id_from_unlogged_user );

			if ( 'yes' === get_option( 'alg_wc_wl_multiple_wishlist_enabled', 'no' ) ) {

				$multiple_wishlisted_items = Alg_WC_Wish_List::get_multiple_wishlist_unique_items( $use_id_from_unlogged_user ? $user_id : (int) $user_id );

				if ( is_array( $wishlisted_items ) && count( $wishlisted_items ) > 0 && is_array( $multiple_wishlisted_items ) && count( $multiple_wishlisted_items ) > 0 ) {
					// Merge the arrays
					$merged_items = array_merge( $wishlisted_items, $multiple_wishlisted_items );

					// Remove duplicates
					$wishlisted_items = array_unique( $merged_items );
				} else if ( is_array( $multiple_wishlisted_items ) && count( $multiple_wishlisted_items ) > 0 ) {
					$wishlisted_items = $multiple_wishlisted_items;
				}

			}

			$response = false;
			if ( is_array( $wishlisted_items ) && count( $wishlisted_items ) > 0 ) {
				$index = array_search( $item_id, $wishlisted_items );
				if ( $index === false ) {
					$response = false;
				} else {
					$response = true;
				}
			} else {
				$response = false;
			}

			return $response;
		}

		/**
		 * Remove or add an Item from User Wishlist
		 *
		 * @version 1.1.6
		 * @since   1.0.0
		 *
		 * @param         $item_id
		 * @param   null  $user_id
		 * @param   bool  $use_id_from_unlogged_user
		 *
		 * @throws Exception
		 * @return bool|false|int
		 */
		public static function toggle_item_from_wish_list( $item_id, $user_id = null, $use_id_from_unlogged_user = false ) {
			if ( self::is_item_in_wish_list( $item_id, $user_id, $use_id_from_unlogged_user ) ) {
				$response = self::remove_item_from_wish_list( $item_id, $user_id, $use_id_from_unlogged_user );
			} else {
				$response = self::add_item_to_wish_list( $item_id, $user_id, $use_id_from_unlogged_user );
			}

			return $response;
		}

		/**
		 * Returns class name
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 * @return  type
		 */
		public static function get_class_name() {
			return get_called_class();
		}

	}

}