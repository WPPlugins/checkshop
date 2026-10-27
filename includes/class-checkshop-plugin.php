<?php
/**
 * Plugin bootstrap and shared option helpers.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots the plugin components and holds the option helpers they share.
 */
final class CheckShop_Plugin {

	/**
	 * Default option values. Booleans use 'yes'/'no' like WooCommerce settings.
	 *
	 * @var array<string, string>
	 */
	const DEFAULTS = array(
		'checkshop_shop_domain'    => '',
		'checkshop_badge_enabled'  => 'yes',
		'checkshop_badge_position' => 'bottom-right',
		'checkshop_badge_pages'    => 'all',
		'checkshop_badge_variant'  => 'card',
		'checkshop_badge_size'     => 'md',
		'checkshop_badge_theme'    => 'light',
		'checkshop_badge_dismissable' => 'no',
		'checkshop_checkout_badge' => 'yes',
		'checkshop_api_key'        => '',
		'checkshop_auto_invite'    => 'no',
		'checkshop_invite_delay'   => '7',
		'checkshop_verify_code'    => '',
	);

	/**
	 * Activation: store defaults without overwriting existing settings.
	 */
	public static function activate() {
		foreach ( self::DEFAULTS as $key => $value ) {
			add_option( $key, $value );
		}
	}

	/**
	 * Declare compatibility with WooCommerce features.
	 */
	public static function declare_wc_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CHECKSHOP_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', CHECKSHOP_PLUGIN_FILE, true );
		}
	}

	/**
	 * Start the components once all plugins are loaded.
	 */
	public static function boot() {
		// Printed even without WooCommerce, so a saved code keeps working.
		add_action( 'wp_head', array( __CLASS__, 'print_verify_meta' ), 1 );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		CheckShop_Admin::init();
		CheckShop_Badge::init();
		CheckShop_Reviews::init();
		CheckShop_Reviews_Embed::init();
		CheckShop_Privacy::init();
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 */
	public static function missing_woocommerce_notice() {
		// Only on the Plugins screen, where WooCommerce can be activated.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! current_user_can( 'activate_plugins' ) || ! $screen || 'plugins' !== $screen->id ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		esc_html_e( 'CheckShop needs WooCommerce. Install and activate WooCommerce to use it.', 'checkshop' );
		echo '</p></div>';
	}

	/**
	 * Clean a CheckShop verification code: CheckShop issues lower-case hex.
	 *
	 * @param string $value Raw input, possibly the whole meta tag.
	 * @return string The code, or '' when there is none.
	 */
	public static function sanitize_verify_code( $value ) {
		$value = strtolower( trim( (string) $value ) );
		// Someone may paste the whole tag; keep only its content value.
		if ( preg_match( '/content\s*=\s*["\']([^"\']*)["\']/', $value, $match ) ) {
			$value = $match[1];
		}
		$value = preg_replace( '/[^a-f0-9]/', '', $value );
		return substr( $value, 0, 128 );
	}

	/**
	 * Print the verification tag CheckShop looks for on the home page when
	 * someone claims the shop profile with a site code.
	 */
	public static function print_verify_meta() {
		$code = self::sanitize_verify_code( self::option( 'checkshop_verify_code' ) );
		if ( '' === $code ) {
			return;
		}
		echo '<meta name="checkshop-verify" content="' . esc_attr( $code ) . '">' . "\n";
	}

	/**
	 * Read one of the plugin options, falling back to its default.
	 *
	 * @param string $key Option name.
	 * @return string
	 */
	public static function option( $key ) {
		$default = isset( self::DEFAULTS[ $key ] ) ? self::DEFAULTS[ $key ] : '';
		$value   = get_option( $key, $default );
		return is_scalar( $value ) ? (string) $value : $default;
	}

	/**
	 * Normalise a domain the way the CheckShop badge loader does:
	 * no scheme, no "www.", no path, lower case.
	 *
	 * @param string $value Raw domain or URL.
	 * @return string Clean host name, or '' when it is not a valid host.
	 */
	public static function sanitize_domain( $value ) {
		$value = strtolower( trim( (string) $value ) );
		$value = preg_replace( '#^[a-z][a-z0-9+.-]*://#', '', $value );
		$value = preg_replace( '#[/?\#:].*$#', '', $value );
		$value = preg_replace( '#^www\.#', '', $value );
		if ( ! preg_match( '/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/', $value ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * The site's own host name, as the default shop domain.
	 *
	 * @return string
	 */
	public static function site_domain() {
		return self::sanitize_domain( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/**
	 * The domain the trust mark is shown for: the configured override, or the
	 * site's own host.
	 *
	 * @return string
	 */
	public static function shop_domain() {
		$configured = self::sanitize_domain( self::option( 'checkshop_shop_domain' ) );
		return '' !== $configured ? $configured : self::site_domain();
	}

	/**
	 * Public CheckShop profile URL for the shop.
	 *
	 * @return string
	 */
	public static function profile_url() {
		return CHECKSHOP_APP_URL . '/shop/' . rawurlencode( self::shop_domain() );
	}
}
