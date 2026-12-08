<?php
/**
 * Plugin Name:       RoleGate – Payment Methods by User Role for WooCommerce
 * Description:       Choose which payment methods each user role can use at checkout. For example, invoice or bank transfer for wholesale customers, cards only for guests. Works on the Checkout block and the classic checkout.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Zeejay Studio
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rolegate
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package Zeejay_Payment_Methods_By_Role
 */

defined( 'ABSPATH' ) || exit;

define( 'ZJSPM_VERSION', '1.0.0' );
define( 'ZJSPM_OPTION', 'zjspm_denied' );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			// Rules run on the server through woocommerce_available_payment_gateways, which the Checkout block uses too.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Main plugin class.
 */
final class ZJSPM_Plugin {

	/**
	 * Role key used for visitors who are not logged in.
	 */
	const GUEST = 'zjspm_guest';

	/**
	 * Boot hooks.
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'woocommerce_available_payment_gateways', array( __CLASS__, 'filter_gateways' ), 100 );
		add_filter( 'woocommerce_get_settings_pages', array( __CLASS__, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );

		require_once __DIR__ . '/includes/class-zjspm-review-notice.php';
		ZJSPM_Review_Notice::init();

		/**
		 * Fires after RoleGate has loaded. Extensions hook in here.
		 */
		do_action( 'zjspm_loaded' );
	}

	/**
	 * Register the settings tab.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public static function add_settings_page( $pages ) {
		$pages[] = require __DIR__ . '/includes/class-zjspm-settings.php';
		return $pages;
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=zjspm' );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', 'rolegate' ) . '</a>' );
		return $links;
	}

	/**
	 * Saved rules: gateway id => role keys that may NOT use it.
	 *
	 * Roles are allowed unless listed, so new payment methods and new roles
	 * work for everyone until the store owner restricts them.
	 *
	 * @return array<string, string[]>
	 */
	public static function denied() {
		$saved = get_option( ZJSPM_OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Roles shown in the settings, including the guest pseudo-role.
	 *
	 * @return array<string, string> key => label
	 */
	public static function roles() {
		$roles = array( self::GUEST => __( 'Guests (not logged in)', 'rolegate' ) );
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$roles[ $key ] = translate_user_role( $name );
		}
		/**
		 * Filter the roles shown in the settings.
		 *
		 * @param array $roles key => label.
		 */
		return (array) apply_filters( 'zjspm_roles', $roles );
	}

	/**
	 * Role keys of the current visitor.
	 *
	 * @return string[]
	 */
	public static function current_roles() {
		$roles = array();
		if ( is_user_logged_in() ) {
			$user  = wp_get_current_user();
			$roles = array_values( (array) $user->roles );
		}
		if ( ! $roles ) {
			$roles = array( self::GUEST );
		}
		/**
		 * Filter the role keys used to decide which payment methods the visitor can use.
		 *
		 * @param string[] $roles Role keys.
		 */
		return (array) apply_filters( 'zjspm_current_roles', $roles );
	}

	/**
	 * Whether someone with these roles may use a payment method.
	 * A visitor with several roles may use it if any of their roles may.
	 *
	 * @param string   $gateway_id Gateway id.
	 * @param string[] $roles      Role keys.
	 * @return bool
	 */
	public static function is_allowed( $gateway_id, array $roles ) {
		$denied  = self::denied();
		$blocked = isset( $denied[ $gateway_id ] ) ? (array) $denied[ $gateway_id ] : array();
		$allowed = ! $blocked || (bool) array_diff( $roles, $blocked );
		/**
		 * Filter whether a payment method is available to the visitor.
		 *
		 * @param bool     $allowed    Whether it is allowed.
		 * @param string   $gateway_id Gateway id.
		 * @param string[] $roles      Visitor's role keys.
		 */
		return (bool) apply_filters( 'zjspm_is_allowed', $allowed, $gateway_id, $roles );
	}

	/**
	 * Remove payment methods the visitor's role may not use.
	 *
	 * WooCommerce uses this list to show payment methods on the classic checkout,
	 * the Checkout block and the pay-for-order page, and to validate the chosen
	 * method when an order is placed, so a hidden method can't be used either.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public static function filter_gateways( $gateways ) {
		if ( ! is_array( $gateways ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $gateways;
		}
		$roles = self::current_roles();
		foreach ( array_keys( $gateways ) as $id ) {
			if ( ! self::is_allowed( (string) $id, $roles ) ) {
				unset( $gateways[ $id ] );
			}
		}
		return $gateways;
	}
}

add_action( 'plugins_loaded', array( 'ZJSPM_Plugin', 'init' ) );
