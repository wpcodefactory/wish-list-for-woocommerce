<?php
/**
 * Wishlist for WooCommerce - Report
 *
 * @version 3.5.1
 * @since   1.6.7
 * @author  WPFactory.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Report' ) ) {

	class Alg_WC_Wish_List_Report {

		/**
		 * added_item_amount_method_from_registered_users.
		 *
		 * @version 1.9.0
		 *
		 * @var null
		 */
		protected $wish_list_item_users_amount_method_from_registered = null;

		/**
		 * wish_list_item_users_amount_consider_guests.
		 *
		 * @since 2.0.2
		 *
		 * @var null
		 */
		protected $wish_list_item_users_amount_consider_guests = null;

		protected $trash_items = array();

		/**
		 * init.
		 *
		 * @version 1.9.0
		 * @since   1.9.0
		 *
		 */
		function init() {
			// Users Page.
			add_filter( 'manage_users_columns', array( $this, 'admin_users_columns_add' ) );
			add_filter( 'manage_users_custom_column', array( $this, 'admin_users_columns_setup' ), 10, 3 );
			add_action( 'pre_user_query', array( $this, 'admin_users_pre_user_query' ), 10 );
			add_filter( 'manage_users_sortable_columns', array( $this, 'admin_users_sortable_columns' ) );
			// Products Page.
			add_filter( 'manage_edit-' . 'product' . '_columns', array( $this, 'admin_products_columns_add' ) );
			add_action( 'manage_' . 'product' . '_posts_custom_column', array( $this, 'admin_products_columns_setup' ), 30, 2 );
			add_action( 'posts_clauses', array( $this, 'admin_products_posts_clauses' ), 10, 2 );
			add_filter( 'manage_edit-product_sortable_columns', array( $this, 'admin_products_sortable_columns' ) );
			// CSS
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		}

		/**
		 * get_added_item_amount_from_registered_users.
		 *
		 * @version 1.9.7
		 * @since   1.9.0
		 *
		 * @param   null  $args
		 *
		 * @return int
		 */
		function get_wish_list_item_users_amount_from_registered( $args = null ) {
			$args       = wp_parse_args( $args, array(
				'product_id' => '',
				'method'     => 'post_meta' // user_meta || post_meta
			) );
			$product_id = $args['product_id'];
			if ( 'user_meta' === $args['method'] ) {
				$results = $this->get_wish_list_item_users( array(
					'product_id' => $product_id
				) );

				return count( $results );
			} elseif ( 'post_meta' === $args['method'] ) {
				return (int) get_post_meta( $product_id, '_alg_wc_wl_added_by_registered_users_count', true );
			}
		}

		/**
		 * get_users_by_added_product_id.
		 *
		 * @version 4.0.0
		 * @since   1.9.7
		 *
		 * @param   null  $args
		 *
		 * @return array
		 */
		function get_wish_list_item_users( $args = null ) {
			$args     = wp_parse_args( $args, array(
				'meta_key'   => '_alg_wc_wl_item',
				'product_id' => '',
				'fields'     => 'ID'
			) );
			$user_ids = Alg_WC_Wish_List_Store::get_users_with_item( $args['product_id'] );
			if ( empty( $user_ids ) ) {
				return array();
			}
			$user_query = new WP_User_Query( array(
				'include' => $user_ids,
				'fields'  => $args['fields']
			) );

			return $user_query->get_results();
		}

		/**
		 * get_wish_list_item_users_amount.
		 *
		 * @version 2.0.2
		 * @since   1.9.0
		 *
		 * @param   null  $args
		 *
		 * @return int
		 */
		function get_wish_list_item_users_amount( $args = null ) {
			$args                    = wp_parse_args( $args, array(
				'product_id'              => '',
				'registered_users_method' => $this->get_wish_list_item_users_amount_method_from_registered(), // user_meta || post_meta
				'consider_guest_users'    => $this->wish_list_item_users_amount_consider_guests()
			) );
			$product_id              = $args['product_id'];
			$registered_users_method = $args['registered_users_method'];
			$consider_guests         = $args['consider_guest_users'];
			$registered_amount       = $this->get_wish_list_item_users_amount_from_registered( array(
				'product_id' => $product_id,
				'method'     => $registered_users_method
			) );
			$final_amount            = $registered_amount;
			if ( $consider_guests ) {
				$final_amount += $this->get_wish_list_item_users_amount_from_unregistered( array(
					'product_id' => $product_id,
				) );
			}

			return $final_amount;
		}

		/**
		 * wish_list_item_users_amount_consider_guests.
		 *
		 * @version 2.0.2
		 * @since   2.0.2
		 *
		 * @return bool|null
		 */
		function wish_list_item_users_amount_consider_guests() {
			if ( is_null( $this->wish_list_item_users_amount_consider_guests ) ) {
				$this->wish_list_item_users_amount_consider_guests = 'yes' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_PRODUCTS_UNLOGGED, 'no' );
			}

			return $this->wish_list_item_users_amount_consider_guests;
		}

		/**
		 * get_wish_list_item_users_amount_method_from_registered.
		 *
		 * @version 1.9.7
		 * @since   1.9.0
		 *
		 * @return null
		 */
		function get_wish_list_item_users_amount_method_from_registered() {
			if ( null === $this->wish_list_item_users_amount_method_from_registered ) {
				$this->wish_list_item_users_amount_method_from_registered = get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_PROD_EXPORT_COL_LOGGED_USERS_AMOUNT_METHOD, 'post_meta' );
			}

			return $this->wish_list_item_users_amount_method_from_registered;
		}

		/**
		 * get_added_item_amount_from_unregistered_users.
		 *
		 * @version 1.9.0
		 * @since   1.9.0
		 *
		 * @param   null  $args
		 *
		 * @return int
		 */
		function get_wish_list_item_users_amount_from_unregistered( $args = null ) {
			$args       = wp_parse_args( $args, array(
				'product_id' => '',
			) );
			$product_id = $args['product_id'];

			return (int) get_post_meta( $product_id, '_alg_wc_wl_added_by_unregistered_users_count', true );
		}

		/**
		 * admin_users_pre_user_query.
		 *
		 * @see     https://usersinsights.com/wordpress-user-sql-query/
		 *
		 * @version 3.4.5
		 * @since   1.7.0
		 *
		 * @param $query
		 *
		 * @return mixed
		 */
		function admin_users_pre_user_query( $query ) {
			if (
				! is_admin() ||
				'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_USERS_PAGE, 'no' )
			) {
				return $query;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort param on core admin list table; WP core does not add nonces to column sort links.
			$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
			if ( 'wish_list_total' !== $orderby ) {
				return $query;
			}

			global $wpdb;
			$query->query_fields  .= ', count(um.meta_value) AS wl_total';
			$total_column          = 'wl_total';
			if ( Alg_WC_Wish_List_Store::has_named_lists() ) {
				// The number with the named lists is saved with the customer.
				$query->query_from .= $wpdb->prepare( " LEFT JOIN $wpdb->usermeta wlt ON $wpdb->users.ID = wlt.user_id AND wlt.meta_key = %s", Alg_WC_Wish_List_Store::TOTAL_USER_META );
				$total_column       = 'COALESCE( MAX( wlt.meta_value ) + 0, count(um.meta_value) )';
			}
			$query->query_from    .= " LEFT JOIN $wpdb->usermeta um ON $wpdb->users.ID = um.user_id and um.meta_key = '_alg_wc_wl_item'";
			$query->query_where   .= " GROUP BY $wpdb->users.ID";
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort param on core admin list table; WP core does not add nonces to column sort links.
			$order                = isset( $_GET['order'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['order'] ) ) ) : 'asc';
			$order                = in_array( $order, array( 'asc', 'desc' ), true ) ? $order : 'asc';
			$query->query_orderby = " ORDER BY {$total_column} $order";
		}

		/**
		 * admin_products_posts_clauses.
		 *
		 * @version 1.7.6
		 * @since   1.6.7
		 *
		 * @param $clauses
		 * @param $wp_query
		 *
		 * @return mixed
		 */
		function admin_products_posts_clauses( $clauses, $wp_query ) {
			if (
				! is_admin() ||
				'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_PRODUCTS_PAGE, 'no' ) ||
				! function_exists( 'get_current_screen' ) ||
				empty( $screen = get_current_screen() ) ||
				'edit-product' != $screen->id ||
				'product' != $screen->post_type ||
				! $wp_query->is_main_query() ||
				'product' !== $wp_query->get( 'post_type' )
			) {
				return $clauses;
			}
			global $wpdb;

			// Customers. With named lists the number that is saved with the product is used, as the lists cannot be counted in a query.
			if ( Alg_WC_Wish_List_Store::has_named_lists() ) {
				$clauses['join'] .= " LEFT JOIN $wpdb->postmeta as pmr ON pmr.post_id = $wpdb->posts.ID AND pmr.meta_key = '_alg_wc_wl_added_by_registered_users_count'";
				$new_column      = 'IFNULL(MAX(pmr.meta_value) + 0, 0)';
			} else {
				$clauses['join'] .= " LEFT JOIN $wpdb->usermeta as um ON um.meta_key = '_alg_wc_wl_item' AND um.meta_value = $wpdb->posts.ID";
				$new_column      = 'COUNT(um.meta_value)';
			}

			// Count unlogged users
			if ( 'yes' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_PRODUCTS_UNLOGGED, 'no' ) ) {
				$clauses['join'] .= " LEFT JOIN $wpdb->postmeta as pm ON pm.post_id = $wpdb->posts.ID AND pm.meta_key = '_alg_wc_wl_added_by_unregistered_users_count'";
				$new_column      .= ' + IFNULL(pm.meta_value, 0)';
			}
			$clauses['groupby'] = " $wpdb->posts.ID";
			$clauses['fields']  .= ", {$new_column} AS wl_total";

			if ( 'wish_list_total' == $wp_query->get( 'orderby' ) ) {
				$clauses['orderby'] = "{$new_column} + 0 " . $wp_query->get( 'order' ) . ', ' . $clauses['orderby'];
			}

			return $clauses;
		}

		/**
		 * product_sortable_columns.
		 *
		 * @version 1.6.7
		 * @since   1.6.7
		 *
		 * @param $columns
		 *
		 * @return mixed
		 */
		function admin_products_sortable_columns( $columns ) {
			if ( 'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_PRODUCTS_PAGE, 'no' ) ) {
				return $columns;
			}
			$columns['alg_wish_list'] = 'wish_list_total';

			return $columns;
		}

		/**
		 * product_sortable_columns.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param $columns
		 *
		 * @return mixed
		 */
		function admin_users_sortable_columns( $columns ) {
			if ( 'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_USERS_PAGE, 'no' ) ) {
				return $columns;
			}
			$columns['alg_wish_list'] = 'wish_list_total';

			return $columns;
		}

		/**
		 * enqueue_css_for_users_page_report.
		 *
		 * @version 1.6.7
		 * @since   1.6.7
		 */
		function enqueue_admin_style() {
			if (
				(
					'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_USERS_PAGE, 'no' ) &&
					'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_PRODUCTS_PAGE, 'no' )
				)
				||
				! function_exists( 'get_current_screen' ) ||
				empty( $screen = get_current_screen() ) ||
				( 'users' !== $screen->base && 'edit-product' != $screen->id )
			) {
				return;
			}

			?>
			<style>
				.column-alg_wish_list {
					width: 88px;
					/*vertical-align: middle !important;*/
					/*text-align:center !important;*/
				}
			</style>
			<?php
		}

		/**
		 * setup_users_columns_for_users_page_report.
		 *
		 * @version 3.4.7
		 * @since   1.6.7
		 *
		 * @param $val
		 * @param $column_name
		 * @param $user_id
		 *
		 * @return string
		 */
		function admin_users_columns_setup( $val, $column_name, $user_id ) {
			switch ( $column_name ) {
				case 'alg_wish_list' :
					$items = Alg_WC_Wish_List_Store::get_all_items( $user_id );
					if ( ! empty( $items ) ) {
						$items = array_diff( $items, get_posts( array(
							'post_type'      => array( 'product', 'product_variation' ),
							'post_status'    => 'trash',
							'posts_per_page' => - 1,
							'post__in'       => $items,
							'fields'         => 'ids'
						) ) );
					}

					return ! empty( $items ) ? count( $items ) : '';
				case 'alg_wish_list_clear_wishlist' :
					$request    = 'admin-ajax.php?action=alg_wc_wl_clear_wish_list_admin&user_id=' . $user_id;
					$action_url = admin_url( $request );

					return '<a href="' . esc_url( wp_nonce_url( $action_url, 'clear_wishlist' ) ) . '" class="button">' . esc_html__( 'Clear Wishlist', 'wish-list-for-woocommerce' ) . '</a>';
				default:
			}

			return $val;
		}

		/**
		 * setup_products_columns.
		 *
		 * @version 2.0.7
		 * @since   1.6.8
		 *
		 * @param $val
		 * @param $column_name
		 *
		 * @return string
		 */
		function admin_products_columns_setup( $val, $product_id ) {
			switch ( $val ) {
				case 'alg_wish_list' :
					global $post;
					$prod = $post;
					if ( ! empty( $prod->wl_total ) ) {
						echo esc_html( $prod->wl_total );
						//echo do_shortcode( '[alg_wc_wl_icon link="false" counter="true" amount="' . $prod->wl_total . '"]' );
					} else {
						return '';
					}
				default:
			}

			return $val;
		}

		/**
		 * add_users_columns_for_users_page_report.
		 *
		 * @see     https://stackoverflow.com/a/3354804/1193038
		 *
		 * @version 1.6.7
		 * @since   1.6.7
		 *
		 * @param $columns
		 *
		 * @return mixed
		 */
		function admin_users_columns_add( $columns ) {

			if ( 'yes' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_USERS_PAGE, 'no' ) ) {
				$columns = array_slice( $columns, 0, count( $columns ) - 1, true ) +
						   array( "alg_wish_list" => __( 'Wish List', 'wish-list-for-woocommerce' ) ) +
						   array_slice( $columns, count( $columns ) - 1, count( $columns ) - 1, true );
			}

			if ( 'yes' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_USERS_PAGE_CLEAR_WISHLIST, 'no' ) ) {
				$columns = array_slice( $columns, 0, count( $columns ) - 1, true ) +
						   array( "alg_wish_list_clear_wishlist" => __( 'Clear Wish List', 'wish-list-for-woocommerce' ) ) +
						   array_slice( $columns, count( $columns ) - 1, count( $columns ) - 1, true );
			}

			return $columns;
		}

		/**
		 * add_products_columns.
		 *
		 * @version 1.6.8
		 * @since   1.6.8
		 *
		 * @param $columns
		 *
		 * @return array
		 */
		function admin_products_columns_add( $columns ) {
			if ( 'no' === get_option( Alg_WC_Wish_List_Settings_Admin::OPTION_REPORT_WISHLIST_COL_PRODUCTS_PAGE, 'no' ) ) {
				return $columns;
			}
			$columns = array_slice( $columns, 0, count( $columns ) - 1, true ) +
					   array( "alg_wish_list" => __( 'Wish List', 'wish-list-for-woocommerce' ) ) +
					   array_slice( $columns, count( $columns ) - 1, count( $columns ) - 1, true );

			return $columns;
		}
	}
}