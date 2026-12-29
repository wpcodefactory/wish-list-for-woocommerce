<?php
/**
 * Wishlist for WooCommerce - Privacy.
 *
 * Adds the wishlist data to the export and erase tools of WordPress (Tools > Export Personal Data).
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Privacy' ) ) {

	class Alg_WC_Wish_List_Privacy {

		/**
		 * init.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function init() {
			add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'add_exporter' ) );
			add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'add_eraser' ) );
		}

		/**
		 * add_exporter.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   array  $exporters
		 *
		 * @return array
		 */
		public static function add_exporter( $exporters ) {
			$exporters['alg-wc-wish-list'] = array(
				'exporter_friendly_name' => __( 'Wishlist', 'wish-list-for-woocommerce' ),
				'callback'               => array( __CLASS__, 'export' ),
			);

			return $exporters;
		}

		/**
		 * add_eraser.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   array  $erasers
		 *
		 * @return array
		 */
		public static function add_eraser( $erasers ) {
			$erasers['alg-wc-wish-list'] = array(
				'eraser_friendly_name' => __( 'Wishlist', 'wish-list-for-woocommerce' ),
				'callback'             => array( __CLASS__, 'erase' ),
			);

			return $erasers;
		}

		/**
		 * export.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $email
		 *
		 * @return array
		 */
		public static function export( $email ) {
			$data = array();
			$user = get_user_by( 'email', $email );
			if ( $user ) {
				$owner = (int) $user->ID;
				foreach ( array_merge( array( null ), array_keys( Alg_WC_Wish_List_Store::get_names( $owner ) ) ) as $index ) {
					$metas = Alg_WC_Wish_List_Store::get_metas( $owner, $index );
					foreach ( Alg_WC_Wish_List_Store::get_items( $owner, $index ) as $item_id ) {
						$product = wc_get_product( $item_id );
						$fields  = array(
							__( 'List', 'wish-list-for-woocommerce' )     => Alg_WC_Wish_List_Store::get_name( $owner, $index ),
							__( 'Product', 'wish-list-for-woocommerce' )  => $product ? $product->get_name() : '#' . $item_id,
							__( 'Quantity', 'wish-list-for-woocommerce' ) => $metas[ $item_id ]['quantity'] ?? '',
							__( 'Note', 'wish-list-for-woocommerce' )     => $metas[ $item_id ]['note'] ?? '',
						);
						$data[]  = self::get_export_item( 'item-' . ( null === $index ? 'default' : $index ) . '-' . $item_id, $fields );
					}
				}
			}
			foreach ( self::get_stock_alerts( $email ) as $id => $alert ) {
				$data[] = self::get_export_item( 'stock-alert-' . md5( $id ), array(
					__( 'Back in stock emails to', 'wish-list-for-woocommerce' ) => $alert['email'],
				) );
			}

			/**
			 * Filters the wishlist data in the export of a person.
			 *
			 * @since 4.0.0
			 */
			return array( 'data' => apply_filters( 'alg_wc_wl_privacy_export', $data, $email, $user ), 'done' => true );
		}

		/**
		 * Returns one group of fields for the export.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $id
		 * @param   array   $fields  Name => value. Empty values are left out.
		 *
		 * @return array
		 */
		public static function get_export_item( $id, $fields ) {
			$data = array();
			foreach ( $fields as $name => $value ) {
				if ( '' !== (string) $value ) {
					$data[] = array( 'name' => $name, 'value' => $value );
				}
			}

			return array(
				'group_id'    => 'alg-wc-wish-list',
				'group_label' => __( 'Wishlist', 'wish-list-for-woocommerce' ),
				'item_id'     => $id,
				'data'        => $data,
			);
		}

		/**
		 * erase.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $email
		 *
		 * @return array
		 */
		public static function erase( $email ) {
			$removed = false;
			$user    = get_user_by( 'email', $email );
			if ( $user && ( Alg_WC_Wish_List_Store::get_all_items( (int) $user->ID ) || Alg_WC_Wish_List_Store::get_names( (int) $user->ID ) ) ) {
				Alg_WC_Wish_List_Store::delete_all( (int) $user->ID );
				$removed = true;
			}
			$alerts = self::get_stock_alerts( $email );
			if ( ! empty( $alerts ) ) {
				update_option( 'alg_wc_wl_stock_alert', array_diff_key( (array) get_option( 'alg_wc_wl_stock_alert', array() ), $alerts ), false );
				$removed = true;
			}

			return array(
				/**
				 * Filters if wishlist data of a person was erased. Erase more data here.
				 *
				 * @since 4.0.0
				 */
				'items_removed'  => (bool) apply_filters( 'alg_wc_wl_privacy_erase', $removed, $email, $user ),
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		/**
		 * Returns the back in stock alerts of an email address.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $email
		 *
		 * @return array
		 */
		protected static function get_stock_alerts( $email ) {
			return array_filter( (array) get_option( 'alg_wc_wl_stock_alert', array() ), function ( $alert ) use ( $email ) {
				return is_array( $alert ) && isset( $alert['email'] ) && 0 === strcasecmp( (string) $alert['email'], $email );
			} );
		}

	}

}
