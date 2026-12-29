<?php
/**
 * Wish List for WooCommerce - Stock Manager.
 *
 * @version 3.4.7
 * @since   1.3.2
 * @author  WPFactory.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Stock_Manager' ) ) {

	class Alg_WC_Wish_List_Stock_Manager {

		public $option_stock_alert = 'alg_wc_wl_stock_alert';

		/**
		 * init.
		 *
		 * @version 2.1.7
		 * @since   2.0.1
		 */
		function init() {
			add_filter( 'woocommerce_email_classes', array( $this, 'add_stock_email' ) );
			add_action( 'update_postmeta', array( $this, 'trigger_wc_product_stock_change' ), 10, 4 );
			add_action( 'init', array( $this, 'save_stock_alert_infs' ) );
			add_action( 'alg_wcwl_wc_product_stock_change_instock', array( $this, 'notify_users' ) );
			add_action( 'alg_wc_wl_guest_moved_to_user', array( $this, 'move_guest_alert_to_user' ), 10, 2 );
			add_action( 'alg_wc_wl_unsubscribe_stock', array( $this, 'unsubscribe' ) );
			add_action( Alg_WC_Wish_List_Actions::WISH_LIST_TABLE_AFTER, array(
				$this,
				'add_stock_alert_on_template'
			) );
		}

		/**
		 * Trigger an action when a product changes its stock
		 *
		 * "alg_wcwl_wc_product_stock_change" when product stock changes
		 * "alg_wcwl_wc_product_stock_change_instock" when product is in stock
		 * "alg_wcwl_wc_product_stock_change_outofstock" when product gets out of stock
		 *
		 * @version 2.1.7
		 * @since   1.3.2
		 *
		 * @param $meta_id
		 * @param $object_id
		 * @param $meta_key
		 * @param $new_meta_value
		 */
		public function trigger_wc_product_stock_change( $meta_id, $object_id, $meta_key, $new_meta_value ) {
			if (
				$meta_key != '_stock_status' ||
				! in_array( get_post_type( $object_id ), array(
					'product_variation',
					'product'
				) ) ||
				! filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_STOCK_ALERT, true ), FILTER_VALIDATE_BOOLEAN ) ||
				( ! empty( $stock_settings = get_option( 'woocommerce_alg_wc_wl_stock_settings', '' ) ) && 'yes' !== ( $stock_settings['enabled'] ?? 'yes' ) )
			) {
				return;
			}
			$old_meta_value = get_post_meta( $object_id, $meta_key, true );
			if ( $new_meta_value != $old_meta_value ) {
				do_action( "alg_wcwl_wc_product_stock_change", $new_meta_value, $object_id, $meta_key );
				do_action( "alg_wcwl_wc_product_stock_change_{$new_meta_value}", $object_id, $meta_key );
			}
		}

		/**
		 * Saves stock alert info in database.
		 *
		 * @version 3.4.5
		 * @since   1.3.2
		 *
		 * @param   null  $args
		 *
		 * @throws Exception
		 * @return bool
		 */
		public function save_stock_alert_infs( $args = null ) {
			$args = wp_parse_args( $args = array(
				'email'  => isset( $args['email'] ) ? $args['email'] : null,
				'enable' => isset( $args['enable'] ) ? $args['enable'] : null,
			) );

			if ( isset( $_REQUEST['alg_wcwl_user_stock_alert_form'] ) ) {
				$posted_nonce = isset( $_POST['alg_wcwl_user_stock_alert_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['alg_wcwl_user_stock_alert_nonce'] ) ) : '';
				if ( empty( $posted_nonce ) || ! wp_verify_nonce( $posted_nonce, 'alg_wcwl_user_stock_alert_action' ) ) {
					return false;
				}
			}

			if ( $args['email'] == null ) {
				$args['email'] = isset( $_REQUEST['alg_wcwl_user_stock_alert_email'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['alg_wcwl_user_stock_alert_email'] ) ) : null;
			}

			if ( $args['enable'] == null ) {
				if ( ! isset( $_REQUEST['alg_wcwl_user_stock_alert_form'] ) ) {
					return false;
				}
				$args['enable'] = isset( $_REQUEST['alg_wcwl_user_stock_alert'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['alg_wcwl_user_stock_alert'] ) ) : false;
			}

			$args['enable'] = filter_var( $args['enable'], FILTER_VALIDATE_BOOLEAN );

			if ( ! filter_var( filter_var( $args['email'], FILTER_SANITIZE_EMAIL ), FILTER_VALIDATE_EMAIL ) ) {
				return false;
			}

			$stock_alert_opt = get_option( $this->option_stock_alert, array() );

			if ( is_user_logged_in() ) {
				$user    = wp_get_current_user();
				$user_id = $user->ID;
			} else {
				$user_id = Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id();
			}
			if ( empty( $user_id ) ) {
				return false;
			}

			$stock_alert_opt[ $user_id ] = array(
				'is_registered' => is_user_logged_in(),
				'email'         => $args['email'],
				'enable'        => $args['enable']
			);

			// Autoload off: this option can grow large with guest subscriptions.
			update_option( $this->option_stock_alert, $stock_alert_opt, false );
		}

		/**
		 * Add a custom stock email to the list of emails WooCommerce should load
		 *
		 * @version 1.6.3
		 * @since   1.3.2
		 *
		 * @param $email_classes
		 *
		 * @return mixed
		 */
		public function add_stock_email( $email_classes ) {
			if ( 'yes' !== get_option( Alg_WC_Wish_List_Settings_List::OPTION_STOCK_ALERT, 'yes' ) ) {
				return $email_classes;
			}
			$email_classes['Alg_WC_Wish_List_Stock_Email'] = new Alg_WC_Wish_List_Stock_Email();

			return $email_classes;
		}

		/**
		 * get_guest_users_to_notify.
		 *
		 * @version 4.0.0
		 * @since   1.3.2
		 *
		 * @param $product_id
		 *
		 * @throws Exception
		 * @return array
		 */
		public function get_guest_users_to_notify( $product_id ) {
			$stock_alert_opt = $this->get_alerts();
			$users           = array();
			$expired         = array();

			foreach ( $stock_alert_opt as $user_id => $user ) {
				if ( ! empty( $user['is_registered'] ) ) {
					continue;
				}
				// The list of a guest is deleted after some time. The alert has no use without it.
				if (
					false === get_transient( Alg_WC_Wish_List_Transients::WISH_LIST . $user_id ) &&
					false === get_transient( Alg_WC_Wish_List_Transients::WISH_LIST_MULTIPLE_STORE . $user_id )
				) {
					$expired[] = $user_id;
					continue;
				}
				if (
					! filter_var( $user['enable'], FILTER_VALIDATE_BOOLEAN ) ||
					! in_array( absint( $product_id ), Alg_WC_Wish_List_Store::get_all_items( (string) $user_id ), true )
				) {
					continue;
				}
				$users[] = array( 'email' => $user['email'], 'user_id' => $user_id, 'is_registered' => false );
			}
			if ( ! empty( $expired ) ) {
				update_option( $this->option_stock_alert, array_diff_key( $this->get_alerts(), array_flip( $expired ) ), false );
			}

			return $users;
		}

		/**
		 * Returns the saved alerts, by user ID or guest ID.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array
		 */
		public function get_alerts() {
			$alerts = get_option( $this->option_stock_alert, array() );

			return is_array( $alerts ) ? $alerts : array();
		}

		/**
		 * Keeps the alert of a guest who logs in or registers.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $guest_id
		 * @param   int     $user_id
		 */
		public function move_guest_alert_to_user( $guest_id, $user_id ) {
			$alerts = $this->get_alerts();
			if ( ! isset( $alerts[ $guest_id ] ) ) {
				return;
			}
			if ( ! isset( $alerts[ $user_id ] ) ) {
				$alerts[ $user_id ] = array_merge( $alerts[ $guest_id ], array( 'is_registered' => true ) );
			}
			unset( $alerts[ $guest_id ] );
			update_option( $this->option_stock_alert, $alerts, false );
		}

		/**
		 * Turns the alert off from the link in the email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $owner
		 */
		public function unsubscribe( $owner ) {
			$owner  = Alg_WC_Wish_List_Store::normalize_owner( $owner );
			$alerts = $this->get_alerts();
			$user   = Alg_WC_Wish_List_Store::is_user( $owner ) ? get_userdata( $owner ) : false;
			if ( ! $user && ! isset( $alerts[ $owner ] ) ) {
				return;
			}
			$alerts[ $owner ] = array_merge(
				array( 'is_registered' => (bool) $user, 'email' => $user ? $user->user_email : '' ),
				$alerts[ $owner ] ?? array(),
				array( 'enable' => false )
			);
			update_option( $this->option_stock_alert, $alerts, false );
		}

		/**
		 * get_registered_users_to_notify.
		 *
		 * @version 4.0.0
		 * @since   1.3.2
		 *
		 * @param $product_id
		 *
		 * @return array
		 */
		public function get_registered_users_to_notify( $product_id ) {
			$stock_alert_opt = $this->get_alerts();
			$users           = array();
			foreach ( array_chunk( Alg_WC_Wish_List_Store::get_users_with_item( $product_id ), 500 ) as $user_ids ) {
				$found = get_users( array(
					'include' => $user_ids,
					'fields'  => array( 'ID', 'user_email' ),
				) );
				foreach ( $found as $user ) {
					$email  = $user->user_email;
					$enable = true;
					if ( array_key_exists( $user->ID, $stock_alert_opt ) ) {
						$email  = $stock_alert_opt[ $user->ID ]['email'];
						$enable = $stock_alert_opt[ $user->ID ]['enable'];
					}
					if ( $enable ) {
						$users[] = array( 'email' => $email, 'user_id' => (int) $user->ID, 'is_registered' => true );
					}
				}
			}

			return $users;
		}

		/**
		 * Join in stock products to subscribed customers
		 *
		 * @version 2.1.7
		 *
		 * @param $product_id
		 *
		 * @throws Exception
		 * @return bool
		 */
		public function notify_users( $product_id ) {
			$stock_alert_admin_opt = filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_STOCK_ALERT, 'yes' ), FILTER_VALIDATE_BOOLEAN );
			if ( ! $stock_alert_admin_opt ) {
				return false;
			}
			$registered_users   = $this->get_registered_users_to_notify( $product_id );
			$unregistered_users = $this->get_guest_users_to_notify( $product_id );
			$unique_items       = array_unique( wp_list_pluck( array_merge( $registered_users, $unregistered_users ), 'email' ) );
			$this->push_email_info_to_bkg_process_queue( $product_id, array_intersect_key( array_merge( $registered_users, $unregistered_users ), $unique_items ) );
		}

		/**
		 * Pushes email info to background process queue.
		 *
		 * @version 1.9.4
		 * @since   1.3.2
		 *
		 * @param $product_id
		 * @param $users
		 *
		 */
		public function push_email_info_to_bkg_process_queue( $product_id, $users ) {
			$bkg_process = Alg_WC_Wish_List_Core::$bkg_process;
			foreach ( $users as $user ) {
				$bkg_process->push_to_queue( array(
					'product_id'      => $product_id,
					'email'           => $user['email'],
					'user_id'         => $user['user_id'],
					'user_registered' => $user['is_registered']
				) );
			}
			$bkg_process->save()->dispatch();
		}

		/**
		 * Adds stock alert on wish list template.
		 *
		 * @version 3.4.7
		 * @since   1.3.2
		 */
		public function add_stock_alert_on_template() {
			// The owner's tools are not shown on a shared list.
			if ( Alg_WC_Wish_List_Query_Vars::is_shared_view() ) {
				return;
			}

			$args                        = array();
			$stock_alert                 = filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_STOCK_ALERT, true ), FILTER_VALIDATE_BOOLEAN );
			$args['stock_alert']         = $stock_alert;
			$args['stock_alert_enabled'] = $stock_alert;
			$args['stock_alert_email']   = '';
			$params                      = get_query_var( 'params' );
			$is_email                    = isset( $params['is_email'] ) ? $params['is_email'] : false;

			if (
				! $stock_alert ||
				$is_email
			) {
				return;
			}

			$stock_alert_opt = get_option( $this->option_stock_alert, array() );
			if ( is_user_logged_in() ) {
				$user    = wp_get_current_user();
				$user_id = $user->ID;
			} else {
				$user_id = Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id();
			}

			if ( array_key_exists( $user_id, $stock_alert_opt ) ) {
				$args['stock_alert_enabled'] = filter_var( $stock_alert_opt[ $user_id ]['enable'], FILTER_VALIDATE_BOOLEAN );
				$args['stock_alert_email']   = filter_var( $stock_alert_opt[ $user_id ]['email'], FILTER_SANITIZE_EMAIL );
			} else {
				if ( is_user_logged_in() ) {
					$args['stock_alert_email'] = filter_var( $user->user_email, FILTER_SANITIZE_EMAIL );
				}
			}

			/*wc_get_template( 'alg_wcwl_stock_alert.php', $args );*/
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted template HTML rendered by plugin/theme template loader.
			echo alg_wc_wl_locate_template( 'alg_wcwl_stock_alert.php', $args );

		}


	}
}