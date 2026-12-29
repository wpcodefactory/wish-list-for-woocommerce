<?php
/**
 * Wishlist for WooCommerce - Manage lists.
 *
 * Customers can rename a list, make it private and move products between lists. Each tool has its own option.
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Manage_Lists' ) ) {

	class Alg_WC_Wish_List_Manage_Lists {

		const OPTION_RENAME  = 'alg_wc_wl_list_rename';
		const OPTION_PRIVACY = 'alg_wc_wl_list_privacy';
		const OPTION_MOVE    = 'alg_wc_wl_list_move';

		/**
		 * init.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function init() {
			if ( ! Alg_WC_Wish_List_Store::has_named_lists() ) {
				return;
			}
			foreach ( array( 'rename_list', 'set_list_privacy', 'move_item' ) as $action ) {
				add_action( "wp_ajax_alg_wc_wl_{$action}", array( $this, $action ) );
				add_action( "wp_ajax_nopriv_alg_wc_wl_{$action}", array( $this, $action ) );
			}
			add_action( 'alg_wc_wl_before_delete_wishlist', array( $this, 'render_tools' ), 5, 6 );
			add_action( 'alg_wc_wl_table_head', array( $this, 'render_move_head' ), 40, 2 );
			add_action( 'alg_wc_wl_table_body', array( $this, 'render_move_cell' ), 40, 4 );
		}

		/**
		 * is_enabled.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $option
		 *
		 * @return bool
		 */
		public static function is_enabled( $option ) {
			return Alg_WC_Wish_List_Store::has_named_lists() && 'yes' === get_option( $option, 'no' );
		}

		/**
		 * Checks a request and returns the owner of the lists.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $option
		 *
		 * @return int|string
		 */
		protected function start_request( $option ) {
			check_ajax_referer( 'alg_wc_wl', 'security' );
			Alg_WC_Wish_List_Ajax::stop_if_not_allowed();
			$owner = Alg_WC_Wish_List_Store::current_owner();
			if ( ! self::is_enabled( $option ) || empty( $owner ) ) {
				Alg_WC_Wish_List_Ajax::stop_on_error( $this->get_no_list_error() );
			}

			return $owner;
		}

		/**
		 * get_no_list_error.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return WP_Error
		 */
		protected function get_no_list_error() {
			return new WP_Error( 'no_list', __( 'This list does not exist anymore.', 'wish-list-for-woocommerce' ) );
		}

		/**
		 * Returns the index of a list from a tab ID in the request.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $key
		 *
		 * @return int|null
		 */
		protected function get_posted_index( $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in start_request().
			return Alg_WC_Wish_List_Store::tab_to_index( isset( $_POST[ $key ] ) ? absint( wp_unslash( $_POST[ $key ] ) ) : 0 );
		}

		/**
		 * rename_list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function rename_list() {
			$owner = $this->start_request( self::OPTION_RENAME );
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- cleaned in Alg_WC_Wish_List_Store::clean_name(), nonce checked in start_request().
			$name  = isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '';
			Alg_WC_Wish_List_Ajax::stop_on_error( Alg_WC_Wish_List_Store::rename_list( $owner, $this->get_posted_index( 'tab_id' ), $name ) );
			wp_send_json_success( array( 'ok' => true ) );
		}

		/**
		 * set_list_privacy.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function set_list_privacy() {
			$owner = $this->start_request( self::OPTION_PRIVACY );
			$index = $this->get_posted_index( 'tab_id' );
			if ( ! Alg_WC_Wish_List_Store::list_exists( $owner, $index ) ) {
				Alg_WC_Wish_List_Ajax::stop_on_error( $this->get_no_list_error() );
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in start_request().
			$private = ! empty( $_POST['private'] );
			Alg_WC_Wish_List_Store::update_list_settings( $owner, $index, array( 'private' => $private ? 1 : null ) );
			wp_send_json_success( array( 'ok' => true, 'private' => $private ) );
		}

		/**
		 * move_item.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function move_item() {
			$owner   = $this->start_request( self::OPTION_MOVE );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in start_request().
			$item_id = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
			$to      = $this->get_posted_index( 'to' );
			Alg_WC_Wish_List_Ajax::stop_on_error( Alg_WC_Wish_List_Store::move_item( $owner, $item_id, $this->get_posted_index( 'from' ), $to ) );
			$product = wc_get_product( $item_id );
			wp_send_json_success( array(
				'ok'      => true,
				'action'  => 'moved',
				'icon'    => 'fas fa-heart',
				'message' => sprintf(
					/* translators: %1$s: product name, %2$s: name of the list */
					esc_html__( '%1$s was moved to %2$s.', 'wish-list-for-woocommerce' ),
					'<b>' . esc_html( $product ? $product->get_name() : __( 'The product', 'wish-list-for-woocommerce' ) ) . '</b>',
					'<b>' . esc_html( Alg_WC_Wish_List_Store::get_name( $owner, $to ) ) . '</b>'
				),
			) );
		}

		/**
		 * Shows the tools above the list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function render_tools( $user_id, $tab_id, $title, $page, $is_email, $shared_code ) {
			$tab_id      = absint( $tab_id );
			$index       = Alg_WC_Wish_List_Store::tab_to_index( $tab_id );
			$owner       = Alg_WC_Wish_List_Store::current_owner();
			$can_rename  = null !== $index && self::is_enabled( self::OPTION_RENAME );
			$can_privacy = self::is_enabled( self::OPTION_PRIVACY );
			if ( $is_email || $shared_code || empty( $owner ) || ( ! $can_rename && ! $can_privacy ) || ! Alg_WC_Wish_List_Store::list_exists( $owner, $index ) ) {
				return;
			}
			$is_private = Alg_WC_Wish_List_Store::is_private( $owner, $index );
			?>
			<div class="alg-wc-wl-list-tools">
				<?php if ( $can_privacy ) : ?>
					<span class="alg-wc-wl-list-status">
						<?php $is_private ? esc_html_e( 'Private: only you can see this list.', 'wish-list-for-woocommerce' ) : esc_html_e( 'Public: people with the link can see this list.', 'wish-list-for-woocommerce' ); ?>
					</span>
					<button type="button" class="button alg-wc-wl-privacy" data-tab_id="<?php echo esc_attr( $tab_id ); ?>" aria-pressed="<?php echo $is_private ? 'true' : 'false'; ?>">
						<?php $is_private ? esc_html_e( 'Make public', 'wish-list-for-woocommerce' ) : esc_html_e( 'Make private', 'wish-list-for-woocommerce' ); ?>
					</button>
				<?php endif; ?>
				<?php if ( $can_rename ) : ?>
					<button type="button" class="button alg-wc-wl-rename-open" aria-expanded="false"><?php esc_html_e( 'Rename', 'wish-list-for-woocommerce' ); ?></button>
					<form class="alg-wc-wl-rename-form" data-tab_id="<?php echo esc_attr( $tab_id ); ?>" hidden>
						<input type="text" maxlength="100" required value="<?php echo esc_attr( Alg_WC_Wish_List_Store::get_name( $owner, $index ) ); ?>" aria-label="<?php esc_attr_e( 'Name of the list', 'wish-list-for-woocommerce' ); ?>">
						<button type="submit" class="button"><?php esc_html_e( 'Save', 'wish-list-for-woocommerce' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Returns the lists a product can be moved to, by tab ID.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   bool  $is_email
		 *
		 * @return array
		 */
		protected function get_targets( $is_email ) {
			if ( $is_email || ! self::is_enabled( self::OPTION_MOVE ) || Alg_WC_Wish_List_Query_Vars::is_shared_view() ) {
				return array();
			}
			$view    = Alg_WC_Wish_List_Query_Vars::get_view();
			$targets = array( 0 => Alg_WC_Wish_List_Store::get_default_name() );
			foreach ( Alg_WC_Wish_List_Store::get_names( $view['owner'] ) as $index => $name ) {
				$targets[ $index + 1 ] = $name;
			}
			unset( $targets[ $view['tab_id'] ] );

			return $targets;
		}

		/**
		 * render_move_head.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function render_move_head( $params, $is_email ) {
			if ( ! empty( $this->get_targets( $is_email ) ) ) {
				echo '<th class="product-move">' . esc_html__( 'Move', 'wish-list-for-woocommerce' ) . '</th>';
			}
		}

		/**
		 * render_move_cell.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function render_move_cell( $params, $product, $products_attributes, $is_email ) {
			$targets = $this->get_targets( $is_email );
			if ( empty( $targets ) ) {
				return;
			}
			$view = Alg_WC_Wish_List_Query_Vars::get_view();
			?>
			<td data-title="<?php esc_attr_e( 'Move', 'wish-list-for-woocommerce' ); ?>" class="product-move">
				<select class="alg-wc-wl-move-select" data-item_id="<?php echo esc_attr( get_the_ID() ); ?>" data-tab_id="<?php echo esc_attr( $view['tab_id'] ); ?>" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Move %s to another list', 'wish-list-for-woocommerce' ), $product->get_name() ) ); ?>">
					<option value=""><?php esc_html_e( 'Move to...', 'wish-list-for-woocommerce' ); ?></option>
					<?php foreach ( $targets as $tab_id => $name ) : ?>
						<option value="<?php echo esc_attr( $tab_id ); ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<?php
		}

	}

}
