<?php
/**
 * Promotional Link in Installed Plugins List
 *
 * This file handles the promotional / discount link shown under the plugin name
 * in the WordPress "Installed Plugins" list (wp-admin/plugins.php).
 *
 * The end date, discount, Pro check and target page come from Deal
 * (inc/class-bptl-deal.php); change the sale there. Set ENABLED to false to
 * turn this link off on its own.
 *
 * @package B_Timeline
 */

namespace BPTL\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\BPTL_PromoLink' ) ) {

	class BPTL_PromoLink {

		/**
		 * ==============================================================
		 * CAMPAIGN CONFIGURATION (Easily edit here for future campaigns)
		 * ==============================================================
		 */

		/** Set to false to disable this promo link anytime */
		const ENABLED = true;

		/** Basename of this free plugin */
		private string $plugin_basename = '';

		public function __construct() {
			// 1. Hook specifically into this plugin's action links
			$this->plugin_basename = defined( 'BPTL_PLUGIN_BASENAME' )
				? BPTL_PLUGIN_BASENAME
				: plugin_basename( dirname( __DIR__ ) . '/b-titmeline.php' );

			$normalized_basename = function_exists( 'wp_normalize_path' )
				? wp_normalize_path( $this->plugin_basename )
				: str_replace( '\\', '/', $this->plugin_basename );

			add_filter( 'plugin_action_links_' . $this->plugin_basename, [ $this, 'add_promo_action_link' ], 99 );
			add_filter( 'network_admin_plugin_action_links_' . $this->plugin_basename, [ $this, 'add_promo_action_link' ], 99 );

			if ( $normalized_basename !== $this->plugin_basename ) {
				add_filter( 'plugin_action_links_' . $normalized_basename, [ $this, 'add_promo_action_link' ], 99 );
				add_filter( 'network_admin_plugin_action_links_' . $normalized_basename, [ $this, 'add_promo_action_link' ], 99 );
			}

			// 2. Generic fallback hook to guarantee it matches this free plugin
			add_filter( 'plugin_action_links', [ $this, 'filter_generic_action_links' ], 99, 4 );
			add_filter( 'network_admin_plugin_action_links', [ $this, 'filter_generic_action_links' ], 99, 4 );
		}

		/**
		 * Check if promotion is currently active
		 *
		 * @return bool
		 */
		public function is_promo_active(): bool {
			if ( ! self::ENABLED ) {
				return false;
			}

			// Only while the sale runs and the site is not on Pro
			return Deal::isActive();
		}

		/**
		 * Generate HTML markup for the promo link: opens the sale page in the same tab
		 *
		 * @return string
		 */
		private function get_promo_html(): string {
			return sprintf(
				'<a href="%s" style="%s">%s</a>',
				esc_url( Deal::url() ),
				'color: #dc2626; font-weight: 700;',
				esc_html( sprintf(
					/* translators: %s: The discount, e.g. "45%" or "up to 60%". */
					__( 'Get Pro Now and Save %s in this BFCM!', 'b-timeline' ),
					Deal::offText()
				) )
			);
		}

		/**
		 * Add promotional link to the specific plugin action links row
		 *
		 * @param array $links Existing plugin row action links.
		 * @return array
		 */
		public function add_promo_action_link( $links ): array {
			if ( ! is_array( $links ) ) {
				$links = [];
			}

			if ( ! $this->is_promo_active() ) {
				return $links;
			}

			if ( ! isset( $links['bptl_bfcm_promo'] ) ) {
				$links['bptl_bfcm_promo'] = $this->get_promo_html();
			}

			return $links;
		}

		/**
		 * Fallback filter: Inspects plugin rows and appends promo link ONLY for this Free plugin
		 *
		 * @param array  $actions     Current action links.
		 * @param string $plugin_file Plugin basename path.
		 * @param array  $plugin_data Plugin metadata header array.
		 * @param string $context     Context ('all', 'active', etc.).
		 * @return array
		 */
		public function filter_generic_action_links( $actions, $plugin_file, $plugin_data = null, $context = null ): array {
			if ( ! is_array( $actions ) ) {
				$actions = [];
			}

			if ( ! $this->is_promo_active() ) {
				return $actions;
			}

			if ( isset( $actions['bptl_bfcm_promo'] ) ) {
				return $actions;
			}

			$normalized_current = function_exists( 'wp_normalize_path' )
				? wp_normalize_path( $plugin_file )
				: str_replace( '\\', '/', $plugin_file );

			$normalized_target = function_exists( 'wp_normalize_path' )
				? wp_normalize_path( $this->plugin_basename )
				: str_replace( '\\', '/', $this->plugin_basename );

			// Strictly exclude Pro plugin row
			if ( false !== stripos( $normalized_current, '-pro/' ) || false !== stripos( $normalized_current, '_pro/' ) || false !== stripos( $normalized_current, '-premium' ) ) {
				return $actions;
			}

			// Check direct match
			$is_match = ( $normalized_current === $normalized_target );

			// Check folder match for free timeline plugin
			if ( ! $is_match && 'b-timeline/b-titmeline.php' === $normalized_current ) {
				$is_match = true;
			}

			// Inspect metadata title / TextDomain as fallback
			if ( ! $is_match && is_array( $plugin_data ) ) {
				$text_domain = $plugin_data['TextDomain'] ?? '';
				$name        = $plugin_data['Name'] ?? '';
				if ( 'b-timeline' === $text_domain && false === stripos( $name, 'Pro' ) ) {
					$is_match = true;
				}
			}

			if ( $is_match ) {
				$actions['bptl_bfcm_promo'] = $this->get_promo_html();
			}

			return $actions;
		}
	}

	new BPTL_PromoLink();
}
