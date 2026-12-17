<?php
/**
 * Plugin Name:       CheckShop
 * Plugin URI:        https://checkshop.eu/docs/woocommerce
 * Description:       Shows the CheckShop trust mark and your latest CheckShop reviews on your WooCommerce store, and can send CheckShop review invitations after completed orders.
 * Version:           1.2.4
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            CheckShop.eu
 * Author URI:        https://checkshop.eu
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       checkshop
 * WC requires at least: 8.0
 * WC tested up to:   11.2
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version 1.0.0 was distributed as "checkshop-woocommerce" and declares the
// same classes. If it is still active, stop here instead of failing.
if ( defined( 'CHECKSHOP_VERSION' ) || class_exists( 'CheckShop_Admin', false ) ) {
	add_action( 'admin_notices', 'checkshop_old_version_notice' );
	return;
}

/**
 * Notice shown while the old 1.0.0 plugin is still active.
 */
function checkshop_old_version_notice() {
	// Only on the Plugins screen, where the old copy can be deactivated.
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! current_user_can( 'activate_plugins' ) || ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-error"><p>';
	esc_html_e( 'An older copy of the CheckShop plugin ("CheckShop.eu — Trust Badge & Reviews") is still active. Deactivate and delete it under Plugins; your settings are kept.', 'checkshop' );
	echo '</p></div>';
}

define( 'CHECKSHOP_VERSION', '1.2.4' );
define( 'CHECKSHOP_PLUGIN_FILE', __FILE__ );
define( 'CHECKSHOP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CHECKSHOP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CHECKSHOP_APP_URL', 'https://checkshop.eu' );
define( 'CHECKSHOP_API_BASE', CHECKSHOP_APP_URL . '/api/v1' );

require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-plugin.php';
require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-api.php';
require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-admin.php';
require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-badge.php';
require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-reviews.php';
require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-reviews-embed.php';
require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-privacy.php';

register_activation_hook( __FILE__, array( 'CheckShop_Plugin', 'activate' ) );

add_action( 'before_woocommerce_init', array( 'CheckShop_Plugin', 'declare_wc_compatibility' ) );
add_action( 'plugins_loaded', array( 'CheckShop_Plugin', 'boot' ) );
