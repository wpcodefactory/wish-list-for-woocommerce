<?php
/**
 * Wishlist for WooCommerce - Note Field.
 *
 * @version 3.5.1
 * @since   1.7.4
 * @author  WPFactory.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Note_Field' ) ) {

	class Alg_WC_Wish_List_Note_Field {

		/**
		 * init.
		 *
		 * @version 3.4.7
		 * @since   1.7.4
		 *
		 * @return void
		 */
		function init() {
			add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'override_wishlist_params' ), 11, 3 );
			add_action( 'wp_ajax_' . 'alg_wc_wl_save_note', array( $this, 'save_note_ajax' ) );
			add_action( 'wp_ajax_nopriv_' . 'alg_wc_wl_save_note', array( $this, 'save_note_ajax' ) );
			add_action( 'wp_footer', array( $this, 'save_note_js' ), 99 );
		}

		/**
		 * save_note_js.
		 *
		 * @version 1.7.4
		 * @since   1.7.4
		 *
		 * @return void
		 */
		function save_note_js() {
			global $post;
			if (
				'no' === get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD, 'no' ) ||
				! (
					is_singular() &&
					is_a( $post, 'WP_Post' ) &&
					has_shortcode( $post->post_content, Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST )
				) &&
				! is_account_page()
			) {
				return;
			}
			?>
			<script>
				document.addEventListener( 'DOMContentLoaded', function () {
					document.body.addEventListener( "focusout", function ( event ) {
						if (
							!event.target.classList.contains( "alg-wc-wl-item-note" ) ||
							!event.target.closest( '.alg-wc-wl-view-table' )
						) {
							return;
						}
						let note = event.target.value;
						let prodId = event.target.getAttribute( 'data-item_id' );
						let tabId = event.target.getAttribute( 'data-wtab_id' );
						if ( prodId ) {
							window.alg_wc_wl_save_field( {
								action: 'alg_wc_wl_save_note',
								note: note,
								security: '<?php echo esc_js( wp_create_nonce( 'alg-wc-wl-security-save-note' ) ); ?>',
								prod_id: prodId,
								wltab_id: tabId
							}, 'note' );
						}
					} );
				} )
			</script>
			<?php
		}

		/**
		 * get_field_label.
		 *
		 * @version 1.7.4
		 * @since   1.7.4
		 *
		 * @return false|mixed|null
		 */
		function get_field_label() {
			$label = get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD_LABEL, __( 'Note', 'wish-list-for-woocommerce' ) );

			return $label;
		}

		/**
		 * get_field_output.
		 *
		 * @version 3.5.1
		 * @since   1.7.4
		 *
		 * @param $product
		 * @param $params
		 *
		 * @return array|string|string[]
		 */
		function get_field_output( $product, $params = null ) {
			$view       = Alg_WC_Wish_List_Query_Vars::get_view();
			$tab_id     = $view['tab_id'];
			$item_id    = $product->get_id();
			$metas      = $view['is_private'] ? array() : Alg_WC_Wish_List_Store::get_metas( $view['owner'], $view['index'] );
			$item_value = isset( $metas[ $item_id ]['note'] ) ? (string) $metas[ $item_id ]['note'] : '';

			$replace_arr = array(
				'{class}'     => 'alg-wc-wl-item-note',
				'{name}'      => 'alg_wc_wl_item_note',
				'{id}'        => esc_attr( 'alg_wc_wl_item_note_' . $item_id ),
				'{label}'     => esc_attr( $this->get_field_label() ),
				'{value}'     => 'textarea' === get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD_TYPE, 'text' ) ? esc_textarea( $item_value ) : esc_attr( $item_value ),
				'{item_id}'   => esc_attr( $item_id ),
				'{wtab_id}'   => esc_attr( $tab_id ),
				'{maxlength}' => esc_attr( get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD_MAX_LENGTH, 20 ) ),
			);
			$field_type  = get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD_TYPE, 'text' );
			if ( 'text' == $field_type ) {
				$field_str_dynamic = '<input class="{class}" maxlength="{maxlength}" name="{name}" id="{id}" aria-label="{label}" type="text" value="{value}" data-item_id="{item_id}" data-wtab_id="{wtab_id}"/>';
			} elseif ( 'textarea' == $field_type ) {
				$field_str_dynamic = '<textarea class="{class}" maxlength="{maxlength}" name="{name}" id="{id}" aria-label="{label}" data-item_id="{item_id}" data-wtab_id="{wtab_id}">{value}</textarea>';
			}

			// Wishlist note content for email.
			$is_email = isset( $params['is_email'] ) ? $params['is_email'] : false;
			if ( $is_email && $params['note_email'] == 'yes' ) {
				$field_str_dynamic      = '<p>{value}</p>';
				$replace_arr['{value}'] = esc_html( $item_value );
			}
			$field = strtr( $field_str_dynamic, $replace_arr );

			return $field;
		}

		/**
		 * save_note_ajax.
		 *
		 * @version 2.1.4
		 * @since   1.7.4
		 *
		 * @return void
		 */
		function save_note_ajax() {
			if ( 'no' === get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD, 'no' ) ) {
				return;
			}

			// Ajax
			check_ajax_referer( 'alg-wc-wl-security-save-note', 'security' );

			// Field Type
			$field_type = get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD_TYPE, 'text' );

			// Field length
			$max_length = get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD_MAX_LENGTH, 20 );

			// Sanitize
			$sanitize_function = 'sanitize_text_field';
			if ( 'textarea' == $field_type ) {
				$sanitize_function = 'sanitize_textarea_field';
			}

			if ( ! Alg_WC_Wish_List_Store::current_visitor_can_edit() ) {
				die();
			}

			// Conditions
			if (
				! isset( $_POST['note'] ) ||
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $sanitize_function is a variable holding 'sanitize_text_field' or 'sanitize_textarea_field', the static analyzer can't trace dynamic function calls.
				$this->get_length( $note = $sanitize_function( wp_unslash( $_POST['note'] ) ) ) > $max_length ||
				! isset( $_POST['prod_id'] ) ||
				empty( $prod_id = intval( wp_unslash( $_POST['prod_id'] ) ) )
			) {
				die();
			}
			if ( is_user_logged_in() ) {
				Alg_WC_Wish_List_Item::update_wish_list_item_metas( $prod_id, 'note', $note, get_current_user_id() );
			} else {
				Alg_WC_Wish_List_Item::update_wish_list_item_metas( $prod_id, 'note', $note, null, true );
			}
		}

		/**
		 * Counts characters the way the browser does, so that accents and other alphabets get the full length.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $text
		 *
		 * @return int
		 */
		function get_length( $text ) {
			$text = str_replace( "\r\n", "\n", $text );

			return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
		}

		/**
		 * override_wishlist_params.
		 *
		 * @version 1.7.4
		 * @since   1.7.4
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @throws Exception
		 * @return mixed
		 */
		public function override_wishlist_params( $params, $final_file, $path ) {
			if ( 'no' === get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD, 'no' ) ) {
				return $params;
			}
			switch ( $path ) {
				case 'wish-list.php':
					$params = $this->add_note_input( $params, $final_file, $path );
					break;
			}

			return $params;
		}

		/**
		 * add_note_input.
		 *
		 * @version 3.4.7
		 * @since   1.7.4
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @throws Exception
		 * @return mixed
		 */
		public function add_note_input( $params, $final_file, $path ) {
			if ( 'no' === get_option( Alg_WC_Wish_List_Settings_List::OPTION_NOTE_FIELD, 'no' ) ) {
				return $params;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query var used to identify a shared wishlist view, no data mutation.
			$user_id_from_query_string = isset( $_REQUEST[ Alg_WC_Wish_List_Query_Vars::USER ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ Alg_WC_Wish_List_Query_Vars::USER ] ) ) : '';
			$shared_user               = Alg_WC_Wish_List_Query_Vars::parse_shared_user_id( $user_id_from_query_string );
			$queried_user_id           = $shared_user['user_id'] ? $shared_user['user_id'] : $shared_user['guest_id'];

			// Doesn't show if queried user id is the user itself
			if ( $queried_user_id && Alg_WC_Wish_List_Unlogged_User::get_unlogged_user_id() != $queried_user_id ) {
				return $params;
			}

			$params['note'] = true;

			return $params;
		}
	}
}