<?php
/**
 * Wish List for WooCommerce - Core Class.
 *
 * @version 3.5.8
 * @since   1.0.0
 * @author  WPFactory.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Core' ) ) {

	final class Alg_WC_Wish_List_Core {

		/**
		 * If a part of the wishlist was found on the page.
		 *
		 * @since 4.0.0
		 *
		 * @var bool
		 */
		protected $has_wishlist_content = false;

		/**
		 * Plugin version.
		 *
		 * @since 1.0.0
		 * @var   string
		 */
		public $version = '4.0.1';

		/**
		 * @since 1.0.0
		 * @var   Alg_WC_Wish_List_Core The single instance of the class
		 */
		protected static $_instance = null;

		/**
		 * @since 1.0.0
		 * @var   Alg_WC_Wish_List_Report The single instance of the class
		 */
		public $report = null;

		/**
		 * Main Alg_WC_Wish_List_Core Instance
		 * Ensures only one instance of Alg_WC_Wish_List is loaded or can be loaded.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 * @static
		 * @return  Alg_WC_Wish_List_Core - Main instance
		 */
		public static function instance() {
			if ( is_null( self::$_instance ) ) {
				self::$_instance = new self();
			}

			return self::$_instance;
		}

		/**
		 * @var Alg_WC_Wish_List_Stock_Bkg_Process
		 */
		public static $bkg_process;

		/**
		 * Alg_WC_Wish_List_Admin_Multiple.
		 *
		 * @version 3.0.9
		 * @since   3.0.9
		 *
		 * @var Alg_WC_Wish_List_Admin_Multiple
		 */
		public $admin_multiple_wishlist;

		/**
		 * $free_version_file_system_path.
		 *
		 * @since 3.1.0
		 */
		protected $free_version_file_system_path;

		/**
		 * Method called when the plugin is activated
		 *
		 * @version 3.1.8
		 * @since   1.0.0
		 */
		public static function on_install() {
			Alg_WC_Wish_List_Page::create_page();
			$tab = new Alg_WC_Wish_List_Tab();
			$tab->add_endpoints();
			flush_rewrite_rules();
		}

		/**
		 * Method called when the plugin is uninstalled
		 *
		 * @version 1.6.1
		 * @since   1.0.0
		 */
		public static function on_uninstall() {
			// Remove wishlist page
			//Alg_WC_Wish_List_Page::delete_page();

			// Delete meta data
			//self::delete_meta_data();
		}

		/**
		 * Delete all plugin meta data.
		 *
		 * Probably called when the plugin is uninstalled
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public static function delete_meta_data() {
			global $wpdb;
			$meta_prefix = 'alg_wc_wl';
			$like        = '%' . $wpdb->esc_like( $meta_prefix ) . '%';

			// Remove user meta
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time cleanup on uninstall, no caching needed.
			$wpdb->query(
				$wpdb->prepare(
					"
					DELETE FROM $wpdb->usermeta
					WHERE meta_key LIKE %s
					",
					$like
				)
			);

			// Remove options
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time cleanup on uninstall, no caching needed.
			$wpdb->query(
				$wpdb->prepare(
					"
					DELETE FROM $wpdb->options
					WHERE option_name LIKE %s
					",
					$like
				)
			);
		}

		/**
		 * Constructor.
		 *
		 * @version 3.5.8
		 * @since   1.0.0
		 */
		function __construct() {
			// Adds cross-selling library.
			$this->add_cross_selling_library();

			// Move WC Settings tab to WPFactory menu.
			add_action( 'init', array( $this, 'move_wc_settings_tab_to_wpfactory_menu' ) );

			// Adds compatibility with HPOS.
			add_action( 'before_woocommerce_init', function () {
				$this->declare_compatibility_with_hpos( ALG_WC_WL_FILEPATH );
				if ( ! empty( $this->get_free_version_filesystem_path() ) ) {
					$this->declare_compatibility_with_hpos( $this->get_free_version_filesystem_path() );
				}
			} );

			// Set up localisation.
			add_action( 'init', array( $this, 'handle_localization' ) );

			// Include required files.
			if ( is_admin() ) {
				$this->init_admin_fields();
			}

			// Check if plugin is enabled on admin.
			if ( true === filter_var( get_option( 'alg_wc_wl_enabled', 'yes' ), FILTER_VALIDATE_BOOLEAN ) && true === apply_filters( 'alg_wc_wl_enabled', true ) ) {

				// Scripts.
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

				add_filter( 'alg_wc_wl_locate_template', array( $this, 'load_assets_for_template' ), 20, 3 );
				add_filter( 'do_shortcode_tag', array( $this, 'load_assets_for_shortcode' ), 10, 2 );

				// Handle custom style.
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_custom_style' ), 20 );
				add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'handle_button_style_params' ), 10, 3 );
				add_filter( 'alg_wc_wl_fa_icon_class', array( $this, 'change_font_awesome_icon_class' ), 20, 2 );

				// Texts.
				add_filter( 'alg_wc_wl_toggle_item_texts', array( $this, 'override_toggle_item_texts' ) );

				// Template.
				add_filter( 'alg_wc_wl_locate_template', array( $this, 'locate_template' ), 10, 3 );
				add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'override_button_params' ), 10, 3 );
				add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'override_wishlist_params' ), 11, 3 );
				add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'add_sku_on_wish_list' ), 10, 3 );
				add_filter( 'alg_wc_wl_locate_template_params', array( $this, 'add_description_wish_list' ), 10, 3 );

				// Frontned Scripts.
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ), 20 );

				// Manages wishlist buttons.
				$this->handle_buttons();

				// Saves wishlist on register.
				add_action( 'user_register', array( Alg_WC_Wish_List::get_class_name(), 'save_wish_list_on_register' ) );

				// Saves wishlist on login.
				add_action( 'wp_login', array( Alg_WC_Wish_List::get_class_name(), 'save_wish_list_on_login' ), 10, 2 );

				add_filter( 'alg_wc_wl_toggle_item_ajax_response', array( $this, 'alg_wc_wl_toggle_item_ajax_response' ) );

				// Script Localization.
				$this->handle_scripts_localization();

				// Ajax
				$this->handle_ajax();

				// Change template path.
				add_filter( 'woocommerce_locate_template', array( $this, 'woocommerce_locate_template' ), 10, 3 );
				add_filter( 'woocommerce_locate_core_template', array( $this, 'woocommerce_locate_template' ), 10, 3 );

				// Lists.
				Alg_WC_Wish_List_Store::init();
				Alg_WC_Wish_List_Recount::init();
				Alg_WC_Wish_List_Unsubscribe::init();
				Alg_WC_Wish_List_Privacy::init();
				$manage_lists = new Alg_WC_Wish_List_Manage_Lists();
				$manage_lists->init();

				// Initializes background process class.
				$this->initialize_bkg_process_class();

				// Manages Shortcodes
				$this->handle_shortcodes();

				// Manages widgets
				add_action( 'widgets_init', array( $this, 'create_widgets' ) );

				// Email sharing
				if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_Social::OPTION_EMAIL, 'yes' ), FILTER_VALIDATE_BOOLEAN ) ) {
					new Alg_WC_Wish_List_Email_Sharing();
				}

				// Setups wishlist tab on my account page.
				new Alg_WC_Wish_List_Tab();

				// Toggle wishlist item by URL.
				add_action( 'init', array( Alg_WC_Wish_List::get_class_name(), 'toggle_wishlist_item_by_url' ) );
				add_filter( 'alg_wc_wl_localize', array( Alg_WC_Wish_List::get_class_name(), 'show_wishlist_notification' ) );

				// Setup font awesome icons.
				add_filter( 'alg_wc_wl_fa_icon_class', array( $this, 'get_font_awesome_icon_class' ), 9, 2 );

				// Responsive script.
				add_action( 'wp_footer', array( $this, 'handle_responsive_script' ), 9, 2 );

				// Adds variable product data to response text.
				add_filter( 'alg_wc_wl_toggle_item_texts', array( 'Alg_WC_Wish_List_Ajax', 'add_variable_product_data_to_response_text' ) );

				// Nav menu item.
				add_filter( 'wp_get_nav_menu_items', array( $this, 'handle_nav_menu_item' ), 10, 3 );

				// Disallow wish listing while unlogged.
				add_filter( 'alg_wc_wl_toggle_item_response', array( 'Alg_WC_Wish_List_Ajax', 'handle_unlogged_users_response' ) );
				add_filter( 'alg_wc_wl_can_toggle_unlogged', array( 'Alg_WC_Wish_List_Ajax', 'disallow_unlogged_users' ) );
				add_filter( 'alg_wc_wl_btn_enabled', array( $this, 'disable_buttons_to_unlogged_users' ) );

				// Report.
				$this->report = new Alg_WC_Wish_List_Report();
				$this->report->init();

				// Shortcodes.
				$shortcodes = new Alg_WC_Wish_List_Shortcodes();
				$shortcodes->set_report_class( $this->report );
				$shortcodes->init();

				// Block products grid.
				add_filter( 'woocommerce_blocks_product_grid_item_html', array( $this, 'change_render_product' ), 10, 3 );

				// Remove all from wish list.
				add_filter( 'alg_wc_wl_remove_all_btn_label', array( $this, 'set_remove_all_btn_label' ) );
				add_filter( 'alg_wc_wl_all_removed_text', array( $this, 'set_all_removed_text' ) );

				// Manages custom actions
				$this->handle_custom_actions();

				// Handle stock manager.
				$this->handle_stock_alert();

				// Custom Note Field.
				$note_field = new Alg_WC_Wish_List_Note_Field();
				$note_field->init();

				// Taxonomies.
				$taxonomies = new Alg_WC_Wish_List_Taxonomies();
				$taxonomies->init();

				// Subtotal.
				$subtotal = new Alg_WC_Wish_List_Subtotal();
				$subtotal->init();

				// Quantity.
				new Alg_WC_Wish_List_Quantity();

				// Variable products.
				$variable_products = new Alg_WC_Wish_List_Variable_Products();
				$variable_products->init();

				// Add all to cart.
				$add_all_to_cart = new Alg_WC_Wish_List_Add_All_To_Cart();
				$add_all_to_cart->init();

				// Auto Remove.
				$auto_remove = new Alg_WC_Wish_List_Auto_Remove();
				$auto_remove->init();

				// Wish list sorting.
				$wish_list_sorting = new Alg_WC_Wish_List_Sorting();
				$wish_list_sorting->init();

				// Compatibility.
				$compatibility = new Alg_WC_Wish_List_Compatibility();
				$compatibility->init();

				add_action( 'admin_notices', array( $this, 'clear_wishlist_admin_notice' ) );

				// Admin Multiple Wishlist.
				$this->admin_multiple_wishlist = new Alg_WC_Wish_List_Admin_Multiple();
				$this->admin_multiple_wishlist->init();
			}
		}

		/**
		 * Declare compatibility with custom order tables for WooCommerce.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 *
		 * @link    https://github.com/woocommerce/woocommerce/wiki/High-Performance-Order-Storage-Upgrade-Recipe-Book#declaring-extension-incompatibility
		 *
		 * @param $filesystem_path
		 *
		 * @return void
		 */
		function declare_compatibility_with_hpos( $filesystem_path ) {
			if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $filesystem_path, true );
			}
		}

		/**
		 * add_cross_selling_library.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 *
		 * @return void
		 */
		function add_cross_selling_library() {
			if ( ! is_admin() ) {
				return;
			}
			// Cross-selling library.
			$cross_selling = new \WPFactory\WPFactory_Cross_Selling\WPFactory_Cross_Selling();
			$cross_selling->setup( array( 'plugin_file_path' => ALG_WC_WL_FILEPATH ) );
			$cross_selling->init();
		}

		/**
		 * move_wc_settings_tab_to_wpfactory_submenu.
		 *
		 * @version 3.2.7
		 * @since   3.1.0
		 *
		 * @return void
		 */
		function move_wc_settings_tab_to_wpfactory_menu() {
			if ( ! is_admin() ) {
				return;
			}
			// WC Settings tab as WPFactory submenu item.
			$wpf_admin_menu = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();
			$wpf_admin_menu->move_wc_settings_tab_to_wpfactory_menu( array(
				'wc_settings_tab_id' => 'alg_wc_wish_list',
				'menu_title'         => __( 'Wishlist', 'wish-list-for-woocommerce' ),
				'page_title'         => __( 'WooCommerce Wishlist: Multiple Wishlists per Customer', 'wish-list-for-woocommerce' ),
				'plugin_icon' => array(
					'get_url_method'    => 'wporg_plugins_api',
					'wporg_plugin_slug' => 'wish-list-for-woocommerce',
					'style'             => 'margin-left:-4px',
				)
			) );
		}

		/**
		 * Shows a error message after cleared message
		 *
		 * @version 3.4.5
		 * @since   3.0.8
		 */
		function clear_wishlist_admin_notice() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only UI flag, no data is processed or mutated.
			if ( isset( $_GET['cleared'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['cleared'] ) ) ) {
				?>
				<div class="notice is-dismissible updated">
					<p><?php esc_html_e( 'Wishlist cleared.', 'wish-list-for-woocommerce' ); ?></p>
				</div>
				<?php
			}
		}


		/**
		 * set_all_removed_text.
		 *
		 * @version 1.8.2
		 * @since   1.8.2
		 *
		 * @param $text
		 *
		 * @return mixed|void
		 */
		function set_all_removed_text( $text ) {
			$text = get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_REMOVE_ALL_SUCCESS_TEXT, __( 'All the items have been removed from your wish list.', 'wish-list-for-woocommerce' ) );

			return $text;
		}

		/**
		 * @version 1.8.2
		 * @since   1.8.2
		 *
		 * @param $label
		 *
		 * @return string;
		 */
		function set_remove_all_btn_label( $label ) {
			$label = get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_REMOVE_ALL_BTN_LABEL, __( 'Remove all', 'wish-list-for-woocommerce' ) );

			return $label;
		}

		/**
		 * change_font_awesome_icon_class.
		 *
		 * @version 3.3.5
		 * @since   1.8.0
		 *
		 * @param $class
		 * @param $icon
		 *
		 * @return string
		 */
		function change_font_awesome_icon_class( $class, $icon ) {
			if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_Style::OPTION_STYLE_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				switch ( $icon ) {
					case 'remove_btn':
						$remove_icon = get_option( Alg_WC_Wish_List_Settings_Style::OPTION_REMOVE_BTN_ICON_CLASS, 'fas fa-times-circle' );
						//$additional_class = get_option( Alg_WC_Wish_List_Settings_Style::OPTION_REMOVE_BTN_ADDITIONAL_ICON_CLASS, 'fa-2x' );
						//$class            = $remove_icon . ' ' . $additional_class;
						$class = $remove_icon;
						break;
				}
			}

			return $class;
		}

		/**
		 * change_render_product.
		 *
		 * @version 1.7.8
		 * @since   1.7.8
		 *
		 * @param $html
		 * @param $data
		 * @param $product
		 *
		 * @return mixed
		 */
		function change_render_product( $html, $data, $product ) {
			if (
				'yes' === get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_BTN_LOOP_ENABLE, 'yes' )
				&& 'yes' === get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_BTN_LOOP_GUTENBERG, 'no' )
			) {
				$search = '<li class="wc-block-grid__product">';
				ob_start();
				Alg_WC_Wish_List_Toggle_Btn::show_thumb_btn( array( 'product_id' => $product->get_id() ) );
				$add = ob_get_contents();
				ob_end_clean();
				$html = str_replace( $search, $search . $add, $html );
			}

			return $html;
		}

		/**
		 * disable_buttons_to_unlogged_users.
		 *
		 * @version 1.7.1
		 * @since   1.7.1
		 *
		 * @param $enabled
		 *
		 * @return bool
		 */
		function disable_buttons_to_unlogged_users( $enabled ) {
			if (
				! is_user_logged_in() &&
				'no' === get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_UNLOGGED_CAN_SEE_BUTTONS, 'yes' )
			) {
				return false;
			}

			return $enabled;
		}

		/**
		 * Handle Nav menu icon for Wish List Icon
		 *
		 * @version 2.0.3
		 * @since   1.6.0
		 *
		 * @param $items
		 * @param $menu
		 * @param $args
		 *
		 * @return mixed
		 */
		public function handle_nav_menu_item( $items, $menu, $args ) {
			if ( 'yes' !== get_option( Alg_WC_Wish_List_Settings_General::OPTION_WISH_LIST_NAV_MENU_ICON, 'no' ) ) {
				return $items;
			}
			foreach ( $items as $item ) {
				if ( in_array( 'wish-list-icon', $item->classes ) ) {
					$alg_wc_wl_icon_ignore_excluded_items = apply_filters( 'alg_wc_wl_icon_ignore_excluded_items', true );
					$alg_wc_wl_icon_ignore_excluded_items = $alg_wc_wl_icon_ignore_excluded_items ? 'true' : 'false';
					$item->title                          = Alg_WC_Wish_List_Shortcodes::get_icon( array( 'link' => 'false', 'ignore_excluded_items' => $alg_wc_wl_icon_ignore_excluded_items ) );
				}
			}

			return $items;
		}

		/**
		 * Adds SKU to wish list
		 *
		 * @version 3.2.5
		 * @since   1.4.9
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @return mixed
		 */
		public function add_sku_on_wish_list( $params, $final_file, $path ) {
			if ( false === filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_SHOW_SKU, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				return $params;
			}
			switch ( $path ) {
				case 'wish-list.php':
					$params['sku'] = true;
					break;
			}

			return $params;
		}

		/**
		 * Adds product description to wish list
		 *
		 * @version 3.2.5
		 * @since   1.4.9
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @return mixed
		 */
		public function add_description_wish_list( $params, $final_file, $path ) {
			if ( false === filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_SHOW_PRODUCT_DESCRIPTION, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				return $params;
			}
			switch ( $path ) {
				case 'wish-list.php':
					$params['product_description'] = true;
					break;
			}

			return $params;
		}

		/**
		 * Handles Localization.
		 *
		 * Loads the plugin translations from the plugin's own languages folder.
		 *
		 * @version 3.5.1
		 * @since   1.0.0
		 */
		public function handle_localization() {
			$domain = 'wish-list-for-woocommerce';
			// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Translations are loaded manually from the plugin's languages folder.
			load_plugin_textdomain( $domain, false, dirname( ALG_WC_WL_BASENAME ) . '/langs/' );
		}

		/**
		 * Initializes background process class
		 *
		 * @version 1.9.3
		 * @since   1.3.2
		 */
		public function initialize_bkg_process_class() {
			if ( empty( self::$bkg_process ) ) {
				self::$bkg_process = new Alg_WC_Wish_List_Stock_Bkg_Process();
			}
		}

		/**
		 * Override woocommerce locate template
		 *
		 * @version 1.3.2
		 * @since   1.3.2
		 *
		 * @param $template
		 * @param $template_name
		 * @param $template_path
		 *
		 * @return string
		 */
		public function woocommerce_locate_template( $template, $template_name, $template_path ) {
			if ( strpos( $template_name, 'alg_wcwl' ) !== false ) {

				$template_path = 'woocommerce';
				$default_path  = ALG_WC_WL_DIR . 'templates' . DIRECTORY_SEPARATOR;
				$template      = locate_template(
					array(
						trailingslashit( $template_path ) . $template_name,
						$template_name,
					)
				);

				// Get default template/
				if ( ! $template || WC_TEMPLATE_DEBUG_MODE ) {
					$template = $default_path . $template_name;
				}
			}

			return $template;
		}

		/**
		 * Handle Ajax
		 *
		 * @version 3.4.7
		 * @since   1.2.8
		 */
		private function handle_ajax() {

			// Get wish list shortcode via ajax
			$action = Alg_WC_Wish_List_Ajax::ACTION_GET_WISH_LIST_SHORTCODE;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'get_wish_list_shortcode' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'get_wish_list_shortcode' ) );

			$toggle_wish_list_item_action = Alg_WC_Wish_List_Ajax::ACTION_TOGGLE_WISH_LIST_ITEM;
			add_action( "wp_ajax_nopriv_{$toggle_wish_list_item_action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'toggle_wish_list_item' ) );
			add_action( "wp_ajax_{$toggle_wish_list_item_action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'toggle_wish_list_item' ) );

			// Get wishlist via ajax
			$action = Alg_WC_Wish_List_Ajax::ACTION_GET_WISH_LIST;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'get_wish_list' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'get_wish_list' ) );

			// Remove all button
			$action = Alg_WC_Wish_List_Ajax::ACTION_REMOVE_ALL_FROM_WISH_LIST;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'remove_all_from_wish_list' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'remove_all_from_wish_list' ) );

			// Save new wishlist
			$action = Alg_WC_Wish_List_Ajax::ACTION_SAVE_WISHLIST;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'save_to_multiple_wishlist' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'save_to_multiple_wishlist' ) );

			// Save multiple wishlist
			$action = Alg_WC_Wish_List_Ajax::ACTION_SAVE_MULTIPLE_WISHLIST;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'save_multiple_wishlist' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'save_multiple_wishlist' ) );

			// delete multiple wishlist
			$action = Alg_WC_Wish_List_Ajax::ACTION_DELETE_MULTIPLE_WISHLIST;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'delete_multiple_wishlist' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'delete_multiple_wishlist' ) );

			// Get multiple wishlist
			$action = Alg_WC_Wish_List_Ajax::ACTION_GET_MULTIPLE_WISHLIST;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'get_multiple_wishlist' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'get_multiple_wishlist' ) );

			// clear wishlist
			$action = Alg_WC_Wish_List_Ajax::ACTION_GET_CLEAR_WISHLIST_ADMIN;
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'admin_clear_wishlist' ) );

			// New security codes for cached pages.
			$action = Alg_WC_Wish_List_Ajax::ACTION_REFRESH_NONCE;
			add_action( "wp_ajax_nopriv_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'refresh_nonce' ) );
			add_action( "wp_ajax_{$action}", array( Alg_WC_Wish_List_Ajax::get_class_name(), 'refresh_nonce' ) );

		}

		/**
		 * Overrides template
		 *
		 * @version 1.3.4
		 * @since   1.2.6
		 *
		 * @param $final_file
		 * @param $params
		 * @param $path
		 *
		 * @return string
		 */
		public function locate_template( $final_file, $params, $path ) {
			$located     = locate_template( array(
				ALG_WC_WL_FOLDER_NAME . DIRECTORY_SEPARATOR . $path,
			) );
			$plugin_path = ALG_WC_WL_DIR . 'templates' . DIRECTORY_SEPARATOR . $path;
			if ( ! $located && file_exists( $plugin_path ) ) {
				$final_file = $plugin_path;
			} elseif ( $located ) {
				$final_file = $located;
			}

			return $final_file;
		}


		/**
		 * Overrides the ajax response when an item is toggled on wish list
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 *
		 * @param $response
		 *
		 * @return mixed
		 */
		public function alg_wc_wl_toggle_item_ajax_response( $response ) {
			$response = Alg_WC_Wish_List_Customization_Notification::get_toggle_item_ajax_response( $response );

			return $response;
		}

		/**
		 * Load scripts and styles
		 *
		 * @version 3.4.7
		 * @since   1.0.0
		 */
		function enqueue_frontend_scripts() {
			if ( ! $this->should_enqueue_frontend_assets() ) {
				return;
			}

			$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

			// Balloon-css
			if ( filter_var( get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_TOOLTIP_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				Alg_WC_Wish_List_Tooltip::enqueue_scripts( $suffix );
				Alg_WC_Wish_List_Tooltip::add_inline_script( 'alg-wc-wish-list' );
			}

			// Updates wish list counter
			Alg_WC_Wish_List_Ajax::update_wish_list_counter( 'alg-wc-wish-list' );

			// Call Wishlist shortcode via AJAX
			Alg_WC_Wish_List_Ajax::get_wishlist_sc_via_ajax( 'alg-wc-wish-list' );
			Alg_WC_Wish_List_Ajax::get_wishlist_via_ajax( 'alg-wc-wish-list' );

			// Style items that are loading through ajax
			Alg_WC_Wish_List_Customization_Wish_List::style_ajax_items( 'alg-wc-wish-list' );
		}

		/**
		 * Replaces some strings based on admin settings when an item is removed or added to wish list
		 *
		 * @version 3.5.1
		 * @since   1.0.0
		 */
		public function override_toggle_item_texts( $params ) {
			/* translators: %s: product title */
			$added_default              = __( '%s was successfully added to wishlist', 'wish-list-for-woocommerce' );
			$saved_default              = __( 'Wishlist successfully saved.', 'wish-list-for-woocommerce' );
			/* translators: %s: product title */
			$removed_default            = __( '%s was successfully removed from wishlist', 'wish-list-for-woocommerce' );
			$error_default              = __( 'Sorry, Some error ocurred. Please, try again later.', 'wish-list-for-woocommerce' );
			$see_wish_list_default      = __( 'See your wishlist', 'wish-list-for-woocommerce' );

			$params['added']         = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_ADDED_TO_WISH_LIST, $added_default ) );
			$params['saved']         = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_ADDED_TO_WISH_LIST_MULTIPLE, $saved_default ) );
			$params['removed']       = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_REMOVED_FROM_WISH_LIST, $removed_default ) );
			$params['error']         = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_ERROR, $error_default ) );
			$params['see_wish_list'] = sanitize_text_field( get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_SEE_YOUR_WISH_LIST, $see_wish_list_default ) );

			return $params;
		}

		/**
		 * Enqueue admin scripts
		 *
		 * @version 3.4.7
		 * @since   1.0.0
		 */
		function enqueue_admin_scripts( $hook ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of current admin screen, no data is processed.
			$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
			if ( 'woocommerce_page_wc-settings' !== $hook || 'alg_wc_wish_list' !== $tab ) {
				return;
			}
			?>
			<style>
				/* Fixes select2 inputs*/
				.woocommerce table.form-table .select2-container {
					vertical-align: middle !important;
				}
			</style>
			<?php

			if ( 'woocommerce_page_wc-settings' === $hook && 'alg_wc_wish_list' === $tab ) {
				$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

				// Font awesome.
				if ( ! wp_script_is( 'alg-font-awesome' ) ) {
					$css_file = $this->get_font_awesome_css_url();
					wp_register_style( 'alg-font-awesome', $css_file, array(), $this->version );
					wp_enqueue_style( 'alg-font-awesome' );
				}

				// Bootstrap (bundled locally).
				wp_register_script( 'alg-wc-wl-bootstrap', ALG_WC_WL_URL . 'assets/vendor/bootstrap/js/bootstrap.min.js', array( 'jquery' ), '3.3.7', true );
				wp_enqueue_script( 'alg-wc-wl-bootstrap' );

				// Fontawesome icon picker.
				$css_file = 'assets/vendor/fontawesome-iconpicker/css/fontawesome-iconpicker.min.css';
				$css_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $css_file ) );
				wp_register_style( 'alg-wc-wl-fa-iconpicker', ALG_WC_WL_URL . $css_file, array(), $css_ver );
				wp_enqueue_style( 'alg-wc-wl-fa-iconpicker' );
				$js_file = 'assets/vendor/fontawesome-iconpicker/js/fontawesome-iconpicker.min.js';
				$js_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $js_file ) );
				wp_register_script( 'alg-wc-wl-fa-iconpicker', ALG_WC_WL_URL . $js_file, array( 'jquery' ), $js_ver, true );
				wp_enqueue_script( 'alg-wc-wl-fa-iconpicker' );

				// Color picker Alpha.
				$js_file = 'assets/vendor/color-picker-alpha/wp-color-picker-alpha.min.js';
				$js_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $js_file ) );
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_script( 'wp-color-picker-alpha', ALG_WC_WL_URL . $js_file, array( 'wp-color-picker' ), $js_ver, true );
				wp_add_inline_script(
					'wp-color-picker-alpha',
					'jQuery( function() { jQuery( ".color-picker" ).wpColorPicker(); } );'
				);

				// Main js file for admin.
				$js_file = 'assets/js/admin' . $suffix . '.js';
				$js_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $js_file ) );
				wp_register_script( 'alg-wc-wl-admin', ALG_WC_WL_URL . $js_file, array( 'jquery', 'alg-wc-wl-fa-iconpicker' ), $js_ver, true );
				wp_enqueue_script( 'alg-wc-wl-admin' );

				// Inline Script.
				$php_to_js = apply_filters( 'alg_wc_wishlist_js_obj', array(
					'plugin_url' => untrailingslashit( plugin_dir_url( ALG_WC_WL_FILEPATH ) ),
				) );
				wp_add_inline_script( 'alg-wc-wl-admin', 'const ALG_WC_WISHLIST_JS_OBJ = ' . wp_json_encode( $php_to_js ), 'before' );

				// Main css file.
				$css_file = 'assets/css/admin' . $suffix . '.css';
				$css_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $css_file ) );
				wp_register_style( 'alg-wc-wish-list-admin-style', ALG_WC_WL_URL . $css_file, array(), $css_ver );
				wp_enqueue_style( 'alg-wc-wish-list-admin-style' );
			}
		}

		/**
		 * Changes buttons style params based on admin settings
		 *
		 * @version 3.3.5
		 * @since   1.0.0
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @return mixed
		 */
		public function handle_button_style_params( $params, $final_file, $path ) {
			if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_Style::OPTION_STYLE_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				switch ( $path ) {
					case 'default-button.php':
						$params = Alg_WC_Wish_List_Customization_Default_Button::handle_button_params( $params, $final_file, $path );
						break;
					case 'thumb-button.php':
						$params = Alg_WC_Wish_List_Customization_Thumb_Button::handle_button_params( $params, $final_file, $path );
					case 'thumb-button-shortcode.php':
						$params = Alg_WC_Wish_List_Customization_Thumb_Button::handle_button_params( $params, $final_file, $path );
						break;
				}
			}

			return $params;
		}

		/**
		 * Overrides wishlist params based on admin settings
		 *
		 * @version 3.5.8
		 * @since   1.2.8
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @return mixed
		 */
		public function override_wishlist_params( $params, $final_file, $path ) {
			switch ( $path ) {
				case 'wish-list.php':
					$work_with_cache = filter_var( get_option( Alg_WC_Wish_List_Settings_General::OPTION_WORK_WITH_CACHE, 'no' ), FILTER_VALIDATE_BOOLEAN );
					$params['work_with_cache'] = $work_with_cache;
					if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_SHOW_PRODUCT_CATEGORY, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
						$params['show_prod_category'] = true;
					}
					$params['empty_wishlist_text'] = get_option( Alg_WC_Wish_List_Settings_Texts::OPTION_TEXTS_EMPTY_WISHLIST, __( 'The Wish list is empty.', 'wish-list-for-woocommerce' ) );
					$params['hide_add_to_cart_btn_out_of_stock']    = filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_HIDE_ADD_TO_CART_BTN_OUT_OF_STOCK, 'no' ), FILTER_VALIDATE_BOOLEAN );
					$params['hide_add_to_cart_btn_not_purchasable'] = filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_HIDE_ADD_TO_CART_BTN_NOT_PURCHASABLE, 'no' ), FILTER_VALIDATE_BOOLEAN );
					$params['hide_add_to_cart_btn_variable']        = filter_var( get_option( Alg_WC_Wish_List_Settings_List::OPTION_HIDE_ADD_TO_CART_BTN_VARIABLE, 'no' ), FILTER_VALIDATE_BOOLEAN );
					break;
				case 'share.php':
					$params = Alg_WC_Wish_List_Sharing::handle_share_params( $params, $final_file, $path );
					break;
			}

			return $params;
		}

		/**
		 * Override some button texts based on admin settings
		 *
		 * @version 1.2.8
		 * @since   1.0.0
		 *
		 * @param $params
		 * @param $final_file
		 * @param $path
		 *
		 * @return mixed
		 */
		public function override_button_params( $params, $final_file, $path ) {
			switch ( $path ) {
				case 'default-button.php':
					$params = Alg_WC_Wish_List_Customization_Default_Button::override_button_texts( $params, $final_file, $path );
					$params = Alg_WC_Wish_List_Customization_Default_Button::add_ajax_loading_params( $params, $final_file, $path );
					break;
				case 'thumb-button.php':
					$params = Alg_WC_Wish_List_Customization_Thumb_Button::add_ajax_loading_params( $params, $final_file, $path );
					break;
			}

			return $params;
		}

		/**
		 * Generate custom style.
		 *
		 * @version 3.4.7
		 * @since   1.0.0
		 */
		public function enqueue_frontend_custom_style() {
			if ( ! $this->should_enqueue_frontend_assets() ) {
				return;
			}

			$custom_css              = '';
			$custom_notification_css = '';

			// Custom Style.
			if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_Style::OPTION_STYLE_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				$custom_css = Alg_WC_Wish_List_Customization_Default_Button::get_default_button_custom_style();
				$custom_css .= Alg_WC_Wish_List_Customization_Thumb_Button::get_thumb_button_custom_style();
				$custom_css .= Alg_WC_Wish_List_Customization_Wish_List::get_wish_list_custom_style();
				$custom_css .= Alg_WC_Wish_List_Customization_Wish_List::get_tab_icon_custom_style();
				$custom_notification_css = Alg_WC_Wish_List_Customization_Notification::get_notification_custom_style();
			}

			// Loading icon on thumb button.
			$custom_css .= $this->get_loading_icon_custom_style();

			// Multiwishlist Custom CSS.
			$custom_css .= $this->get_multiwishlist_custom_style();

			// Custom CSS.
			if ( ! empty( $custom_css ) ) {
				wp_add_inline_style( 'alg-wc-wish-list', $custom_css );
			}

			// Custom Notification CSS.
			if ( ! empty( $custom_notification_css ) ) {
				wp_add_inline_style( 'alg-wc-wish-list-izitoast', $custom_notification_css );
			}
		}

		/**
		 * get_loading_icon_custom_style.
		 *
		 * @version 3.3.9
		 * @since   3.3.7
		 *
		 * @return string
		 */
		function get_loading_icon_custom_style() {
			$custom_css = '';
			// Loading icon on thumb button.
			if ( filter_var( get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_LOADING_ICON, 'yes' ), FILTER_VALIDATE_BOOLEAN ) ) {
				$custom_css .= '
				.alg-wc-wl-thumb-btn.loading .alg-wc-wl-view-state,
				.alg-wc-wl-remove-item-from-wl.loading .alg-wc-wl-view-state,
				.alg-wc-wl-thumb-btn-shortcode-wrapper .alg-wc-wl-btn.loading .alg-wc-wl-view-state{
					display:none;
				}
				';
			}

			// Loading icon on default button.
			if ( filter_var( get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_DEFAULT_BTN_LOADING_ICON, 'yes' ), FILTER_VALIDATE_BOOLEAN ) ) {
				$custom_css .= '
				.alg-wc-wl-toggle-btn.loading .alg-wc-wl-view-state i{
					display:none;
				}
				';
			}

			return $custom_css;
		}

		/**
		 * get_multiwishlist_custom_style.
		 *
		 * @version 3.5.0
		 * @since   3.3.7
		 *
		 * @return string
		 */
		function get_multiwishlist_custom_style() {
			$custom_css = '';
			// Multiwishlist Custom CSS.
			if (
				true === filter_var( get_option( Alg_WC_Wish_List_Settings_Style::OPTION_STYLE_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) &&
				'yes' === get_option( 'alg_wc_wl_multiple_wishlist_enabled', 'no' )
			) {
				$alg_wc_wl_style_wish_list_multiple_tab_font_color        = Alg_WC_Wish_List_CSS_Sanitizer::color( get_option( 'alg_wc_wl_style_wish_list_multiple_tab_font_color', '#000' ), '#000' );
				$alg_wc_wl_style_wish_list_multiple_tab_bg_color          = Alg_WC_Wish_List_CSS_Sanitizer::color( get_option( 'alg_wc_wl_style_wish_list_multiple_tab_bg_color', '#eeeeee' ), '#eeeeee' );
				$alg_wc_wl_style_wish_list_multiple_tab_active_font_color = Alg_WC_Wish_List_CSS_Sanitizer::color( get_option( 'alg_wc_wl_style_wish_list_multiple_tab_active_font_color', '#000' ), '#000' );
				$alg_wc_wl_style_wish_list_multiple_tab_separator_color   = Alg_WC_Wish_List_CSS_Sanitizer::color( get_option( 'alg_wc_wl_style_wish_list_multiple_tab_separator_color', '#cccccc' ), '#cccccc' );
				$alg_wc_wl_style_wish_list_multiple_tab_active_bg_color   = Alg_WC_Wish_List_CSS_Sanitizer::color( get_option( 'alg_wc_wl_style_wish_list_multiple_tab_active_bg_color', '#ffffff' ), '#ffffff' );

				$custom_css .= '
				.alg-wc-wl-tablink {
					background-color: ' . $alg_wc_wl_style_wish_list_multiple_tab_bg_color . ';
					color:' . $alg_wc_wl_style_wish_list_multiple_tab_font_color . ';
				}

				.alg-wc-wl-tablink:hover, .alg-wc-wl-tablink.active {
					color: ' . $alg_wc_wl_style_wish_list_multiple_tab_active_font_color . ';
					background-color: ' . $alg_wc_wl_style_wish_list_multiple_tab_active_bg_color . ';
					border-color: ' . $alg_wc_wl_style_wish_list_multiple_tab_separator_color . ';
				}

				.alg-wc-wl-tablink,.alg-wc-wl-tab .col-20per:first-child .alg-wc-wl-tablink {
					border-color: ' . $alg_wc_wl_style_wish_list_multiple_tab_separator_color . ';
				}
				';
			}

			return $custom_css;
		}

		/**
		 * Localize scripts for loading dynamic vars in JS.
		 *
		 * @version 3.3.7
		 * @since   1.0.0
		 */
		public function handle_scripts_localization() {
			add_filter( 'alg_wc_wl_localize', array( $this, 'override_script_localization' ), 10, 2 );
			add_action( 'wp_enqueue_scripts', array( $this, 'localize_scripts' ), 12 );
			add_filter( 'alg_wc_wishlist_js_modules_to_load', array( $this, 'load_multi_wishlist_js_module' ) );
		}

		/**
		 * load_multi_wishlist_js_module.
		 *
		 * @version 3.3.7
		 * @since   3.3.7
		 *
		 * @param $modules
		 *
		 * @return mixed
		 */
		function load_multi_wishlist_js_module( $modules ) {
			if ( 'yes' === get_option( 'alg_wc_wl_multiple_wishlist_enabled', 'no' ) ) {
				$modules[] = 'multi-wishlist';
			}

			return $modules;
		}

		/**
		 * Overrides any script that has been already localized.
		 *
		 * @version 3.2.5
		 * @since   1.0.0
		 *
		 * @param $object
		 * @param $object_name
		 *
		 * @return array
		 */
		public function override_script_localization( $object, $object_name ) {
			if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_Style::OPTION_STYLE_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				if ( $object_name == 'alg_wc_wl_notification' ) {
					$new_object = Alg_WC_Wish_List_Customization_Notification::localize_script();
					$object     = array_merge( $new_object, $object );
				}
			}

			return $object;
		}

		/**
		 * Localize scripts
		 *
		 * @version 3.3.8
		 * @since   1.0.0
		 */
		public function localize_scripts() {
			$thumb_btn_params = Alg_WC_Wish_List_Customization_Thumb_Button::get_general_dynamic_params();
			if ( true === filter_var( get_option( Alg_WC_Wish_List_Settings_Style::OPTION_STYLE_ENABLE, 'no' ), FILTER_VALIDATE_BOOLEAN ) ) {
				$thumb_btn_params = array_merge( $thumb_btn_params, Alg_WC_Wish_List_Customization_Thumb_Button::get_custom_style_dynamic_params() );
			}
			wp_localize_script( 'alg-wc-wish-list', 'alg_wc_wl_thumb', $thumb_btn_params );

			$ajax_url = get_option( Alg_WC_Wish_List_Settings_Advanced::OPTION_ADMIN_AJAX_URL, admin_url( 'admin-ajax.php', 'relative' ) );
			if ( empty( $ajax_url ) ) {
				$ajax_url = admin_url( 'admin-ajax.php', 'relative' );
			}
			wp_localize_script( 'alg-wc-wish-list', 'alg_wc_wl',
				array(
					'ajaxurl'          => $ajax_url,
					'fa_icons'         => array( 'copy' => apply_filters( 'alg_wc_wl_fa_icon_class', '', 'copy' ) ),
					'error_text'       => apply_filters( 'alg_wc_wl_error_text', __( 'Sorry, Some error occurred. Please, try again later.', 'wish-list-for-woocommerce' ) ),
					'all_removed_text' => apply_filters( 'alg_wc_wl_all_removed_text', __( 'All the items have been removed from your wishlist.', 'wish-list-for-woocommerce' ) )
				)
			);
			Alg_WC_Wish_List_Toggle_Btn::localize_script( 'alg-wc-wish-list' );
			Alg_WC_Wish_List_Notification::localize_script( 'alg-wc-wish-list' );
			Alg_WC_Wish_List_Ajax::localize_script( 'alg-wc-wish-list' );

			// Inline Script.
			$php_to_js = apply_filters( 'alg_wc_wishlist_js_obj', array(
				'plugin_url'    => untrailingslashit( plugin_dir_url( ALG_WC_WL_FILEPATH ) ),
				'modules_to_load' => apply_filters( 'alg_wc_wishlist_js_modules_to_load', array() )
			) );
			wp_add_inline_script( 'alg-wc-wish-list', 'const ALG_WC_WISHLIST_JS_OBJ = ' . wp_json_encode( $php_to_js ), 'before' );
		}

		/**
		 * Show action links on the plugin screen
		 *
		 * @version 3.5.1
		 * @since   1.0.0
		 *
		 * @param   mixed  $links
		 *
		 * @return  array
		 */
		function action_links( $links ) {
			$custom_links = array( '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=alg_wc_wish_list' ) . '">' . __( 'Settings', 'wish-list-for-woocommerce' ) . '</a>' );

			return array_merge( $custom_links, $links );
		}

		/**
		 * Init admin fields
		 *
		 * @version 2.2.1
		 * @since   1.0.0
		 */
		function init_admin_fields() {

			add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_woocommerce_settings_tab' ) );
			add_filter( 'plugin_action_links_' . ALG_WC_WL_BASENAME, array( $this, 'action_links' ) );

			new Alg_WC_Wish_List_Settings_General();
			new Alg_WC_Wish_List_Settings_Social();
			new Alg_WC_Wish_List_Settings_Buttons();

			new Alg_WC_Wish_List_Settings_List();
			new Alg_WC_Wish_List_Settings_Registry();
			new Alg_WC_Wish_List_Settings_Shortcodes();
			new Alg_WC_Wish_List_Settings_Emails();
			new Alg_WC_Wish_List_Settings_Notification();

			new Alg_WC_Wish_List_Settings_Style();
			new Alg_WC_Wish_List_Settings_Texts();
			new Alg_WC_Wish_List_Settings_Admin();

			new Alg_WC_Wish_List_Settings_Compatibility();
			new Alg_WC_Wish_List_Settings_Advanced();

			$this->create_custom_settings_fields();

			if ( is_admin() && get_option( 'alg_wish_list_version', '' ) !== $this->version ) {
				update_option( 'alg_wish_list_version', $this->version );
			}


			// Admin scripts
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		}

		/**
		 * Create custom settings fields
		 *
		 * @version 1.1.2
		 * @since   1.1.2
		 */
		public function create_custom_settings_fields() {
			WCCSO_Metabox::get_instance();
		}

		/**
		 * Add Wishlist settings tab to WooCommerce settings.
		 *
		 * @version 1.1.0
		 * @since   1.0.0
		 */
		function add_woocommerce_settings_tab( $settings ) {
			$settings[] = new Alg_WC_Wish_List_Settings();

			return $settings;
		}

		/**
		 * reposition_option.
		 *
		 * @version 2.0.1
		 * @since   2.0.1
		 *
		 * @param $target
		 * @param $full_settings
		 * @param $option
		 *
		 * @return mixed
		 */
		function reposition_option( $target, $full_settings, $option, $reposition_method = 'prepend' ) {
			$end_section = wp_list_filter( $full_settings, $target );
			if ( ! empty( $end_section ) ) {
				reset( $end_section );
				$end_section_key = key( $end_section );
				array_splice( $full_settings, $end_section_key, 0, $option );
			}

			return $full_settings;
		}

		/**
		 * Manages custom actions ( Social )
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		private function handle_custom_actions() {
			// Wishlist table actions
			add_action( Alg_WC_Wish_List_Actions::WISH_LIST_TABLE_BEFORE, array( $this, 'handle_social' ) );
			add_action( Alg_WC_Wish_List_Actions::WISH_LIST_TABLE_AFTER, array( $this, 'handle_social' ) );
		}

		/**
		 * Load social networks template ( Social )
		 *
		 * @version 3.4.7
		 * @since   1.0.0
		 */
		public function handle_social() {
			// The owner's tools are not shown on a shared list.
			if ( Alg_WC_Wish_List_Query_Vars::is_shared_view() ) {
				return;
			}

			// Check if user enabled social networks on admin
			$social_is_active = filter_var( get_option( Alg_WC_Wish_List_Settings_Social::OPTION_ENABLE, 'yes' ), FILTER_VALIDATE_BOOLEAN );
			if ( ! $social_is_active ) {
				return;
			}

			// Nobody can open a private list, so there is nothing to share.
			$view = Alg_WC_Wish_List_Query_Vars::get_view();
			if ( Alg_WC_Wish_List_Store::is_private( $view['owner'], $view['index'] ) ) {
				return;
			}

			// Possible positions to show social buttons
			$before = Alg_WC_Wish_List_Actions::WISH_LIST_TABLE_BEFORE;
			$after  = Alg_WC_Wish_List_Actions::WISH_LIST_TABLE_AFTER;

			// Positions where the user selected to show network buttons.
			$positions = get_option( Alg_WC_Wish_List_Settings_Social::OPTION_SHARE_POSITION, array( 'alg_wc_wl_table_before' ) );
			if ( ! is_array( $positions ) ) {
				return;
			}

			if (
				current_filter() == $before && array_search( $before, $positions ) !== false ||
				current_filter() == $after && array_search( $after, $positions ) !== false
			) {

				$link = wp_get_shortlink();
				if ( empty( $link ) ) {
					$link = trailingslashit( get_home_url() );
				}

				// Get current url with user id
				$wtab = $view['tab_id'];
				$url  = add_query_arg( array_filter( array(
					'p'                                        => Alg_WC_Wish_List_Page::get_wish_list_page_id(),
					Alg_WC_Wish_List_Query_Vars::USER          => Alg_WC_Wish_List_Query_Vars::get_share_code( Alg_WC_Wish_List_Store::current_owner() ),
					Alg_WC_Wish_List_Query_Vars::USER_UNLOGGED => is_user_logged_in() ? 0 : 1,
					'stab'                                     => $wtab > 0 ? Alg_WC_Wish_List_Query_Vars::crypt_user( $wtab ) : 0,
				) ), $link );

				// Title that will be passed on share links
				$title = get_the_title();

				$params = array(
					'share_txt' => __( 'Share', 'wish-list-for-woocommerce' ),
					'twitter'   => array(
						'active' => filter_var( get_option( Alg_WC_Wish_List_Settings_Social::OPTION_TWITTER, 'yes' ), FILTER_VALIDATE_BOOLEAN ),
						'url'    => add_query_arg( array(
							'url'  => urlencode( $url ),
							'text' => $title,
						), 'https://twitter.com/intent/tweet' )
					),
					'facebook'  => array(
						'active' => filter_var( get_option( Alg_WC_Wish_List_Settings_Social::OPTION_FACEBOOK, 'yes' ), FILTER_VALIDATE_BOOLEAN ),
						'url'    => add_query_arg( array(
							'u'     => urlencode( $url ),
							'title' => $title,
						), 'https://www.facebook.com/sharer/sharer.php' )
					),
					'copy'      => array(
						'active' => filter_var( get_option( Alg_WC_Wish_List_Settings_Social::OPTION_COPY, 'no' ), FILTER_VALIDATE_BOOLEAN ),
						'url'    => Alg_WC_Wish_List::get_url()
					),
				);
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted template HTML rendered by plugin/theme template loader.
				echo alg_wc_wl_locate_template( 'share.php', $params );
			}
		}

		/**
		 * should_enqueue_frontend_assets.
		 *
		 * Loads frontend assets only on pages that can display wishlist content.
		 *
		 * Can be overridden with the `alg_wc_wl_should_enqueue_frontend_assets` filter.
		 *
		 * @version 3.5.3
		 * @since   3.4.9
		 *
		 * @return bool
		 */
		private function should_enqueue_frontend_assets() {
			$should_enqueue = false;

			$mode = get_option( Alg_WC_Wish_List_Settings_General::OPTION_FRONTEND_ASSETS_LOADING_MODE, 'smart' );

			if ( 'all' === $mode ) {
				$should_enqueue = true;
			} elseif ( 'manual' === $mode ) {
				// Selected pages.
				$pages = get_option( Alg_WC_Wish_List_Settings_General::OPTION_FRONTEND_ASSETS_PAGES, Alg_WC_Wish_List_Settings_General::get_default_frontend_assets_pages() );
				if ( ! is_array( $pages ) ) {
					$pages = array();
				}
				if ( ! empty( $pages ) && is_page( $pages ) ) {
					$should_enqueue = true;
				}

				// Selected conditionals.
				if ( ! $should_enqueue ) {
					$conditionals = get_option( Alg_WC_Wish_List_Settings_General::OPTION_FRONTEND_ASSETS_CONDITIONALS, Alg_WC_Wish_List_Settings_General::get_default_frontend_assets_conditionals() );
					if ( ! is_array( $conditionals ) ) {
						$conditionals = array();
					}
					foreach ( $conditionals as $conditional ) {
						if ( $this->is_frontend_assets_conditional( $conditional ) ) {
							$should_enqueue = true;
							break;
						}
					}
				}
			} else {
				// Smart mode (default): only when wishlist content can be rendered.
				// The front page commonly displays product grids or a header icon, so it is always included.
				if ( $this->has_wishlist_content || is_front_page() || is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
					$should_enqueue = true;
				}

				// The nav-menu wishlist icon renders on every page by design.
				if ( ! $should_enqueue && 'yes' === get_option( Alg_WC_Wish_List_Settings_General::OPTION_WISH_LIST_NAV_MENU_ICON, 'no' ) ) {
					$should_enqueue = true;
				}

				if ( ! $should_enqueue ) {
					$post = get_post();
					if ( $post instanceof WP_Post ) {
						$shortcodes = array(
							Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST,
							Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST_COUNT,
							Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST_REMOVE_ALL_BTN,
							Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST_ICON,
							Alg_WC_Wish_List_Shortcodes::SHORTCODE_TOGGLE_ITEM_BTN,
							Alg_WC_Wish_List_Add_All_To_Cart::SHORTCODE_ADD_ALL_TO_CART_BTN,
							'alg_wc_wl_toggle_item',
							'alg_wc_wl_add_to_cart',
						);
						foreach ( $shortcodes as $shortcode ) {
							if ( has_shortcode( $post->post_content, $shortcode ) ) {
								$should_enqueue = true;
								break;
							}
						}
					}
				}
			}

			return apply_filters( 'alg_wc_wl_should_enqueue_frontend_assets', $should_enqueue );
		}

		/**
		 * Loads the assets for a template on a page where they were not expected, such as a page builder.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $file
		 * @param   array   $params
		 * @param   string  $path
		 *
		 * @return string
		 */
		public function load_assets_for_template( $file, $params, $path ) {
			// The window with the lists is on every page. It is not a reason to load the assets.
			if ( ! in_array( $path, array( 'alg_wc_wishlistmodal.php', 'email-template.php' ), true ) ) {
				$this->load_late_assets();
			}

			return $file;
		}

		/**
		 * Loads the assets for a wishlist shortcode in a widget, a block or a page builder.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $output
		 * @param   string  $tag
		 *
		 * @return string
		 */
		public function load_assets_for_shortcode( $output, $tag ) {
			if ( 0 === strpos( (string) $tag, 'alg_wc_wl' ) ) {
				$this->load_late_assets();
			}

			return $output;
		}

		/**
		 * Loads the assets when the wishlist is found on the page. Only with the smart loading.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		protected function load_late_assets() {
			if (
				$this->has_wishlist_content || is_admin() || wp_doing_ajax() || ! did_action( 'template_redirect' ) ||
				in_array( get_option( Alg_WC_Wish_List_Settings_General::OPTION_FRONTEND_ASSETS_LOADING_MODE, 'smart' ), array( 'all', 'manual' ), true )
			) {
				return;
			}
			$this->has_wishlist_content = true;
			if ( ! did_action( 'wp_enqueue_scripts' ) || doing_action( 'wp_enqueue_scripts' ) || wp_script_is( 'alg-wc-wish-list', 'enqueued' ) ) {
				return;
			}
			$this->enqueue_scripts();
			$this->localize_scripts();
			$this->enqueue_frontend_custom_style();
			$this->enqueue_frontend_scripts();
			do_action( 'alg_wc_wl_late_assets_loaded' );
		}

		/**
		 * is_frontend_assets_conditional.
		 *
		 * Evaluates a conditional slug from the "Frontend assets" > "Conditionals" setting.
		 *
		 * @version 3.5.1
		 * @since   3.5.1
		 *
		 * @param string $conditional Conditional slug.
		 *
		 * @return bool
		 */
		private function is_frontend_assets_conditional( $conditional ) {
			switch ( $conditional ) {
				case 'is_front_page':
					return is_front_page();
				case 'is_home':
					return is_home();
				case 'is_woocommerce':
					return function_exists( 'is_woocommerce' ) && is_woocommerce();
				case 'is_shop':
					return function_exists( 'is_shop' ) && is_shop();
				case 'is_product':
					return function_exists( 'is_product' ) && is_product();
				case 'is_product_category':
					return function_exists( 'is_product_category' ) && is_product_category();
				case 'is_product_tag':
					return function_exists( 'is_product_tag' ) && is_product_tag();
				case 'is_cart':
					return function_exists( 'is_cart' ) && is_cart();
				case 'is_checkout':
					return function_exists( 'is_checkout' ) && is_checkout();
				case 'is_account_page':
					return function_exists( 'is_account_page' ) && is_account_page();
				case 'is_page':
					return is_page();
				case 'is_singular':
					return is_singular();
				case 'is_archive':
					return is_archive();
				case 'is_search':
					return is_search();
				case 'is_404':
					return is_404();
			}

			return false;
		}

		/**
		 * Loads scripts and styles.
		 *
		 * @version 3.5.0
		 * @since   1.0.0
		 */
		function enqueue_scripts() {
			if ( ! $this->should_enqueue_frontend_assets() ) {
				return;
			}

			$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

			// Main css file.
			$css_file = 'assets/css/frontend' . $suffix . '.css';
			$css_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $css_file ) );
			wp_register_style( 'alg-wc-wish-list', ALG_WC_WL_URL . $css_file, array(), $css_ver );
			wp_enqueue_style( 'alg-wc-wish-list' );

			// Font awesome.
			$css_file         = $this->get_font_awesome_css_url();
			$font_awesome_opt = get_option( Alg_WC_Wish_List_Settings_General::OPTION_FONT_AWESOME, 'yes' );
			if ( filter_var( $font_awesome_opt, FILTER_VALIDATE_BOOLEAN ) !== false ) {
				if ( ! wp_script_is( 'alg-font-awesome' ) ) {
					wp_register_style( 'alg-font-awesome', $css_file, array(), $this->version );
					wp_enqueue_style( 'alg-font-awesome' );
				}
			}

			// Izitoast - A Notification plugin (http://izitoast.marcelodolce.com/)
			$js_file = 'assets/vendor/izitoast/js/iziToast.min.js';
			$js_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $js_file ) );
			wp_register_script( 'alg-wc-wish-list-izitoast', ALG_WC_WL_URL . $js_file, array( 'jquery' ), $js_ver, true );
			wp_enqueue_script( 'alg-wc-wish-list-izitoast' );
			$css_file = 'assets/vendor/izitoast/css/iziToast.min.css';
			$css_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $css_file ) );
			wp_register_style( 'alg-wc-wish-list-izitoast', ALG_WC_WL_URL . $css_file, array(), $css_ver );
			wp_enqueue_style( 'alg-wc-wish-list-izitoast' );

			// Main js file.
			$js_file = 'assets/js/frontend' . $suffix . '.js';
			$js_ver  = gmdate( "ymd-Gis", filemtime( ALG_WC_WL_DIR . $js_file ) );
			wp_register_script( 'alg-wc-wish-list', ALG_WC_WL_URL . $js_file, array( 'jquery' ), $js_ver, true );
			wp_enqueue_script( 'alg-wc-wish-list' );
		}

		/**
		 * get_font_awesome_css_url.
		 *
		 * Returns the Font Awesome stylesheet URL based on the configured source.
		 *
		 * @version 3.5.0
		 * @since   3.4.7
		 *
		 * @return string
		 */
		private function get_font_awesome_css_url() {
			$font_awesome_cdn_urls = array(
				'cdn'        => 'https://use.fontawesome.com/releases/v6.4.2/css/all.css',
				// jsDelivr's @6 alias always serves the latest 6.x release; use.fontawesome.com no longer provides a "latest" URL.
				'cdn_latest' => 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6/css/all.min.css',
			);
			$source = get_option( Alg_WC_Wish_List_Settings_General::OPTION_FONT_AWESOME_SOURCE, 'local' );
			if ( isset( $font_awesome_cdn_urls[ $source ] ) ) {
				return $font_awesome_cdn_urls[ $source ];
			}

			return ALG_WC_WL_URL . 'assets/vendor/fontawesome/css/all.min.css';
		}

		/**
		 * Manages wishlist buttons.
		 *
		 * @version 3.2.5
		 * @since   1.0.0
		 */
		private function handle_buttons() {
			$show_default_btn_single_product = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_DEFAULT_BTN_SINGLE_ENABLE, 'no' );
			if ( filter_var( $show_default_btn_single_product, FILTER_VALIDATE_BOOLEAN ) !== false ) {
				$default_btn_single_prod_position = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_DEFAULT_BTN_SINGLE_POSITION, 'woocommerce_single_product_summary' );
				$default_btn_single_prod_priority = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_DEFAULT_BTN_SINGLE_PRIORITY, 31 );
				add_action( sanitize_text_field( $default_btn_single_prod_position ), array(
					Alg_WC_Wish_List_Toggle_Btn::get_class_name(),
					'show_default_btn',
				), filter_var( $default_btn_single_prod_priority, FILTER_VALIDATE_INT ) );
			}

			$show_default_btn_loop_product = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_DEFAULT_BTN_LOOP_ENABLE, 'no' );
			if ( filter_var( $show_default_btn_loop_product, FILTER_VALIDATE_BOOLEAN ) !== false ) {
				$default_btn_loop_prod_position = 'woocommerce_after_shop_loop_item';
				$default_btn_loop_prod_priority = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_DEFAULT_BTN_LOOP_PRIORITY, 11 );
				add_action( $default_btn_loop_prod_position, array(
					Alg_WC_Wish_List_Toggle_Btn::get_class_name(),
					'show_default_btn',
				), filter_var( $default_btn_loop_prod_priority, FILTER_VALIDATE_INT ) );
			}

			$show_product_page_thumb_btn = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_BTN_SINGLE_ENABLE, 'yes' );
			if ( filter_var( $show_product_page_thumb_btn, FILTER_VALIDATE_BOOLEAN ) !== false ) {
				add_action( 'woocommerce_product_thumbnails', array(
					Alg_WC_Wish_List_Toggle_Btn::get_class_name(),
					'show_thumb_btn'
				), 21 );
			}

			$show_loop_page_thumb_btn = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_BTN_LOOP_ENABLE, 'yes' );
			if ( filter_var( $show_loop_page_thumb_btn, FILTER_VALIDATE_BOOLEAN ) !== false ) {
				$hook     = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_BTN_LOOP_POSITION, 'woocommerce_before_shop_loop_item' );
				$priority = get_option( Alg_WC_Wish_List_Settings_Buttons::OPTION_THUMB_BTN_LOOP_PRIORITY, 9 );
				add_action( esc_attr( $hook ), array(
					Alg_WC_Wish_List_Toggle_Btn::get_class_name(),
					'show_thumb_btn'
				), esc_attr( $priority ) );
			}
		}

		/**
		 * Manages Shortcodes
		 *
		 * @version 1.7.3
		 * @since   1.0.0
		 */
		private function handle_shortcodes() {
			add_shortcode( Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST, array( Alg_WC_Wish_List_Shortcodes::get_class_name(), 'sc_alg_wc_wl' ) );
			add_shortcode( Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST_COUNT, array( Alg_WC_Wish_List_Shortcodes::get_class_name(), 'sc_alg_wc_wl_counter' ) );
			add_shortcode( Alg_WC_Wish_List_Shortcodes::SHORTCODE_WISH_LIST_REMOVE_ALL_BTN, array( Alg_WC_Wish_List_Shortcodes::get_class_name(), 'sc_alg_wc_wl_remove_all_btn' ) );
		}

		/**
		 * Manages query vars
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function handle_query_vars( $vars ) {
			$vars[] = Alg_WC_Wish_List_Query_Vars::USER;
			$vars[] = Alg_WC_Wish_List_Query_Vars::USER_UNLOGGED;

			return $vars;
		}

		/**
		 * get_font_awesome_icon_class.
		 *
		 * @version 3.5.0
		 * @since   1.5.9
		 *
		 * @param $class
		 * @param $icon
		 *
		 * @return mixed|string
		 */
		public function get_font_awesome_icon_class( $class, $icon ) {
			switch ( $icon ) {
				case 'facebook':
					$class = 'fab fa-facebook-square';
					break;
				case 'twitter':
					// Both the bundled copy and the CDN are Font Awesome 6.4.2.
					$class = 'fa-brands fa-square-x-twitter';
					break;
				case 'google_plus':
					$class = 'fab fa-google-plus-square';
					break;
				case 'email':
					$class = 'fas fa-envelope-square';
					break;
				case 'copy':
					$class = 'fas fa-copy';
					break;
				case 'remove_btn':
					$class = 'fas fa-2x fa-times-circle';
					break;
			}

			return $class;
		}

		/**
		 * handle_responsive_script.
		 *
		 * @version 3.4.7
		 * @since   1.9.0
		 */
		function handle_responsive_script() {
			if ( ! $this->should_enqueue_frontend_assets() ) {
				return;
			}

			$php_to_js_data = array(
				'max_width'         => get_option( 'alg_wc_wl_responsiveness_max_width', 768 ),
				'max_height'        => get_option( 'alg_wc_wl_responsiveness_max_height', 400 ),
				'evaluation_method' => get_option( 'alg_wc_wl_responsiveness_evaluation_method', 'max_width_or_max_height' ),
			);

			?>
			<script>
				jQuery( document ).ready( function ( $ ) {
					let data = <?php echo wp_json_encode( $php_to_js_data );?>;
					let isMobile = false;
					$( window ).on( "load resize scroll", function () {
						if ( data.evaluation_method == 'max_width_or_max_height' ) {
							isMobile = $( window ).width() < data.max_width || $( window ).height() < data.max_height ? true : false;
						} else if ( data.evaluation_method == 'max_width_and_max_height' ) {
							isMobile = $( window ).width() < data.max_width && $( window ).height() < data.max_height ? true : false;
						}
						isMobile ? $( 'body' ).addClass( 'alg-wc-wl-responsive' ) : $( 'body' ).removeClass( 'alg-wc-wl-responsive' );
					} );
				} );
			</script>
			<?php if ( 'yes' === get_option( 'alg_wc_wl_multiple_wishlist_enabled', 'no' ) && wp_script_is( 'alg-wc-wish-list', 'enqueued' ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted template HTML rendered by plugin/theme template loader.
				echo alg_wc_wl_locate_template( 'alg_wc_wishlistmodal.php', array() );
			}
		}

		/**
		 * Handles stock alert.
		 *
		 * @version 2.0.1
		 * @since   1.3.2
		 */
		private function handle_stock_alert() {
			$stock_manager = new Alg_WC_Wish_List_Stock_Manager();
			$stock_manager->init();
		}

		/**
		 * Create widgets.
		 *
		 * @version 1.1.4
		 * @since   1.1.4
		 */
		public function create_widgets() {
			register_widget( 'Alg_WC_Wish_List_Widget_Link' );
		}

		/**
		 * get_free_version_filesystem_path.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 *
		 * @return mixed
		 */
		public function get_free_version_filesystem_path() {
			return $this->free_version_file_system_path;
		}

		/**
		 * set_free_version_filesystem_path.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 *
		 * @param   mixed  $free_version_file_system_path
		 */
		public function set_free_version_filesystem_path( $free_version_file_system_path ) {
			$this->free_version_file_system_path = $free_version_file_system_path;
		}


	}
}