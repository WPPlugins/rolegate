<?php
/**
 * WooCommerce > Settings > Payment Methods by Role tab.
 *
 * @package Zeejay_Payment_Methods_By_Role
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ZJSPM_Settings' ) ) :

	/**
	 * Settings page: a grid of payment methods (rows) and roles (columns).
	 */
	class ZJSPM_Settings extends WC_Settings_Page {

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id    = 'zjspm';
			$this->label = __( 'Payment Methods by Role', 'rolegate' );
			parent::__construct();
		}

		/**
		 * All payment methods, enabled or not.
		 *
		 * @return WC_Payment_Gateway[]
		 */
		private function gateways() {
			return WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		}

		/**
		 * Render the grid.
		 */
		public function output() {
			$gateways = $this->gateways();
			$roles    = ZJSPM_Plugin::roles();
			$denied   = ZJSPM_Plugin::denied();

			echo '<h2>' . esc_html__( 'Payment methods by user role', 'rolegate' ) . '</h2>';
			echo '<p>' . esc_html__( 'Untick a box to hide that payment method from that role at checkout. Everything is allowed until you untick it. Customers with several roles can use a payment method if any of their roles can.', 'rolegate' ) . '</p>';

			$this->output_warnings( $gateways, $roles );

			if ( ! $gateways ) {
				echo '<p>' . esc_html__( 'No payment methods found.', 'rolegate' ) . '</p>';
				return;
			}
			?>
			<div style="overflow-x:auto;max-width:100%">
			<table class="widefat striped zjspm-grid" style="width:auto">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Payment method', 'rolegate' ); ?></th>
						<?php foreach ( $roles as $label ) : ?>
							<th scope="col" style="text-align:center"><?php echo esc_html( $label ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $gateways as $id => $gateway ) : ?>
						<?php
						$blocked = isset( $denied[ $id ] ) ? (array) $denied[ $id ] : array();
						$title   = wp_strip_all_tags( $gateway->get_method_title() ? $gateway->get_method_title() : $gateway->get_title() );
						?>
						<tr>
							<th scope="row">
								<?php echo esc_html( $title ); ?>
								<?php if ( 'yes' !== $gateway->enabled ) : ?>
									<br><span class="description"><?php esc_html_e( '(turned off in WooCommerce > Settings > Payments)', 'rolegate' ); ?></span>
								<?php endif; ?>
							</th>
							<?php foreach ( $roles as $role => $label ) : ?>
								<td style="text-align:center">
									<input type="hidden" name="zjspm_seen[<?php echo esc_attr( $id ); ?>][<?php echo esc_attr( $role ); ?>]" value="1">
									<input type="checkbox"
										name="zjspm_allow[<?php echo esc_attr( $id ); ?>][<?php echo esc_attr( $role ); ?>]"
										value="1"
										<?php checked( ! in_array( $role, $blocked, true ) ); ?>
										aria-label="<?php echo esc_attr( sprintf( /* translators: 1: payment method, 2: role */ __( '%1$s for %2$s', 'rolegate' ), $title, $label ) ); ?>">
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php
			/**
			 * Fires after the grid. Extensions add their own settings here.
			 */
			do_action( 'zjspm_settings_after_grid' );
		}

		/**
		 * Warn about roles left with no enabled payment method.
		 *
		 * @param WC_Payment_Gateway[] $gateways Gateways.
		 * @param array                $roles    Roles.
		 */
		private function output_warnings( $gateways, $roles ) {
			$enabled = array_filter(
				$gateways,
				function ( $gateway ) {
					return 'yes' === $gateway->enabled;
				}
			);
			if ( ! $enabled ) {
				return;
			}
			$stuck = array();
			foreach ( $roles as $role => $label ) {
				$any = false;
				foreach ( array_keys( $enabled ) as $id ) {
					if ( ZJSPM_Plugin::is_allowed( (string) $id, array( $role ) ) ) {
						$any = true;
						break;
					}
				}
				if ( ! $any ) {
					$stuck[] = $label;
				}
			}
			if ( $stuck ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html(
					sprintf(
						/* translators: %s: list of roles */
						__( 'These roles have no payment method they can use, so they can\'t check out: %s', 'rolegate' ),
						implode( ', ', $stuck )
					)
				) . '</p></div>';
			}
		}

		/**
		 * Save the grid. WooCommerce checks the settings nonce before calling this.
		 */
		public function save() {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WC_Admin_Settings::save().
			$seen  = isset( $_POST['zjspm_seen'] ) && is_array( $_POST['zjspm_seen'] ) ? wp_unslash( $_POST['zjspm_seen'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys sanitized below.
			$allow = isset( $_POST['zjspm_allow'] ) && is_array( $_POST['zjspm_allow'] ) ? wp_unslash( $_POST['zjspm_allow'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys sanitized below.
			// phpcs:enable

			$gateways = $this->gateways();
			$roles    = ZJSPM_Plugin::roles();
			$denied   = ZJSPM_Plugin::denied();

			foreach ( $seen as $gateway_id => $role_keys ) {
				$gateway_id = sanitize_text_field( (string) $gateway_id ); // Keep case: some gateway ids use capitals.
				if ( ! isset( $gateways[ $gateway_id ] ) || ! is_array( $role_keys ) ) {
					continue;
				}
				$blocked = array();
				foreach ( array_keys( $role_keys ) as $role ) {
					$role = sanitize_text_field( (string) $role );
					if ( isset( $roles[ $role ] ) && empty( $allow[ $gateway_id ][ $role ] ) ) {
						$blocked[] = $role;
					}
				}
				if ( $blocked ) {
					$denied[ $gateway_id ] = $blocked;
				} else {
					unset( $denied[ $gateway_id ] );
				}
			}
			update_option( ZJSPM_OPTION, $denied, false );

			/**
			 * Fires after the grid is saved. Extensions save their own settings here.
			 */
			do_action( 'zjspm_settings_saved' );
		}
	}

endif;

return new ZJSPM_Settings();
