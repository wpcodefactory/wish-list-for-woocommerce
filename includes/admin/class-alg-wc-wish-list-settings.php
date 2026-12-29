<?php
/**
 * Wishlist for WooCommerce - Settings
 *
 * @version 4.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) )
	exit; // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Wish_List_Settings' ) ) :

	class Alg_WC_Wish_List_Settings extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 */
		function __construct() {
			$this->id    = 'alg_wc_wish_list';
			$this->label = __( 'Wishlist', 'wish-list-for-woocommerce' );
			parent::__construct();

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_assets' ), 20 );

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Output.
			add_action( 'woocommerce_admin_field_alg_wc_wl_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_wl_card_end', array( $this, 'output_card_end' ) );
			add_action( 'woocommerce_admin_field_alg_wc_wl_pro_card', array( $this, 'output_pro_card' ) );
		}

		/**
		 * enqueue_settings_assets.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   string  $hook
		 */
		public function enqueue_settings_assets( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}
			wp_enqueue_style(
				'alg-wc-wl-admin-settings',
				ALG_WC_WL_URL . 'assets/css/admin-settings.css',
				array(),
				alg_wc_wish_list()->version . '.' . filemtime( ALG_WC_WL_DIR . 'assets/css/admin-settings.css' ) // Caches must not serve an older file.
			);
			wp_register_script( 'alg-wc-wl-admin-settings', false, array( 'jquery' ), alg_wc_wish_list()->version, true );
			wp_enqueue_script( 'alg-wc-wl-admin-settings' );
			wp_add_inline_script( 'alg-wc-wl-admin-settings', "jQuery( function ( $ ) {
				// On a phone the open tab must be in view.
				$( '.alg-wc-wl-admin-header nav' ).each( function () {
					var current = this.querySelector( '.current' );
					if ( current && this.scrollWidth > this.clientWidth ) {
						var a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
						this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
					}
				} );
			} );" );
			if ( ! $this->is_free() ) {
				return;
			}
			// Options that are only in Pro.
			$badge = '<a class="alg-wc-wl-admin-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Pro', 'wish-list-for-woocommerce' ) . '</a>';
			wp_add_inline_script( 'alg-wc-wl-admin-settings', 'jQuery( function ( $ ) {
				$( ".alg-wc-wl-admin-card:not(.is-pro) .form-table tr" ).has( "td :disabled" ).each( function () {
					$( this ).children( "th" ).append( " ", ' . wp_json_encode( $badge ) . ' );
				} );
			} );' );
		}

		/**
		 * If this is the free version.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public function is_free() {
			return true === apply_filters( 'alg_wc_wishlist_settings', true );
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public function is_plugin_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Output the bar at the top of the settings: logo, name, version, links and sections.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			global $current_section;

			$this->remove_library_title();

			$sections = $this->get_sections();
			$has_tabs = ( count( $sections ) > 1 );
			$groups   = $this->get_section_groups( $sections );
			$current  = array();
			foreach ( $groups as $group ) {
				if ( isset( $group['sections'][ (string) $current_section ] ) ) {
					$current = $group;
				}
			}
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-wl-admin-header wpfam-woocommerce-layout__header<?php echo ( $has_tabs ? ' has-tabs' : '' ); ?>">
				<div class="alg-wc-wl-admin-header__top">
					<img src="<?php echo esc_url( ALG_WC_WL_URL . 'assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-wl-admin-header__name">
						<h1><?php esc_html_e( 'Wishlist for WooCommerce', 'wish-list-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'wish-list-for-woocommerce' ), alg_wc_wish_list()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-wl-admin-header__links">
						<a href="https://wpfactory.com/docs/wish-list-woocommerce/" target="_blank"><?php esc_html_e( 'Documentation', 'wish-list-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'wish-list-for-woocommerce' ); ?></a>
					</div>
				</div>
				<?php if ( $has_tabs ) : ?>
					<nav class="alg-wc-wl-admin-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wish-list-for-woocommerce' ); ?>">
						<?php foreach ( $groups as $group ) : ?>
							<a href="<?php echo esc_url( $this->get_section_url( key( $group['sections'] ) ) ); ?>"<?php echo ( $group === $current ? ' class="current" aria-current="' . ( count( $group['sections'] ) > 1 ? 'true' : 'page' ) . '"' : '' ); ?>><?php echo esc_html( $group['title'] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php if ( $current && count( $current['sections'] ) > 1 ) : ?>
						<nav class="alg-wc-wl-admin-header__subtabs" aria-label="<?php echo esc_attr( $current['title'] ); ?>">
							<?php foreach ( $current['sections'] as $id => $label ) : ?>
								<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( (string) $id === (string) $current_section ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get URL of a settings section.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $id Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $id ) {
			return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) );
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output card start.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-wl-admin-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Output a card that is only in the Pro version.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_card( $field ) {
			?>
			<div class="alg-wc-wl-admin-card is-pro">
				<div class="alg-wc-wl-admin-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-wl-admin-pro-badge"><?php esc_html_e( 'Pro', 'wish-list-for-woocommerce' ); ?></span></h2>
						<?php if ( '' !== $field['desc'] ) : ?>
							<p><?php echo esc_html( $field['desc'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'wish-list-for-woocommerce' ); ?></a>
				</div>
				<?php if ( ! empty( $field['rows'] ) ) : ?>
					<table class="form-table">
						<?php foreach ( $field['rows'] as $title => $desc ) : ?>
							<tr>
								<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
								<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * The sections are tabs in the header.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @see Alg_WC_Wish_List_Settings::output_header()
		 */
		public function output_sections() {}

		/**
		 * Returns the tabs of the header. A section that is not in a group gets its own tab.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param   array  $sections
		 *
		 * @return array
		 */
		public function get_section_groups( $sections ) {
			$titles = array(
				'lists'  => __( 'Lists', 'wish-list-for-woocommerce' ),
				'look'   => __( 'Look and texts', 'wish-list-for-woocommerce' ),
				'emails' => __( 'Emails', 'wish-list-for-woocommerce' ),
				'tools'  => __( 'Tools', 'wish-list-for-woocommerce' ),
			);

			/**
			 * Filters which tab of the header a section belongs to.
			 *
			 * @since 4.0.0
			 */
			$section_groups = apply_filters( 'alg_wc_wl_section_groups', array(
				'wish_list'     => 'lists',
				'social'        => 'lists',
				'shortcodes'    => 'lists',
				'buttons'       => 'look',
				'notification'  => 'look',
				'style'         => 'look',
				'texts'         => 'look',
				'registry'      => 'lists',
				'emails'        => 'emails',
				'admin'         => 'tools',
				'compatibility' => 'tools',
				'advanced'      => 'tools',
			) );

			$groups = array();
			foreach ( $sections as $id => $label ) {
				$group = isset( $section_groups[ $id ], $titles[ $section_groups[ $id ] ] ) ? $section_groups[ $id ] : '';
				$key   = '' !== $group ? 'group_' . $group : 'section_' . $id;
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'title'    => '' !== $group ? $titles[ $group ] : $label,
						'sections' => array(),
					);
				}
				$groups[ $key ]['sections'][ $id ] = $label;
			}

			return $groups;
		}

		/**
		 * Prints each group of settings as a card. The settings themselves are not changed.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output() {
			global $current_section;
			if ( has_action( 'alg_wc_wl_output_section_' . $current_section ) ) {
				// A page with buttons of its own.
				$GLOBALS['hide_save_button'] = true;
				echo '<div class="alg-wc-wl-admin"><div class="alg-wc-wl-admin-main">';
				do_action( 'alg_wc_wl_output_section_' . $current_section );
				echo '</div></div>';
				return;
			}
			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_wl_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_wl_card_end' );
				}
			}
			$pro_box = apply_filters( 'alg_wc_wishlist_settings', $this->get_pro_box_html() );
			$pro_box = is_string( $pro_box ) ? $pro_box : '';

			echo '<div class="alg-wc-wl-admin' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-wl-admin-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * get_pro_url.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/wish-list-woocommerce/';
		}

		/**
		 * Returns the "Do more with Pro" box.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Gift registries for weddings, birthdays and new babies', 'wish-list-for-woocommerce' ),
				__( 'Offers for the customers who saved a product', 'wish-list-for-woocommerce' ),
				__( 'Price alerts, chosen by the customer', 'wish-list-for-woocommerce' ),
				__( 'Emails for sales, low stock and forgotten lists', 'wish-list-for-woocommerce' ),
				__( 'See your most wanted products and what they sold', 'wish-list-for-woocommerce' ),
				__( 'Sort lists by dragging, copy lists and import them', 'wish-list-for-woocommerce' ),
			);

			return '<div class="alg-wc-wl-admin-card alg-wc-wl-admin-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'wish-list-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'wish-list-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * get_settings.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		function get_settings() {
			global $current_section;

			return apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() );
		}


	}

endif;
