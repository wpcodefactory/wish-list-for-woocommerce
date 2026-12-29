<?php
/**
 * Wishlist for WooCommerce - Unsubscribe.
 *
 * Signed links that stop one type of email, without an account or a password.
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Unsubscribe' ) ) {

	class Alg_WC_Wish_List_Unsubscribe {

		/**
		 * Query variable with the signed code.
		 *
		 * @since 4.0.0
		 */
		const ARG = 'alg_wc_wl_unsubscribe';

		/**
		 * init.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function init() {
			add_action( 'template_redirect', array( __CLASS__, 'handle' ), 0 );
		}

		/**
		 * Returns the link that stops a type of email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string      $type  Letters and underscores.
		 * @param   string|int  $id    Who gets the emails. The type decides what it means.
		 *
		 * @return string
		 */
		public static function get_url( $type, $id ) {
			return add_query_arg( self::ARG, Alg_WC_Wish_List_Query_Vars::crypt_user( 'u|' . $type . '|' . $id ), home_url( '/' ) );
		}

		/**
		 * Returns the headers that let mail apps show their own unsubscribe button.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $url
		 *
		 * @return string
		 */
		public static function get_headers( $url ) {
			return 'List-Unsubscribe: <' . $url . ">\r\nList-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n";
		}

		/**
		 * Returns the line for the end of an email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $url
		 *
		 * @return string
		 */
		public static function get_email_line( $url ) {
			return '<p style="font-size:12px;"><a href="' . esc_url( $url ) . '">' . esc_html__( 'Stop these emails', 'wish-list-for-woocommerce' ) . '</a></p>';
		}

		/**
		 * Reads a signed code.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $code
		 *
		 * @return array|false Type and ID.
		 */
		public static function parse( $code ) {
			// Only signed codes are accepted here.
			if ( 0 !== strpos( $code, 'wl3.' ) ) {
				return false;
			}
			$parts = explode( '|', (string) Alg_WC_Wish_List_Query_Vars::crypt_user( $code, 'd' ), 3 );
			if ( 3 !== count( $parts ) || 'u' !== $parts[0] || '' === $parts[2] || 1 !== preg_match( '/^[a-z_]+$/', $parts[1] ) ) {
				return false;
			}

			return array( $parts[1], $parts[2] );
		}

		/**
		 * Shows a page with one button. Mail scanners open links, so opening the link alone changes nothing.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public static function handle() {
			// phpcs:disable WordPress.Security.NonceVerification -- the code in the link is signed, and customers open it without a session.
			if ( empty( $_GET[ self::ARG ] ) || ! is_string( $_GET[ self::ARG ] ) ) {
				return;
			}
			$parsed  = self::parse( sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) );
			$is_post = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
			// phpcs:enable WordPress.Security.NonceVerification
			nocache_headers();
			$title = __( 'Email settings', 'wish-list-for-woocommerce' );
			$back  = '<p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Back to the shop', 'wish-list-for-woocommerce' ) . '</a></p>';
			if ( false === $parsed || ! has_action( 'alg_wc_wl_unsubscribe_' . $parsed[0] ) ) {
				wp_die( '<p>' . esc_html__( 'This link is not valid. Please use the link from your last email.', 'wish-list-for-woocommerce' ) . '</p>' . $back, esc_html( $title ), array( 'response' => 404 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
			if ( $is_post ) {
				do_action( 'alg_wc_wl_unsubscribe_' . $parsed[0], $parsed[1] );
				wp_die( '<p>' . esc_html__( 'Done. You will not get these emails anymore.', 'wish-list-for-woocommerce' ) . '</p>' . $back, esc_html( $title ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
			wp_die(
				'<p>' . esc_html__( 'Do you want to stop these emails about your wishlist?', 'wish-list-for-woocommerce' ) . '</p>' .
				'<form method="post"><button type="submit" class="button">' . esc_html__( 'Stop these emails', 'wish-list-for-woocommerce' ) . '</button></form>' . $back, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				esc_html( $title ),
				array( 'response' => 200 )
			);
		}

	}

}
