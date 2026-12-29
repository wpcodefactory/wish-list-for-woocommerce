<?php
/**
 * Wishlist for WooCommerce - Sharing
 *
 * @version 3.5.1
 * @since   1.3.1
 * @author  WPFactory.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Sharing' ) ) {

	class Alg_WC_Wish_List_Sharing {

		/**
		 * Changes share params based on admin settings
		 *
		 * @version 1.5.7
		 * @since   1.3.1
		 *
		 * @param $path
		 *
		 * @param $params
		 * @param $final_file
		 *
		 * @return mixed
		 */
		public static function handle_share_params( $params, $final_file, $path ) {
			// Encrypted share link, the same one as for the other buttons.
			$url = Alg_WC_Wish_List::get_url();

			$params['share_txt']                        = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_SHARE ) );
			$params['email']['message']                 = sprintf( sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_EMAIL_TEXTAREA ) ), $url );
			$params['email']['share_email_friends_txt'] = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_SHARE_FRIENDS, __( 'Friend(s)', 'wish-list-for-woocommerce' ) ) );
			$params['email']['share_email_admin_txt']   = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_SHARE_ADMIN, __( 'Admin', 'wish-list-for-woocommerce' ) ) );

			$params['twitter']['url'] = add_query_arg( array(
				'url'  => urlencode( $url ),
				'text' => get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_TWITTER_SHARE, __( 'Check my Wish List', 'wish-list-for-woocommerce' ) ),
			), 'https://twitter.com/intent/tweet' );

			return $params;
		}
	}
}