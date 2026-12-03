<?php
/**
 * Black Friday sale page
 *
 * Holds the current sale (end date, discount, coupon) and adds its page under
 * the Timeline menu while the sale runs. The plugins-page link and the admin
 * notice read the same facts from here, so everything starts and ends together.
 *
 * To start the next sale: change END, DISCOUNT, UP_TO and COUPON below, and the
 * utm_campaign in dealPageInfo() (admin/utils/data.js).
 *
 * @package B_Timeline
 */

namespace BPTL\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\Deal' ) ) {

	class Deal {
		/**
		 * Admin page slug. The dashboard script is enqueued for it in BTimelineAdmin::admin_style().
		 */
		const SLUG = 'b-timeline-deal';

		/**
		 * Parent menu of the sale page.
		 */
		const PARENT = 'edit.php?post_type=btimeline';

		/**
		 * Last second of the sale.
		 */
		const END = '2026-12-07 23:59:59 UTC';

		/**
		 * Discount percentage.
		 */
		const DISCOUNT = 45;

		/**
		 * Bigger discount for lifetime plans, for the "up to" version of the sale; 0 turns it off.
		 * Set it to 60 and the sale reads "Up to 60%": lifetime plans get 60% off, yearly and monthly keep DISCOUNT.
		 */
		const UP_TO = 0;

		/**
		 * Coupon passed to the checkout.
		 */
		const COUPON = 'BFCM2026';

		/**
		 * Constructor.
		 * Registers the menu after the plugin's other submenus.
		 */
		public function __construct() {
			add_action( 'admin_menu', [ $this, 'adminMenu' ], 20 );
		}

		/**
		 * Unix timestamp of the end of the sale.
		 *
		 * @return int
		 */
		public static function endTime() {
			return (int) strtotime( self::END );
		}

		/**
		 * Whether the sale should be shown: it has not ended and the site is not on Pro.
		 * Timeline's Pro is Timeline Block Pro (tlgb_fs), so a working licence there,
		 * or the Pro plugin being active, hides the sale.
		 *
		 * @return bool
		 */
		public static function isActive() {
			if ( time() > self::endTime() ) {
				return false;
			}

			if ( function_exists( 'tlgb_fs' ) && tlgb_fs()->can_use_premium_code() ) {
				return false;
			}

			if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'timeline-block-block-pro/plugin.php' ) ) {
				return false;
			}

			return true;
		}

		/**
		 * Whether the "up to" version of the sale is on.
		 *
		 * @return bool
		 */
		public static function isUpTo() {
			return self::UP_TO > self::DISCOUNT;
		}

		/**
		 * The discount as it reads inside a sentence: "45%" or "up to 60%".
		 *
		 * @return string
		 */
		public static function offText() {
			return self::isUpTo()
				/* translators: %d: Lifetime discount percentage. */
				? sprintf( __( 'up to %d%%', 'b-timeline' ), self::UP_TO )
				/* translators: %d: Discount percentage. */
				: sprintf( __( '%d%%', 'b-timeline' ), self::DISCOUNT );
		}

		/**
		 * Address of the sale page in the admin area:
		 * edit.php?post_type=btimeline&page=b-timeline-deal
		 *
		 * @return string
		 */
		public static function url() {
			$base = false === strpos( self::PARENT, '.php' ) ? 'admin.php' : self::PARENT;

			return add_query_arg( 'page', self::SLUG, admin_url( $base ) );
		}

		/**
		 * Adds the sale submenu page.
		 *
		 * @return void
		 */
		public function adminMenu() {
			if ( ! self::isActive() ) {
				return;
			}

			$badge = self::isUpTo()
				/* translators: %d: Lifetime discount percentage. */
				? sprintf( __( 'UP TO %d%%', 'b-timeline' ), self::UP_TO )
				/* translators: %d: Discount percentage. */
				: sprintf( __( '%d%% OFF', 'b-timeline' ), self::DISCOUNT );

			add_submenu_page(
				self::PARENT,
				__( 'Black Friday Deal', 'b-timeline' ),
				esc_html__( 'Black Friday', 'b-timeline' ) . ' <span style="display:inline-block;margin-left:2px;padding:0 5px;border-radius:9px;background:#7047eb;color:#fff;font-size:9px;font-weight:700;line-height:17px;vertical-align:1px;">' . esc_html( $badge ) . '</span>',
				'manage_options',
				self::SLUG,
				[ $this, 'renderPage' ]
			);
		}

		/**
		 * Renders the container for the sale page React app.
		 *
		 * @return void
		 */
		public function renderPage() {
			$info = [
				'version'      => BPTL_VER,
				'endTime'      => self::endTime() * 1000,
				'discount'     => self::DISCOUNT,
				'upTo'         => self::isUpTo() ? self::UP_TO : 0,
				'coupon'       => self::COUPON,
				'dashboardUrl' => admin_url( 'edit.php?post_type=btimeline&page=dashboard#/welcome' ),
			];
			?>
			<div id='bptlDeal' data-info='<?php echo esc_attr( wp_json_encode( $info ) ); ?>'></div>
			<?php
		}
	}

	new Deal();
}
