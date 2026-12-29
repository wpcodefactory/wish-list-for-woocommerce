<?php
/**
 * Wishlist for WooCommerce - Variable Products.
 *
 * @version 3.5.1
 * @since   2.0.3
 * @author  WPFactory.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Variable_Products' ) ) {

	class Alg_WC_Wish_List_Variable_Products {
		/**
		 * init.
		 *
		 * @version 2.0.6
		 * @since   2.0.3
		 */
		function init() {
			add_action( 'wp_footer', array( $this, 'sync_variation_with_toggle_btn' ), PHP_INT_MAX );
			add_action( 'wp_footer', array( $this, 'add_variation_value_on_toggle_item' ), PHP_INT_MAX );
			add_action( 'alg_wc_wl_toggle_wish_list_item', array( $this, 'save_product_attributes' ) );
			add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'add_products_attributes_on_wish_list_template' ), 10, 3 );
		}

		/**
		 * Adds products attributes on wish list template
		 *
		 * @version 3.4.7
		 * @since   2.0.6
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @throws Exception
		 * @return mixed
		 */
		public function add_products_attributes_on_wish_list_template( $params, $final_file, $path ) {
			if (
				'yes' === get_option( Alg_WC_Wish_List_Settings_List::OPTION_SAVE_ATTRIBUTES, 'yes' ) &&
				'wish-list.php' === $path
			) {
				$view  = Alg_WC_Wish_List_Query_Vars::get_view();
				$metas = $view['is_private'] ? array() : Alg_WC_Wish_List_Store::get_metas( $view['owner'], $view['index'] );
				$params['product_attributes'] = $metas;
			}

			return $params;
		}

		/**
		 * save_product_attributes.
		 *
		 * @version 3.4.5
		 * @since   2.0.6
		 *
		 * @param $ajax_response
		 *
		 * @throws Exception
		 */
		public function save_product_attributes( $ajax_response ) {
			$posted_nonce = isset( $_POST['security'] ) ? sanitize_text_field( wp_unslash( $_POST['security'] ) ) : '';
			if ( empty( $posted_nonce ) || ! wp_verify_nonce( $posted_nonce, 'alg_wc_wl' ) ) {
				return;
			}

			if (
				'yes' === get_option( 'alg_wc_wl_allow_variations', 'yes' ) &&
				isset( $_POST['alg_wc_wl_item_id'] ) &&
				! empty( $item_id = filter_var( wp_unslash( $_POST['alg_wc_wl_item_id'] ), FILTER_VALIDATE_INT ) ) &&
				isset( $_POST['variation_id'] ) &&
				! empty( $variation_id = filter_var( wp_unslash( $_POST['variation_id'] ), FILTER_VALIDATE_INT ) ) &&
				isset( $_POST['attributes'], $ajax_response['action'] ) &&
				'added' === $ajax_response['action'] &&
				! empty( $attributes = map_deep( (array) wp_unslash( $_POST['attributes'] ), 'sanitize_text_field' ) )
			) {
				$unlogged_user_id          = Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id();
				$user_id                   = ! is_user_logged_in() ? $unlogged_user_id : wp_get_current_user()->ID;
				$use_id_from_unlogged_user = ! is_user_logged_in() ? true : false;
				Alg_WC_Wish_List_Item::update_wish_list_item_metas( $item_id, 'attributes', $attributes, $user_id, $use_id_from_unlogged_user );
				Alg_WC_Wish_List_Item::update_wish_list_item_metas( $item_id, 'is_variation', true, $user_id, $use_id_from_unlogged_user );
			}
		}

		/**
		 * add_variation_value_on_toggle_item.
		 *
		 * @version 3.2.2
		 * @since   2.0.6
		 */
		function add_variation_value_on_toggle_item() {
			?>
			<script>
				jQuery( 'body' ).on( 'alg_wc_wish_list_init', function ( event ) {
					var $ = jQuery;
					let alg_wc_wl_orig_wishlist_item_data = alg_wc_wl_get_toggle_wishlist_item_data;
					let attributes = {};
					let variationId = 0;
					alg_wc_wl_get_toggle_wishlist_item_data = function ( clicked_btn ) {
						let data = alg_wc_wl_orig_wishlist_item_data( clicked_btn );
						if ( !jQuery.isEmptyObject( attributes ) ) {
							data[ 'attributes' ] = attributes;
							data.variation_id = variationId;
						}
						return data;
					}
					$( document ).on( 'found_variation', 'form.cart', function ( event, variation ) {
						variationId = variation.variation_id;
						for ( let attr_id in variation.attributes ) {
							let variationInput = jQuery( '.variations *[name=' + attr_id + ']' );
							let variationInputText = variationInput.find( ":selected" ).val();
							attributes[ attr_id ] = variationInputText;
						}
					} );
					$( document ).on( 'update_variation_values', 'form.cart', function ( event, variation ) {
						variationId = 0;
						attributes = {};
					} );
				} )
			</script>
			<?php
		}

		/**
		 * sync_variation_with_toggle_btn.
		 *
		 * @version 2.0.3
		 * @since   2.0.3
		 *
		 * @throws Exception
		 */
		function sync_variation_with_toggle_btn() {
			global $product;
			if (
				is_product() &&
				'yes' === get_option( 'alg_wc_wl_allow_variations', 'yes' ) &&
				is_a( $product, 'WC_Product_Variable' )
			) {
				$wishlisted_items = Alg_WC_Wish_List_Store::get_all_items( Alg_WC_Wish_List_Store::current_owner() );
				$php_to_js        = array(
					'variable_product_id' => $product->get_id(),
					'wishlist'            => is_array( $wishlisted_items ) ? array_map( 'intval', array_values( $wishlisted_items ) ) : array(),
				);
				?>
				<script>
					jQuery( document ).ready( function ( $ ) {
						let data = <?php echo wp_json_encode( $php_to_js );?>;
						let btnsWithSameItemID = jQuery( alg_wc_wl_toggle_btn.btn_class + '[data-item_id="' + data.variable_product_id + '"]' );
						btnsWithSameItemID.addClass( 'alg-wc-wl-variable-product' );

						function sync_toggle_btn( itemId ) {
							if ( $( '.alg-wc-wl-variable-product' ).attr( 'data-item_id' ) != itemId ) {
								itemId = parseFloat( itemId );
								$( '.alg-wc-wl-variable-product' ).attr( 'data-item_id', itemId );
								$( '.alg-wc-wl-variable-product' ).removeClass( 'remove add' );
								let btnClass = data.wishlist.includes( itemId ) ? 'remove' : 'add';
								$( '.alg-wc-wl-variable-product' ).addClass( btnClass );
								$( '.alg-wc-wl-variable-product[aria-pressed]' ).attr( 'aria-pressed', 'remove' === btnClass ? 'true' : 'false' );
							}
						}

						$( ".single_variation_wrap" ).on( "change", function ( event ) {
							let variationId = jQuery( '.variation_id' ).val() == '' ? data.variable_product_id : jQuery( '.variation_id' ).val();
							sync_toggle_btn( variationId );
						} );
						$( ".single_variation_wrap" ).on( "show_variation", function ( event, variation ) {
							sync_toggle_btn( variation.variation_id );
						} );
						function set_in_wishlist( itemId, inWishlist ) {
							data.wishlist = data.wishlist.filter( function ( id ) {
								return id !== itemId;
							} );
							if ( inWishlist ) {
								data.wishlist.push( itemId );
							}
						}

						$( "body" ).on( 'alg_wc_wl_toggle_wl_item', function ( e ) {
							if ( e.response.success ) {
								set_in_wishlist( parseInt( e.item_id ), 'added' === e.response.data.action );
							}
						} );
						$( "body" ).on( 'alg_wc_wl_lists_saved', function ( e ) {
							set_in_wishlist( parseInt( e.item_id ), e.in_a_list );
						} );
					} )
				</script>
				<?php
			}
		}
	}
}