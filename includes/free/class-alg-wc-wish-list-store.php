<?php
/**
 * Wishlist for WooCommerce - Store.
 *
 * One place that reads and changes the lists of a customer. The customer is the "owner": a user ID (integer) for
 * registered customers, or the guest ID (text) for visitors.
 *
 * Lists are identified by their index: `null` is the default list, 0 and up are the named lists.
 * Notes and quantities of named lists are stored under the tab ID, which is the index plus one.
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Store' ) ) {

	class Alg_WC_Wish_List_Store {

		/**
		 * User meta with the settings of each list.
		 *
		 * @since 4.0.0
		 */
		const LISTS_USER_META = '_alg_wc_wl_lists';

		/**
		 * Transient prefix with the settings of each list of a guest.
		 *
		 * @since 4.0.0
		 */
		const LISTS_TRANSIENT = 'alg_wc_wl_lists_';

		/**
		 * User meta with the number of different products in all lists. It is only kept when named lists are on.
		 *
		 * @since 4.0.0
		 */
		const TOTAL_USER_META = '_alg_wc_wl_total';

		/**
		 * Counter of nested changes, so that a product is counted once.
		 *
		 * @since 4.0.0
		 *
		 * @var int
		 */
		protected static $depth = 0;

		/**
		 * init.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function init() {
			add_filter( 'alg_wc_wl_guest_wishlist_synced_transients', array( __CLASS__, 'sync_lists_transient' ) );
			// The numbers of the products stay right when a customer is deleted.
			add_action( 'delete_user', array( __CLASS__, 'delete_all' ), 10, 1 );
			add_action( 'wpmu_delete_user', array( __CLASS__, 'delete_all' ), 10, 1 );
		}

		/**
		 * Keeps the settings of guest lists as long as the lists themselves.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   array  $transients
		 *
		 * @return array
		 */
		public static function sync_lists_transient( $transients ) {
			$transients[] = self::LISTS_TRANSIENT;

			return $transients;
		}

		/**
		 * Turns an ID into an owner. Guest IDs have ten characters or more, so shorter numbers are user IDs.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   mixed  $id
		 *
		 * @return int|string
		 */
		public static function normalize_owner( $id ) {
			if ( is_string( $id ) && ctype_digit( $id ) && strlen( $id ) < 10 ) {
				return (int) $id;
			}

			return $id;
		}

		/**
		 * Returns the owner of the lists for the current visitor.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   bool  $create  Create a guest ID when the visitor has none.
		 *
		 * @return int|string Empty string when there is no owner.
		 */
		public static function current_owner( $create = false ) {
			return is_user_logged_in() ? get_current_user_id() : (string) Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id( $create );
		}

		/**
		 * is_user.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 *
		 * @return bool
		 */
		public static function is_user( $owner ) {
			return is_int( $owner ) && $owner > 0;
		}

		/**
		 * Checks if the current visitor may change a wishlist.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public static function current_visitor_can_edit() {
			return is_user_logged_in() || true === apply_filters( 'alg_wc_wl_can_toggle_unlogged', true );
		}

		/**
		 * Checks if named lists are enabled.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public static function has_named_lists() {
			return 'yes' === get_option( 'alg_wc_wl_multiple_wishlist_enabled', 'no' );
		}

		/**
		 * Returns the user meta key and the transient prefix of a type of data.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $type
		 *
		 * @return array
		 */
		protected static function get_keys( $type ) {
			$keys = array(
				'names'         => array( Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_MULTIPLE_NAME, Alg_WC_Wish_List_Transients::WISH_LIST_MULTIPLE ),
				'items'         => array( Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_MULTIPLE, Alg_WC_Wish_List_Transients::WISH_LIST_MULTIPLE_STORE ),
				'metas'         => array( Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_METAS_MULTIPLE, Alg_WC_Wish_List_Transients::WISH_LIST_METAS_MULTIPLE_STORE ),
				'default_metas' => array( Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_METAS, Alg_WC_Wish_List_Transients::WISH_LIST_METAS ),
				'lists'         => array( self::LISTS_USER_META, self::LISTS_TRANSIENT ),
			);

			return $keys[ $type ];
		}

		/**
		 * Reads one type of data. It is always an array.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   string      $type  names, items, metas, default_metas or lists.
		 *
		 * @return array
		 */
		public static function read( $owner, $type ) {
			$owner = self::normalize_owner( $owner );
			if ( empty( $owner ) ) {
				return array();
			}
			$keys  = self::get_keys( $type );
			$value = self::is_user( $owner ) ? get_user_meta( $owner, $keys[0], true ) : get_transient( $keys[1] . $owner );

			return is_array( $value ) ? $value : array();
		}

		/**
		 * Writes one type of data.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   string      $type
		 * @param   array       $value
		 */
		public static function write( $owner, $type, $value ) {
			$owner = self::normalize_owner( $owner );
			if ( empty( $owner ) ) {
				return;
			}
			$keys = self::get_keys( $type );
			if ( self::is_user( $owner ) ) {
				update_user_meta( $owner, $keys[0], wp_slash( $value ) );
			} else {
				Alg_WC_Wish_List_Unlogged_User::save_guest_wishlist( $keys[1] . $owner, $owner, $value );
			}
		}

		/**
		 * Returns the names of the lists, by index.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 *
		 * @return array
		 */
		public static function get_names( $owner ) {
			return self::read( $owner, 'names' );
		}

		/**
		 * Returns the name of the default list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public static function get_default_name() {
			return get_option( 'alg_wc_wl_texts_default_wishlist', __( 'Default Wishlist', 'wish-list-for-woocommerce' ) );
		}

		/**
		 * Returns the name of a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 *
		 * @return string
		 */
		public static function get_name( $owner, $index ) {
			if ( null === $index ) {
				return self::get_default_name();
			}
			$names = self::get_names( $owner );

			return isset( $names[ $index ] ) ? (string) $names[ $index ] : '';
		}

		/**
		 * Checks if a list exists.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 *
		 * @return bool
		 */
		public static function list_exists( $owner, $index ) {
			return null === $index || array_key_exists( $index, self::get_names( $owner ) );
		}

		/**
		 * Turns the tab ID of a page or a request into the index of a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   mixed  $tab_id
		 *
		 * @return int|null
		 */
		public static function tab_to_index( $tab_id ) {
			$tab_id = is_numeric( $tab_id ) ? (int) $tab_id : 0;

			return $tab_id > 0 ? $tab_id - 1 : null;
		}

		/**
		 * Returns the product IDs of a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 *
		 * @return array
		 */
		public static function get_items( $owner, $index = null ) {
			$owner = self::normalize_owner( $owner );
			if ( empty( $owner ) ) {
				return array();
			}
			if ( null === $index ) {
				$items = self::is_user( $owner ) ? get_user_meta( $owner, Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM, false ) : get_transient( Alg_WC_Wish_List_Transients::WISH_LIST . $owner );
			} else {
				$lists = self::read( $owner, 'items' );
				$items = $lists[ $index ] ?? array();
			}

			return Alg_WC_Wish_List::sanitize_wish_list_items( $items );
		}

		/**
		 * Returns the product IDs of all lists together, each one once.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 *
		 * @return array
		 */
		public static function get_all_items( $owner ) {
			$items = self::get_items( $owner );
			if ( self::has_named_lists() ) {
				$items = array_merge( $items, Alg_WC_Wish_List::sanitize_wish_list_items( self::read( $owner, 'items' ) ) );
			}

			return array_values( array_unique( $items ) );
		}

		/**
		 * Returns the customers who have a product in one of their lists.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int  $item_id
		 *
		 * @return int[] User IDs.
		 */
		public static function get_users_with_item( $item_id ) {
			global $wpdb;
			$item_id = absint( $item_id );
			if ( ! $item_id ) {
				return array();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a fast ID lookup, WP_User_Query cannot search both types of lists at once.
			$user_ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s", Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM, $item_id ) );
			$user_ids = array_map( 'intval', $user_ids );
			if ( self::has_named_lists() ) {
				// Named lists are saved together in one field. The search finds the candidates, the list itself decides.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- see above.
				$candidates = $wpdb->get_col( $wpdb->prepare(
					"SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND ( meta_value LIKE %s OR meta_value LIKE %s )",
					Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_MULTIPLE,
					'%' . $wpdb->esc_like( ';i:' . $item_id . ';' ) . '%',
					'%' . $wpdb->esc_like( ':"' . $item_id . '";' ) . '%'
				) );
				foreach ( array_diff( array_map( 'intval', $candidates ), $user_ids ) as $user_id ) {
					if ( in_array( $item_id, self::get_all_items( $user_id ), true ) ) {
						$user_ids[] = $user_id;
					}
				}
			}
			sort( $user_ids );

			return $user_ids;
		}

		/**
		 * Returns the notes, quantities and options saved for the products of a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 *
		 * @return array
		 */
		public static function get_metas( $owner, $index = null ) {
			if ( null === $index ) {
				return self::read( $owner, 'default_metas' );
			}
			$metas = self::read( $owner, 'metas' );

			return isset( $metas[ $index + 1 ] ) && is_array( $metas[ $index + 1 ] ) ? $metas[ $index + 1 ] : array();
		}

		/**
		 * Saves the notes, quantities and options for the products of a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 * @param   array       $list_metas
		 */
		public static function set_metas( $owner, $index, $list_metas ) {
			if ( null === $index ) {
				self::write( $owner, 'default_metas', $list_metas );

				return;
			}
			$metas = self::read( $owner, 'metas' );
			if ( empty( $list_metas ) ) {
				unset( $metas[ $index + 1 ] );
			} else {
				$metas[ $index + 1 ] = $list_metas;
			}
			self::write( $owner, 'metas', $metas );
		}

		/**
		 * Returns the settings of a list, like who may see it.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 *
		 * @return array
		 */
		public static function get_list_settings( $owner, $index = null ) {
			$lists = self::read( $owner, 'lists' );
			$key   = null === $index ? 'default' : $index;

			return isset( $lists['lists'][ $key ] ) && is_array( $lists['lists'][ $key ] ) ? $lists['lists'][ $key ] : array();
		}

		/**
		 * Changes settings of a list. A setting with the value null is removed.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 * @param   array       $settings
		 */
		public static function update_list_settings( $owner, $index, $settings ) {
			$lists = self::read( $owner, 'lists' );
			$key   = null === $index ? 'default' : $index;
			$new   = array_filter( array_merge( self::get_list_settings( $owner, $index ), $settings ), function ( $value ) {
				return null !== $value;
			} );
			if ( empty( $new ) ) {
				unset( $lists['lists'][ $key ] );
			} else {
				$lists['lists'][ $key ] = $new;
			}
			self::write( $owner, 'lists', $lists );
		}

		/**
		 * Checks if only the owner may open the list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 *
		 * @return bool
		 */
		public static function is_private( $owner, $index = null ) {
			$settings = self::get_list_settings( $owner, $index );

			return ! empty( $settings['private'] );
		}

		/**
		 * Cleans the name of a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   mixed  $name  Name without slashes.
		 *
		 * @return string
		 */
		public static function clean_name( $name ) {
			$name = is_scalar( $name ) ? trim( sanitize_text_field( (string) $name ) ) : '';

			return function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 100 ) : substr( $name, 0, 100 );
		}

		/**
		 * Creates a named list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   string      $name
		 *
		 * @return int|WP_Error Index of the new list.
		 */
		public static function create_list( $owner, $name ) {
			$name = self::clean_name( $name );
			if ( '' === $name ) {
				return new WP_Error( 'empty_name', __( 'Please enter a name for the list.', 'wish-list-for-woocommerce' ) );
			}
			$names = self::get_names( $owner );
			// Stops scripts from filling the database, a customer does not get here.
			if ( count( $names ) >= (int) apply_filters( 'alg_wc_wl_max_lists_per_customer', 200 ) ) {
				return new WP_Error( 'too_many_lists', __( 'You have too many lists. Please delete one first.', 'wish-list-for-woocommerce' ) );
			}
			// A new list never takes the place of a deleted one, so old links and notes do not show up in it.
			$lists = self::read( $owner, 'lists' );
			$index = max( array_merge(
				array( 0, (int) ( $lists['next'] ?? 0 ) ),
				array_map( function ( $key ) {
					return (int) $key + 1;
				}, array_merge( array_keys( $names ), array_keys( self::read( $owner, 'items' ) ) ) ),
				array_map( 'intval', array_keys( self::read( $owner, 'metas' ) ) )
			) );
			$names[ $index ] = $name;
			$lists['next']   = $index + 1;
			self::write( $owner, 'names', $names );
			self::write( $owner, 'lists', $lists );
			do_action( 'alg_wc_wl_list_created', $owner, $index, $name );

			return $index;
		}

		/**
		 * Renames a named list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $index
		 * @param   string      $name
		 *
		 * @return true|WP_Error
		 */
		public static function rename_list( $owner, $index, $name ) {
			$name  = self::clean_name( $name );
			$names = self::get_names( $owner );
			if ( '' === $name ) {
				return new WP_Error( 'empty_name', __( 'Please enter a name for the list.', 'wish-list-for-woocommerce' ) );
			}
			if ( null === $index || ! array_key_exists( $index, $names ) ) {
				return new WP_Error( 'no_list', __( 'This list does not exist anymore.', 'wish-list-for-woocommerce' ) );
			}
			$names[ $index ] = $name;
			self::write( $owner, 'names', $names );

			return true;
		}

		/**
		 * Deletes a named list with its notes and settings.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $index
		 */
		public static function delete_list( $owner, $index ) {
			if ( null === $index || ! self::list_exists( $owner, $index ) ) {
				return;
			}
			do_action( 'alg_wc_wl_before_list_deleted', $owner, $index );
			self::change( $owner, function () use ( $owner, $index ) {
				foreach ( array( 'names' => $index, 'items' => $index, 'metas' => $index + 1 ) as $type => $key ) {
					$data = self::read( $owner, $type );
					if ( array_key_exists( $key, $data ) ) {
						unset( $data[ $key ] );
						self::write( $owner, $type, $data );
					}
				}
				$lists = self::read( $owner, 'lists' );
				unset( $lists['lists'][ $index ] );
				$lists['next'] = max( (int) ( $lists['next'] ?? 0 ), $index + 1 );
				self::write( $owner, 'lists', $lists );
			} );
		}

		/**
		 * Copies a list, with its notes and quantities, to a new named list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 * @param   string      $name
		 *
		 * @return int|WP_Error Index of the new list.
		 */
		public static function duplicate_list( $owner, $index, $name ) {
			if ( ! self::list_exists( $owner, $index ) ) {
				return new WP_Error( 'no_list', __( 'This list does not exist anymore.', 'wish-list-for-woocommerce' ) );
			}
			$items     = self::get_items( $owner, $index );
			$metas     = self::get_metas( $owner, $index );
			$new_index = self::create_list( $owner, $name );
			if ( ! is_wp_error( $new_index ) ) {
				self::change( $owner, function () use ( $owner, $new_index, $items, $metas ) {
					self::set_named_items( $owner, $new_index, $items );
					if ( ! empty( $metas ) ) {
						self::set_metas( $owner, $new_index, $metas );
					}
				} );
			}

			return $new_index;
		}

		/**
		 * Saves the product IDs of a named list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $index
		 * @param   array       $items
		 */
		protected static function set_named_items( $owner, $index, $items ) {
			$lists           = self::read( $owner, 'items' );
			$lists[ $index ] = array_values( $items );
			self::write( $owner, 'items', $lists );
		}

		/**
		 * Changes the order of a named list. Products that are not in the list are ignored.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $index
		 * @param   int[]       $item_ids
		 */
		public static function reorder_items( $owner, $index, $item_ids ) {
			$items = self::get_items( $owner, $index );
			if ( empty( $items ) ) {
				return;
			}
			$sorted = array_values( array_intersect( array_unique( $item_ids ), $items ) );
			self::set_named_items( $owner, $index, array_merge( $sorted, array_diff( $items, $sorted ) ) );
		}

		/**
		 * Adds a product to a list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $item_id
		 * @param   int|null    $index
		 */
		public static function add_item( $owner, $item_id, $index = null ) {
			$item_id = absint( $item_id );
			$items   = self::get_items( $owner, $index );
			if ( ! $item_id || in_array( $item_id, $items, true ) ) {
				return;
			}
			if ( null === $index ) {
				Alg_WC_Wish_List_Item::add_item_to_wish_list( $item_id, $owner, ! self::is_user( $owner ) );

				return;
			}
			self::change( $owner, function () use ( $owner, $index, $items, $item_id ) {
				$items[] = $item_id;
				self::set_named_items( $owner, $index, $items );
			} );
			do_action( 'alg_wc_wl_item_added_to_list', $item_id, $owner, $index );
		}

		/**
		 * Removes a product from one list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $item_id
		 * @param   int|null    $index
		 *
		 * @return bool True when the product was in the list.
		 */
		public static function remove_item( $owner, $item_id, $index = null ) {
			$item_id = absint( $item_id );
			$items   = self::get_items( $owner, $index );
			if ( ! in_array( $item_id, $items, true ) ) {
				return false;
			}
			self::change( $owner, function () use ( $owner, $index, $items, $item_id ) {
				if ( null !== $index ) {
					self::set_named_items( $owner, $index, array_diff( $items, array( $item_id ) ) );
				} elseif ( self::is_user( $owner ) ) {
					delete_user_meta( $owner, Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM, $item_id );
				} else {
					Alg_WC_Wish_List_Unlogged_User::save_guest_wishlist( Alg_WC_Wish_List_Transients::WISH_LIST . $owner, $owner, array_values( array_diff( $items, array( $item_id ) ) ) );
				}
			} );

			return true;
		}

		/**
		 * Moves a product, with its note and quantity, to another list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $item_id
		 * @param   int|null    $from
		 * @param   int|null    $to
		 *
		 * @return true|WP_Error
		 */
		public static function move_item( $owner, $item_id, $from, $to ) {
			$item_id = absint( $item_id );
			if ( $from === $to || ! self::list_exists( $owner, $from ) || ! self::list_exists( $owner, $to ) || ! in_array( $item_id, self::get_items( $owner, $from ), true ) ) {
				return new WP_Error( 'cannot_move', __( 'The product could not be moved. Please reload the page and try again.', 'wish-list-for-woocommerce' ) );
			}
			self::change( $owner, function () use ( $owner, $item_id, $from, $to ) {
				$from_metas = self::get_metas( $owner, $from );
				self::add_item( $owner, $item_id, $to );
				if ( isset( $from_metas[ $item_id ] ) ) {
					$to_metas             = self::get_metas( $owner, $to );
					$to_metas[ $item_id ] = array_merge( (array) $from_metas[ $item_id ], (array) ( $to_metas[ $item_id ] ?? array() ) );
					self::set_metas( $owner, $to, $to_metas );
					unset( $from_metas[ $item_id ] );
					self::set_metas( $owner, $from, $from_metas );
				}
				self::remove_item( $owner, $item_id, $from );
			} );

			return true;
		}

		/**
		 * Puts a product in exactly the lists given, and removes it from the others.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int         $item_id
		 * @param   bool        $in_default
		 * @param   int[]       $indexes
		 */
		public static function set_item_lists( $owner, $item_id, $in_default, $indexes ) {
			$item_id = absint( $item_id );
			self::change( $owner, function () use ( $owner, $item_id, $in_default, $indexes ) {
				if ( $in_default ) {
					self::add_item( $owner, $item_id );
				} else {
					self::remove_item( $owner, $item_id );
				}
				$known = array_unique( array_merge( array_keys( self::get_names( $owner ) ), array_keys( self::read( $owner, 'items' ) ) ) );
				foreach ( $known as $index ) {
					if ( in_array( (int) $index, $indexes, true ) && self::list_exists( $owner, $index ) ) {
						self::add_item( $owner, $item_id, $index );
					} else {
						self::remove_item( $owner, $item_id, $index );
					}
				}
			} );
		}

		/**
		 * Runs a change and keeps the "times added" number of the products right.
		 *
		 * Each customer counts once per product, however many lists hold it.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   callable    $callback
		 *
		 * @return mixed
		 */
		public static function change( $owner, $callback ) {
			if ( self::$depth > 0 ) {
				return $callback();
			}
			$before = self::get_all_items( $owner );
			self::$depth ++;
			try {
				$result = $callback();
			} finally {
				self::$depth --;
			}
			$after  = self::get_all_items( $owner );
			$logged = self::is_user( self::normalize_owner( $owner ) );
			foreach ( array_diff( $after, $before ) as $item_id ) {
				Alg_WC_Wish_List_Item::change_count( $item_id, $logged, 1 );
			}
			foreach ( array_diff( $before, $after ) as $item_id ) {
				Alg_WC_Wish_List_Item::change_count( $item_id, $logged, - 1 );
			}
			if ( $logged && self::has_named_lists() ) {
				update_user_meta( self::normalize_owner( $owner ), self::TOTAL_USER_META, count( $after ) );
			}
			$added   = array_values( array_diff( $after, $before ) );
			$removed = array_values( array_diff( $before, $after ) );
			if ( ! empty( $added ) || ! empty( $removed ) ) {
				do_action( 'alg_wc_wl_lists_changed', self::normalize_owner( $owner ), $added, $removed );
			}

			return $result;
		}

		/**
		 * Deletes everything saved for an owner.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 */
		public static function delete_all( $owner ) {
			$owner = self::normalize_owner( $owner );
			if ( empty( $owner ) ) {
				return;
			}
			do_action( 'alg_wc_wl_before_all_lists_deleted', $owner );
			self::change( $owner, function () use ( $owner ) {
				foreach ( array( 'names', 'items', 'metas', 'default_metas', 'lists' ) as $type ) {
					$keys = self::get_keys( $type );
					if ( self::is_user( $owner ) ) {
						delete_user_meta( $owner, $keys[0] );
					} else {
						delete_transient( $keys[1] . $owner );
					}
				}
				if ( self::is_user( $owner ) ) {
					delete_user_meta( $owner, Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM );
					delete_user_meta( $owner, Alg_WC_Wish_List_User_Metas::WISH_LIST_ITEM_METAS_MULTIPLE_NAME );
				} else {
					delete_transient( Alg_WC_Wish_List_Transients::WISH_LIST . $owner );
				}
			} );
		}

		/**
		 * Moves the lists of a guest to a customer, with notes, quantities and named lists.
		 *
		 * What the customer already has stays as it is.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $guest_id
		 * @param   int     $user_id
		 */
		public static function move_guest_to_user( $guest_id, $user_id ) {
			$user_id = (int) $user_id;
			if ( empty( $guest_id ) || $user_id < 1 ) {
				return;
			}
			$items = self::get_items( $guest_id );
			$names = self::get_names( $guest_id );
			if ( empty( $items ) && empty( $names ) ) {
				return;
			}

			// Default list.
			$has   = self::get_all_items( $user_id );
			$added = array_diff( $items, $has );
			foreach ( $added as $item_id ) {
				self::add_item( $user_id, $item_id );
			}
			self::merge_metas( $user_id, null, array_intersect_key( self::get_metas( $guest_id ), array_flip( self::get_items( $user_id ) ) ) );

			// Named lists. A list with the same name is filled up.
			$user_names = array_map( 'strtolower', array_map( 'strval', self::get_names( $user_id ) ) );
			foreach ( $names as $index => $name ) {
				$new_index = array_search( strtolower( (string) $name ), $user_names, true );
				if ( false === $new_index ) {
					$new_index = self::create_list( $user_id, $name );
				}
				if ( is_wp_error( $new_index ) ) {
					continue;
				}
				foreach ( self::get_items( $guest_id, $index ) as $item_id ) {
					self::add_item( $user_id, $item_id, $new_index );
				}
				self::merge_metas( $user_id, $new_index, self::get_metas( $guest_id, $index ) );
				if ( self::is_private( $guest_id, $index ) ) {
					self::update_list_settings( $user_id, $new_index, array( 'private' => 1 ) );
				}
			}

			do_action( 'alg_wc_wl_guest_moved_to_user', $guest_id, $user_id );
			self::delete_all( $guest_id );
		}

		/**
		 * Adds notes and quantities to a list, without changing the ones that are there.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 * @param   int|null    $index
		 * @param   array       $metas
		 */
		protected static function merge_metas( $owner, $index, $metas ) {
			if ( empty( $metas ) ) {
				return;
			}
			$current = self::get_metas( $owner, $index );
			foreach ( $metas as $item_id => $item_metas ) {
				$current[ $item_id ] = array_merge( (array) $item_metas, (array) ( $current[ $item_id ] ?? array() ) );
			}
			self::set_metas( $owner, $index, $current );
		}

	}

}
