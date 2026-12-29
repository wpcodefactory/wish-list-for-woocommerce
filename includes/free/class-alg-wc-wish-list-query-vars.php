<?php
/**
 * Wishlist for WooCommerce - Query vars
 *
 * @version 3.4.7
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Query_Vars' ) ) {

	class Alg_WC_Wish_List_Query_Vars {

		/**
		 * Query var for passing wishlist user id
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		const USER = 'alg_wc_wl_user';

		/**
		 * Query var for wishlist tab and current page id
		 *
		 * @version 3.1.6
		 * @since   3.1.6
		 */
		const USER_TAB = 'alg_wc_wl_user_tab';

		const CURRENT_PAGE_ID = 'alg_wc_wl_current_page_id';

		/**
		 * Query var informing 1 or 0 if the user is registered or not
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		const USER_UNLOGGED = 'alg_wc_wl_uunlogged';

		const SEND_BY_EMAIL = 'alg_wc_wl_send_by_email';

		/*
		* Encrypts and decrypts
		* @version 3.4.7
		* @since   1.0.0
		* @author Nazmul Ahsan <n.mukto@gmail.com>
		* @link http://nazmulahsan.me/simple-two-way-function-encrypt-decrypt-string/
		*
		* @param string $string string to be encrypted/decrypted
		* @param string $action what to do with this? e for encrypt, d for decrypt
		*/
		public static function crypt_user( $string, $action = 'e' ) {
			$secret_key = defined( 'AUTH_SALT' ) && AUTH_SALT ? AUTH_SALT : ' ';
			$secret_iv  = defined( 'SECURE_AUTH_SALT' ) && SECURE_AUTH_SALT ? SECURE_AUTH_SALT : ' ';

			$output         = false;
			$encrypt_method = 'AES-256-CBC';
			$key            = hash( 'sha256', $secret_key );
			$iv             = substr( hash( 'sha256', $secret_iv ), 0, 16 );

			if ( 'e' === $action ) {
				// A random IV is prepended to the ciphertext so the same input never produces the same token.
				// The token is base64url-encoded (no +, / or padding) so it survives URL query strings intact.
				$random_iv  = openssl_random_pseudo_bytes( openssl_cipher_iv_length( $encrypt_method ) );
				$ciphertext = openssl_encrypt( (string) $string, $encrypt_method, $key, OPENSSL_RAW_DATA, $random_iv );
				// The signature stops a changed code from opening the list of somebody else.
				$signature = substr( hash_hmac( 'sha256', $random_iv . $ciphertext, $key, true ), 0, 16 );
				$output    = 'wl3.' . rtrim( strtr( base64_encode( $random_iv . $ciphertext . $signature ), '+/', '-_' ), '=' );
			} elseif ( 'd' === $action ) {
				$string = (string) $string;
				if ( 0 === strpos( $string, 'wl2.' ) || 0 === strpos( $string, 'wl3.' ) ) {
					$encoded = strtr( substr( $string, 4 ), '-_', '+/' );
					$padding = strlen( $encoded ) % 4;
					if ( 0 !== $padding ) {
						$encoded .= str_repeat( '=', 4 - $padding );
					}
					$data = base64_decode( $encoded, true );
					if ( false !== $data && 0 === strpos( $string, 'wl3.' ) ) {
						$signature = substr( $data, - 16 );
						$data      = substr( $data, 0, - 16 );
						if ( ! hash_equals( substr( hash_hmac( 'sha256', $data, $key, true ), 0, 16 ), $signature ) ) {
							$data = false;
						}
					}
					if ( false !== $data && strlen( $data ) > openssl_cipher_iv_length( $encrypt_method ) ) {
						$random_iv  = substr( $data, 0, openssl_cipher_iv_length( $encrypt_method ) );
						$ciphertext = substr( $data, openssl_cipher_iv_length( $encrypt_method ) );
						$output     = openssl_decrypt( $ciphertext, $encrypt_method, $key, OPENSSL_RAW_DATA, $random_iv );
					}
				} else {
					// Legacy static-IV format so share links created before 3.4.7 keep working.
					$output = openssl_decrypt( base64_decode( $string ), $encrypt_method, $key, 0, $iv );
				}
			}

			return $output;
		}

		/**
		 * parse_shared_user_id.
		 *
		 * Resolves a shared wishlist identifier from a raw query-string value.
		 *
		 * A raw value is only trusted when it decrypts to a numeric user ID
		 * (registered-user share token) or matches the guest wishlist ID format
		 * (plain hex string from an unlogged share link). Anything else is rejected,
		 * so raw input can never be resolved as a registered user.
		 *
		 * @version 3.4.7
		 * @since   3.4.7
		 *
		 * @param string $user_id_from_query_string Raw value from the request.
		 *
		 * @return array {
		 *     @type string $user_id  Decrypted numeric user ID ('' when the value is not a registered-user share token).
		 *     @type string $guest_id Validated guest wishlist ID ('' when the value is not a guest share ID).
		 * }
		 */
		public static function parse_shared_user_id( $user_id_from_query_string ) {
			$user_id_from_query_string = sanitize_text_field( $user_id_from_query_string );
			$user_id                   = ! empty( $user_id_from_query_string ) ? self::crypt_user( $user_id_from_query_string, 'd' ) : null;
			$guest_id                  = '';
			if ( is_string( $user_id ) && 1 === preg_match( '/^g([a-z0-9_]{10,64})$/i', $user_id, $matches ) ) {
				$guest_id = $matches[1];
			}
			$user_id = ! empty( $user_id ) && ctype_digit( (string) $user_id ) ? $user_id : '';
			// Links made before 4.0.0 hold the guest ID itself. They still open the list.
			if ( empty( $user_id ) && empty( $guest_id ) && 1 === preg_match( '/^([a-f0-9]{10,13}|t_[a-z0-9]{20,40}|[a-f0-9]{32})$/i', $user_id_from_query_string ) ) {
				$guest_id = $user_id_from_query_string;
			}

			return array(
				'user_id'  => $user_id,
				'guest_id' => $guest_id,
			);
		}

		/**
		 * Returns the code that opens the lists of an owner in a share link.
		 *
		 * The code of a guest does not show the guest ID, because that ID is also the key to change the list.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   int|string  $owner
		 *
		 * @return string
		 */
		public static function get_share_code( $owner ) {
			if ( empty( $owner ) ) {
				return '';
			}

			return self::crypt_user( Alg_WC_Wish_List_Store::is_user( $owner ) ? $owner : 'g' . $owner );
		}

		/**
		 * Checks if the page shows a list through a share link. Nobody can change a list there.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public static function is_shared_view() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query var used to identify a shared wishlist view, no data is changed.
			$code = isset( $_REQUEST[ self::USER ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ self::USER ] ) ) : '';

			return '' !== $code && 'null' !== $code;
		}

		/**
		 * Returns which list the current page or request shows.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array {
		 *     @type string     $code       Share code from the address, empty when the visitor sees their own lists.
		 *     @type int|string $owner      Owner of the lists, empty when the share code is not valid.
		 *     @type int        $tab_id     Tab ID, 0 for the default list.
		 *     @type int|null   $index      Index of the list, null for the default list.
		 *     @type bool       $is_own     The visitor sees their own lists.
		 *     @type bool       $is_private The list is private and the visitor is not the owner.
		 * }
		 */
		public static function get_view() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only identifiers used to show a list, no data is changed.
			$code  = isset( $_REQUEST[ self::USER ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ self::USER ] ) ) : '';
			$code  = 'null' === $code ? '' : $code; // The script sends "null" when the address has no code.
			$own   = Alg_WC_Wish_List_Store::current_owner();
			$owner = $own;
			if ( '' !== $code ) {
				$shared = self::parse_shared_user_id( $code );
				$owner  = $shared['user_id'] ? (int) $shared['user_id'] : $shared['guest_id'];
			}
			$tab_id = isset( $_GET['wtab'] ) ? absint( wp_unslash( $_GET['wtab'] ) ) : 0;
			$stab   = isset( $_REQUEST['stab'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['stab'] ) ) : '';
			if ( '' !== $code && '' !== $stab && 'null' !== $stab ) {
				$tab_id = absint( self::crypt_user( $stab, 'd' ) );
			} elseif ( ! $tab_id && isset( $_REQUEST[ self::USER_TAB ] ) ) {
				$tab_id = absint( wp_unslash( $_REQUEST[ self::USER_TAB ] ) );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			$index  = Alg_WC_Wish_List_Store::tab_to_index( $tab_id );
			$is_own = ! empty( $owner ) && (string) $owner === (string) $own;

			return array(
				'code'       => $code,
				'owner'      => $owner,
				'tab_id'     => $tab_id,
				'index'      => $index,
				'is_own'     => $is_own,
				'is_private' => ! $is_own && ! empty( $owner ) && Alg_WC_Wish_List_Store::is_private( $owner, $index ),
			);
		}

	}

}