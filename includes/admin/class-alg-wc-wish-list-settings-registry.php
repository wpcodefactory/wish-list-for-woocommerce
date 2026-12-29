<?php
/**
 * Wishlist for WooCommerce - Gift registry.
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Settings_Registry' ) ) :

	class Alg_WC_Wish_List_Settings_Registry extends Alg_WC_Wish_List_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		function __construct( $handle_autoload = false ) {
			$this->id = 'registry';
			parent::__construct( $handle_autoload );
		}

		/**
		 * set_section_variables.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function set_section_variables() {
			parent::set_section_variables();
			$this->desc = __( 'Gift registry', 'wish-list-for-woocommerce' );
		}

		/**
		 * get_section_priority.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return int
		 */
		function get_section_priority() {
			return 9;
		}

		/**
		 * get_settings.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		function get_settings( $settings = array() ) {
			$pro = apply_filters( 'alg_wc_wishlist_settings', array( 'disabled' => 'disabled' ) );

			return parent::get_settings( array_merge( $settings, array(
				array(
					'title' => __( 'Gift registry', 'wish-list-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => __( 'Customers with an account can turn a list into a registry for a wedding, a birthday or a new baby. Friends open the link and choose gifts, so nothing is bought twice.', 'wish-list-for-woocommerce' ),
					'id'    => 'alg_wc_wl_registry_opts',
				),
				array(
					'title'             => __( 'Gift registry', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Let customers make gift registries', 'wish-list-for-woocommerce' ),
					'desc_tip'          => __( 'Gifts that friends buy in your shop are marked on their own. The order shows who the gift is for.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_registry_enabled',
					'default'           => 'no',
					'type'              => 'checkbox',
					'custom_attributes' => $pro,
				),
				array(
					'title'             => __( 'Keep a gift for', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Days. A friend who says that they buy a gift somewhere else keeps it for this long.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_registry_mark_days',
					'default'           => 14,
					'type'              => 'number',
					'custom_attributes' => array_merge( array( 'min' => 1 ), (array) $pro ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_wl_registry_opts',
				),
			) ) );
		}

	}

endif;
