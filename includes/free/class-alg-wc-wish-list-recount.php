<?php
/**
 * Wishlist for WooCommerce - Recount.
 *
 * Before 4.0.0 a product that was only in a named list was not counted. This counts them once, in small groups in the
 * background, after the update or when named lists are turned on.
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Recount' ) ) {

	class Alg_WC_Wish_List_Recount {

		/**
		 * Option with the version of the saved data.
		 *
		 * @since 4.0.0
		 */
		const VERSION_OPTION = 'alg_wc_wl_db_version';

		/**
		 * Option with what the count found so far.
		 *
		 * @since 4.0.0
		 */
		const STATE_OPTION = 'alg_wc_wl_recount_state';

		/**
		 * Background action.
		 *
		 * @since 4.0.0
		 */
		const ACTION = 'alg_wc_wl_recount';

		/**
		 * init.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function init() {
			add_action( self::ACTION, array( __CLASS__, 'run' ) );
			add_action( 'admin_init', array( __CLASS__, 'maybe_start' ) );
			add_action( 'update_option_alg_wc_wl_multiple_wishlist_enabled', array( __CLASS__, 'start' ) );
			add_action( 'add_option_alg_wc_wl_multiple_wishlist_enabled', array( __CLASS__, 'start' ) );
		}

		/**
		 * Starts the count once after the update.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function maybe_start() {
			if ( wp_doing_ajax() || '' !== (string) get_option( self::VERSION_OPTION, '' ) ) {
				return;
			}
			update_option( self::VERSION_OPTION, '4.0.0' );
			self::start();
		}

		/**
		 * start.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function start() {
			if ( ! Alg_WC_Wish_List_Store::has_named_lists() || ! function_exists( 'as_enqueue_async_action' ) ) {
				return;
			}
			update_option( self::STATE_OPTION, array( 'last' => 0, 'extra' => array() ), false );
			as_unschedule_all_actions( self::ACTION );
			as_enqueue_async_action( self::ACTION, array(), 'alg-wc-wl' );
		}

		/**
		 * Counts the next group of customers.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function run() {
			global $wpdb;
			$state = get_option( self::STATE_OPTION );
			if ( ! is_array( $state ) ) {
				return;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- background job that walks through the customers once.
			$user_ids = $wpdb->get_col( $wpdb->prepare(
				"SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND user_id > %d ORDER BY user_id LIMIT 200",
				Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_MULTIPLE,
				$state['last']
			) );
			foreach ( $user_ids as $user_id ) {
				$user_id = (int) $user_id;
				$all     = Alg_WC_Wish_List_Store::get_all_items( $user_id );
				foreach ( array_diff( $all, Alg_WC_Wish_List_Store::get_items( $user_id ) ) as $item_id ) {
					$state['extra'][ $item_id ] = ( $state['extra'][ $item_id ] ?? 0 ) + 1;
				}
				update_user_meta( $user_id, Alg_WC_Wish_List_Store::TOTAL_USER_META, count( $all ) );
				$state['last'] = $user_id;
			}
			if ( ! empty( $user_ids ) ) {
				update_option( self::STATE_OPTION, $state, false );
				as_enqueue_async_action( self::ACTION, array(), 'alg-wc-wl' );

				return;
			}
			self::finish( $state['extra'] );
			delete_option( self::STATE_OPTION );
		}

		/**
		 * Saves the numbers of the products that are in named lists.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   array  $extra  Customers who have the product in a named list only, by product ID.
		 */
		protected static function finish( $extra ) {
			global $wpdb;
			foreach ( $extra as $item_id => $count ) {
				if ( ! in_array( get_post_type( $item_id ), array( 'product', 'product_variation' ), true ) ) {
					continue;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- background job, once per product.
				$count += (int) $wpdb->get_var( $wpdb->prepare(
					"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s",
					Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM,
					$item_id
				) );
				update_post_meta( $item_id, '_alg_wc_wl_added_by_registered_users_count', $count );
			}
		}

	}

}
