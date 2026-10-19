<?php
/**
 * Removes the plugin's settings when it is deleted from the Plugins screen.
 *
 * Order notes and the invitation status stored on orders are kept, because
 * they are part of the order history.
 *
 * @package CheckShop
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$checkshop_options = array(
	'checkshop_shop_domain',
	'checkshop_badge_enabled',
	'checkshop_badge_position',
	'checkshop_badge_pages',
	'checkshop_badge_variant',
	'checkshop_badge_size',
	'checkshop_badge_theme',
	'checkshop_checkout_badge',
	'checkshop_api_key',
	'checkshop_auto_invite',
	'checkshop_invite_delay',
	'checkshop_shop_id',
	'checkshop_invite_statuses',
	'checkshop_verify_code',
);

foreach ( $checkshop_options as $checkshop_option ) {
	delete_option( $checkshop_option );
}

delete_transient( 'checkshop_connection_status' );

// Pending invitations: Action Scheduler (when WooCommerce is loaded) and
// WP-Cron events left by version 1.0.0.
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	// Hook and group together would only match actions without arguments,
	// so cancel by group and then by hook.
	as_unschedule_all_actions( '', array(), 'checkshop' );
	as_unschedule_all_actions( 'checkshop_send_invitation' );
}
wp_unschedule_hook( 'checkshop_send_invitation' );
wp_unschedule_hook( 'checkshop_send_pending_invites' );
