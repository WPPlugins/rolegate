<?php
/**
 * A one-time, dismissible request for a WordPress.org review.
 *
 * Shown only to users who can manage WooCommerce, only on the Dashboard, Plugins
 * and WooCommerce settings screens, and only after the plugin has been in use for
 * a while. "Maybe later" hides it for a few weeks; "Leave a review" and
 * "Don't ask again" hide it for good for that user.
 *
 * @package Zeejay_Payment_Methods_By_Role
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request notice.
 */
final class ZJSPM_Review_Notice {

	const INSTALLED_OPTION = 'zjspm_installed_at';
	const META_DISMISSED   = 'zjspm_review_dismissed';
	const META_SNOOZED     = 'zjspm_review_snoozed_until';
	const ACTION           = 'zjspm_review';
	const REVIEW_URL       = 'https://wordpress.org/support/plugin/rolegate/reviews/#new-post';

	/**
	 * Boot hooks.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( __CLASS__, 'remember_install_date' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_action' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
	}

	/**
	 * Days of use before the notice first shows.
	 *
	 * @return int
	 */
	private static function delay_days() {
		/**
		 * Filter how many days after install the review request first shows.
		 *
		 * @param int $days Days.
		 */
		return max( 0, (int) apply_filters( 'zjspm_review_notice_delay_days', 7 ) );
	}

	/**
	 * Store the first time the plugin ran in the admin (also covers sites that
	 * installed an earlier version, which start counting from this update).
	 */
	public static function remember_install_date() {
		if ( ! get_option( self::INSTALLED_OPTION ) ) {
			add_option( self::INSTALLED_OPTION, time(), '', false );
		}
	}

	/**
	 * Handle the notice's links.
	 */
	public static function handle_action() {
		if ( ! isset( $_GET[ self::ACTION ], $_GET['_wpnonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), self::ACTION ) ) {
			return;
		}
		$choice  = sanitize_key( wp_unslash( $_GET[ self::ACTION ] ) );
		$user_id = get_current_user_id();

		if ( 'later' === $choice ) {
			update_user_meta( $user_id, self::META_SNOOZED, time() + 21 * DAY_IN_SECONDS );
		} elseif ( in_array( $choice, array( 'review', 'never' ), true ) ) {
			update_user_meta( $user_id, self::META_DISMISSED, 1 );
		} else {
			return;
		}

		if ( 'review' === $choice ) {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed wordpress.org URL.
			wp_redirect( self::REVIEW_URL );
			exit;
		}
		wp_safe_redirect( remove_query_arg( array( self::ACTION, '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Whether the notice should show on this screen for this user.
	 *
	 * @return bool
	 */
	private static function should_show() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'woocommerce_page_wc-settings' ), true ) ) {
			return false;
		}
		$installed = (int) get_option( self::INSTALLED_OPTION, 0 );
		if ( ! $installed || time() - $installed < self::delay_days() * DAY_IN_SECONDS ) {
			return false;
		}
		$user_id = get_current_user_id();
		if ( get_user_meta( $user_id, self::META_DISMISSED, true ) ) {
			return false;
		}
		$snoozed = (int) get_user_meta( $user_id, self::META_SNOOZED, true );
		return $snoozed <= time();
	}

	/**
	 * Link for one of the notice's choices.
	 *
	 * @param string $choice review|later|never.
	 * @return string
	 */
	private static function link( $choice ) {
		return wp_nonce_url( add_query_arg( self::ACTION, $choice ), self::ACTION );
	}

	/**
	 * Render the notice.
	 */
	public static function render() {
		if ( ! self::should_show() ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p>
				<?php esc_html_e( 'Is RoleGate working well for your store? A quick review on WordPress.org helps other store owners find it.', 'rolegate' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::link( 'review' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'rolegate' ); ?></a>
				<a class="button" href="<?php echo esc_url( self::link( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'rolegate' ); ?></a>
				<a href="<?php echo esc_url( self::link( 'never' ) ); ?>" style="margin-left:8px"><?php esc_html_e( "Don't ask again", 'rolegate' ); ?></a>
			</p>
		</div>
		<?php
	}
}
