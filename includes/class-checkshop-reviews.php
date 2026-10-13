<?php
/**
 * CheckShop review invitations.
 *
 * When an order is completed and invitations are switched on, an invitation
 * is scheduled with Action Scheduler (bundled with WooCommerce) after the
 * configured delay. When it runs, the customer's name, e-mail address and
 * order number are sent to POST https://checkshop.eu/api/v1/invitations.
 * CheckShop then e-mails the customer a review link.
 *
 * The CheckShop server decides whether the shop's plan includes invitations
 * and how many; this plugin shows whatever the server answers.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schedules and sends review invitations and shows their status per order.
 */
class CheckShop_Reviews {

	const ACTION = 'checkshop_send_invitation';
	const GROUP  = 'checkshop';

	const META_SENT      = '_checkshop_invite_sent';
	const META_SCHEDULED = '_checkshop_invite_scheduled';
	const META_ERROR     = '_checkshop_invite_error';
	const META_ID        = '_checkshop_invite_id';
	const META_URL       = '_checkshop_review_url';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'schedule_invitation' ), 10, 1 );

		// Runs from Action Scheduler, and from WP-Cron events scheduled by 1.0.0.
		add_action( self::ACTION, array( __CLASS__, 'send_invitation' ), 10, 1 );

		add_action( 'add_meta_boxes', array( __CLASS__, 'add_order_meta_box' ), 10, 2 );
		add_action( 'admin_post_checkshop_manual_invite', array( __CLASS__, 'handle_manual_invite' ) );
		add_action( 'admin_notices', array( __CLASS__, 'manual_invite_notice' ) );
	}

	/**
	 * Schedule an invitation for a completed order.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function schedule_invitation( $order_id ) {
		if ( 'yes' !== CheckShop_Plugin::option( 'checkshop_auto_invite' ) ) {
			return;
		}
		if ( '' === trim( CheckShop_Plugin::option( 'checkshop_api_key' ) ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( self::META_SENT ) || $order->get_meta( self::META_SCHEDULED ) ) {
			return;
		}

		$delay_days = min( 30, max( 0, absint( CheckShop_Plugin::option( 'checkshop_invite_delay' ) ) ) );
		$timestamp  = time() + $delay_days * DAY_IN_SECONDS;
		$args       = array( (int) $order->get_id() );

		if ( function_exists( 'as_schedule_single_action' ) ) {
			if ( 0 === $delay_days && function_exists( 'as_enqueue_async_action' ) ) {
				as_enqueue_async_action( self::ACTION, $args, self::GROUP );
			} else {
				as_schedule_single_action( $timestamp, self::ACTION, $args, self::GROUP );
			}
		} else {
			wp_schedule_single_event( $timestamp, self::ACTION, $args );
		}

		$order->update_meta_data( self::META_SCHEDULED, gmdate( 'Y-m-d H:i:s', $timestamp ) );
		$order->delete_meta_data( self::META_ERROR );
		$order->save();
	}

	/**
	 * Cancel a pending invitation for one order.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function unschedule( $order_id ) {
		$args = array( (int) $order_id );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::ACTION, $args, self::GROUP );
		}
		wp_clear_scheduled_hook( self::ACTION, $args );
	}

	/**
	 * Send the invitation for one order. Does nothing if it was sent before.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function send_invitation( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order || $order->get_meta( self::META_SENT ) ) {
			return;
		}

		$order->delete_meta_data( self::META_SCHEDULED );

		$email = (string) $order->get_billing_email();
		if ( '' === $email || ! is_email( $email ) ) {
			$order->update_meta_data( self::META_ERROR, __( 'The order has no valid billing e-mail address.', 'checkshop' ) );
			$order->save();
			return;
		}

		$name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$result = CheckShop_API::create_invitation( $email, $name, (string) $order->get_order_number() );

		if ( $result['ok'] && ! empty( $result['data']['invitationId'] ) ) {
			$order->update_meta_data( self::META_SENT, gmdate( 'Y-m-d H:i:s' ) );
			$order->update_meta_data( self::META_ID, sanitize_text_field( (string) $result['data']['invitationId'] ) );
			if ( ! empty( $result['data']['reviewUrl'] ) ) {
				$order->update_meta_data( self::META_URL, esc_url_raw( (string) $result['data']['reviewUrl'] ) );
			}
			$order->delete_meta_data( self::META_ERROR );

			if ( ! empty( $result['data']['deduped'] ) ) {
				$note = __( 'CheckShop already had a review invitation for this customer or order, so no new e-mail was sent.', 'checkshop' );
			} else {
				$note = sprintf(
					/* translators: %s: customer e-mail address */
					__( 'CheckShop review invitation sent to %s.', 'checkshop' ),
					$email
				);
			}
		} else {
			$message = $result['ok']
				? __( 'CheckShop did not return an invitation.', 'checkshop' )
				: $result['message'];
			$order->update_meta_data( self::META_ERROR, $message );
			$note = sprintf(
				/* translators: %s: reason the invitation was not sent */
				__( 'CheckShop review invitation not sent. %s', 'checkshop' ),
				$message
			);
		}

		$order->add_order_note( $note );
		$order->save();
	}

	/**
	 * Admin action behind the "Send invitation now" button.
	 */
	public static function handle_manual_invite() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce action includes the order ID; it is verified on the next line.
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		check_admin_referer( 'checkshop_manual_invite_' . $order_id );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'checkshop' ), '', array( 'response' => 403 ) );
		}

		$order = $order_id ? wc_get_order( $order_id ) : false;
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'checkshop' ), '', array( 'response' => 404 ) );
		}

		self::unschedule( $order_id );
		self::send_invitation( $order_id );

		$order  = wc_get_order( $order_id );
		$status = ( $order && $order->get_meta( self::META_SENT ) ) ? 'sent' : 'failed';
		wp_safe_redirect( add_query_arg( 'checkshop_invite', $status, $order ? $order->get_edit_order_url() : admin_url() ) );
		exit;
	}

	/**
	 * Notice after the manual send, on the order screen.
	 */
	public static function manual_invite_notice() {
		// Only on the order edit screen (classic and HPOS) the manual send returns to.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which message to show.
		$status = isset( $_GET['checkshop_invite'] ) ? sanitize_key( wp_unslash( $_GET['checkshop_invite'] ) ) : '';
		if ( 'sent' === $status ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'CheckShop review invitation sent.', 'checkshop' ) . '</p></div>';
		} elseif ( 'failed' === $status ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'The CheckShop review invitation was not sent. See the CheckShop box on this order for the reason.', 'checkshop' ) . '</p></div>';
		}
	}

	/**
	 * Add the status box to the order screen (classic and HPOS).
	 *
	 * @param string $screen_id Current screen.
	 * @param mixed  $post_or_order Post or order object.
	 */
	public static function add_order_meta_box( $screen_id = '', $post_or_order = null ) {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		add_meta_box(
			'checkshop-invitation',
			__( 'CheckShop review invitation', 'checkshop' ),
			array( __CLASS__, 'render_order_meta_box' ),
			$screen,
			'side',
			'default'
		);
	}

	/**
	 * Format a stored UTC "Y-m-d H:i:s" value in the site's date format.
	 *
	 * @param string $gmt UTC date-time.
	 * @return string
	 */
	private static function format_date( $gmt ) {
		$timestamp = strtotime( $gmt . ' UTC' );
		if ( false === $timestamp ) {
			return $gmt;
		}
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Render the status box.
	 *
	 * @param WP_Post|WC_Order $post_or_order Post (classic storage) or order (HPOS).
	 */
	public static function render_order_meta_box( $post_or_order ) {
		$order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$sent       = (string) $order->get_meta( self::META_SENT );
		$scheduled  = (string) $order->get_meta( self::META_SCHEDULED );
		$error      = (string) $order->get_meta( self::META_ERROR );
		$review_url = (string) $order->get_meta( self::META_URL );

		if ( '' !== $sent ) {
			echo '<p><strong style="color:#047857">' . esc_html__( 'Invitation sent', 'checkshop' ) . '</strong><br>' . esc_html( self::format_date( $sent ) ) . '</p>';
			if ( '' !== $review_url ) {
				echo '<p><a href="' . esc_url( $review_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open review page', 'checkshop' ) . '</a></p>';
			}
			return;
		}

		if ( '' !== $scheduled ) {
			echo '<p><strong>' . esc_html__( 'Invitation scheduled', 'checkshop' ) . '</strong><br>' . esc_html( self::format_date( $scheduled ) ) . '</p>';
		} elseif ( '' !== $error ) {
			echo '<p><strong style="color:#b32d2e">' . esc_html__( 'Invitation not sent', 'checkshop' ) . '</strong></p>';
			echo '<p>' . esc_html( $error ) . '</p>';
		} elseif ( 'yes' !== CheckShop_Plugin::option( 'checkshop_auto_invite' ) ) {
			echo '<p>' . esc_html__( 'Review invitations are switched off in WooCommerce > Settings > CheckShop.', 'checkshop' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'No invitation yet. It is scheduled when the order is completed.', 'checkshop' ) . '</p>';
		}

		if ( 'completed' === $order->get_status() && '' !== trim( CheckShop_Plugin::option( 'checkshop_api_key' ) ) && current_user_can( 'edit_shop_orders' ) ) {
			$url = wp_nonce_url(
				add_query_arg(
					array(
						'action'   => 'checkshop_manual_invite',
						'order_id' => $order->get_id(),
					),
					admin_url( 'admin-post.php' )
				),
				'checkshop_manual_invite_' . $order->get_id()
			);
			echo '<p><a href="' . esc_url( $url ) . '" class="button">' . esc_html__( 'Send invitation now', 'checkshop' ) . '</a></p>';
		}
	}
}
