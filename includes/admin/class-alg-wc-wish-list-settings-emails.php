<?php
/**
 * Wishlist for WooCommerce - Customer emails.
 *
 * @version 4.0.0
 * @since   4.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wish_List_Settings_Emails' ) ) :

	class Alg_WC_Wish_List_Settings_Emails extends Alg_WC_Wish_List_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		function __construct( $handle_autoload = false ) {
			$this->id = 'emails';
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
			$this->desc = __( 'Customer emails', 'wish-list-for-woocommerce' );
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
					'title' => __( 'Price alerts', 'wish-list-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => __( 'Shoppers choose a price, or any drop, and get one email when it happens.', 'wish-list-for-woocommerce' ),
					'id'    => 'alg_wc_wl_price_alerts_opts',
				),
				array(
					'title'             => __( 'Price alerts', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Show "Tell me when the price drops" on product pages', 'wish-list-for-woocommerce' ),
					'desc_tip'          => __( 'Shoppers without an account confirm their email address first.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_price_alerts_enabled',
					'default'           => 'no',
					'type'              => 'checkbox',
					'custom_attributes' => $pro,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_wl_price_alerts_opts',
				),
				array(
					'title' => __( 'News about saved products', 'wish-list-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => __( 'Emails to customers with an account. Several products go in one email, and every email has a link to stop them.', 'wish-list-for-woocommerce' ),
					'id'    => 'alg_wc_wl_news_emails_opts',
				),
				array(
					'title'             => __( 'On sale', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Email customers when a product on their list goes on sale', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_sale_email',
					'default'           => 'no',
					'type'              => 'checkbox',
					'custom_attributes' => $pro,
				),
				array(
					'title'             => __( 'Almost gone', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Email customers when only a few are left', 'wish-list-for-woocommerce' ),
					'desc_tip'          => __( 'Uses the low stock threshold of WooCommerce.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_low_stock_email',
					'default'           => 'no',
					'type'              => 'checkbox',
					'custom_attributes' => $pro,
				),
				array(
					'title'             => __( 'Reminder', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Remind customers of a list that did not change for a while', 'wish-list-for-woocommerce' ),
					'desc_tip'          => __( 'One reminder, until the customer changes the list again.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_reminder_email',
					'default'           => 'no',
					'type'              => 'checkbox',
					'custom_attributes' => $pro,
				),
				array(
					'title'             => __( 'Remind after', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Days', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_reminder_days',
					'default'           => 30,
					'type'              => 'number',
					'custom_attributes' => array_merge( array( 'min' => 1 ), (array) $pro ),
				),
				array(
					'title'             => __( 'Offers', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'Send coupons to customers who saved a product', 'wish-list-for-woocommerce' ),
					'desc_tip'          => __( 'Adds the "Send an offer" page here.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_offers_enabled',
					'default'           => 'no',
					'type'              => 'checkbox',
					'custom_attributes' => $pro,
				),
				array(
					'title'             => __( 'Who gets these emails', 'wish-list-for-woocommerce' ),
					'desc'              => __( 'In many countries you need a clear yes from the customer before you send marketing emails. Customers find the choice under their wishlist.', 'wish-list-for-woocommerce' ),
					'id'                => 'alg_wc_wl_email_audience',
					'default'           => 'consent',
					'type'              => 'select',
					'class'             => 'wc-enhanced-select',
					'options'           => array(
						'consent' => __( 'Only customers who said yes', 'wish-list-for-woocommerce' ),
						'all'     => __( 'All customers, until they say no', 'wish-list-for-woocommerce' ),
					),
					'custom_attributes' => $pro,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_wl_news_emails_opts',
				),
			) ) );
		}

	}

endif;
