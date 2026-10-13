<?php
/**
 * Privacy tools: suggested policy text, personal data exporter and eraser.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects the plugin to WordPress's privacy tools.
 */
class CheckShop_Privacy {

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * Suggested text for the site's privacy policy (Settings > Privacy).
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . esc_html__( 'This shop shows a trust mark and customer reviews from CheckShop (checkshop.eu). To show them, your browser loads a script and the shop\'s public score or reviews from checkshop.eu, which means checkshop.eu receives your IP address and browser details like any website you visit.', 'checkshop' ) . '</p>';
		$content .= '<p>' . esc_html__( 'If this shop has review invitations switched on, your name, e-mail address and order number are sent to CheckShop after your order is completed, so that CheckShop can e-mail you a link to review the shop.', 'checkshop' ) . '</p>';
		$content .= '<p>' . sprintf(
			/* translators: %s: link to the CheckShop privacy policy */
			esc_html__( 'Read %s for how CheckShop handles this data.', 'checkshop' ),
			'<a href="' . esc_url( CHECKSHOP_APP_URL . '/privacy' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'the CheckShop privacy policy', 'checkshop' ) . '</a>'
		) . '</p>';

		wp_add_privacy_policy_content( 'CheckShop', wp_kses_post( $content ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['checkshop'] = array(
			'exporter_friendly_name' => __( 'CheckShop review invitations', 'checkshop' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['checkshop'] = array(
			'eraser_friendly_name' => __( 'CheckShop review invitations', 'checkshop' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Orders for an e-mail address, one page at a time.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page number.
	 * @return WC_Order[]
	 */
	private static function orders_for( $email, $page ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}
		return wc_get_orders(
			array(
				'billing_email' => $email,
				'limit'         => 50,
				'paged'         => max( 1, (int) $page ),
				'type'          => 'shop_order',
			)
		);
	}

	/**
	 * Export the invitation details stored on the customer's orders.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page number.
	 * @return array
	 */
	public static function export_personal_data( $email, $page = 1 ) {
		$orders = self::orders_for( $email, $page );
		$items  = array();

		foreach ( $orders as $order ) {
			$sent       = (string) $order->get_meta( CheckShop_Reviews::META_SENT );
			$scheduled  = (string) $order->get_meta( CheckShop_Reviews::META_SCHEDULED );
			$invite_id  = (string) $order->get_meta( CheckShop_Reviews::META_ID );
			$review_url = (string) $order->get_meta( CheckShop_Reviews::META_URL );

			if ( '' === $sent && '' === $scheduled && '' === $invite_id ) {
				continue;
			}

			$items[] = array(
				'group_id'    => 'checkshop_invitations',
				'group_label' => __( 'CheckShop review invitations', 'checkshop' ),
				'item_id'     => 'checkshop-' . $order->get_id(),
				'data'        => array(
					array(
						'name'  => __( 'Order', 'checkshop' ),
						'value' => (string) $order->get_order_number(),
					),
					array(
						'name'  => __( 'Invitation sent (UTC)', 'checkshop' ),
						'value' => $sent,
					),
					array(
						'name'  => __( 'Invitation scheduled for (UTC)', 'checkshop' ),
						'value' => $scheduled,
					),
					array(
						'name'  => __( 'Invitation ID', 'checkshop' ),
						'value' => $invite_id,
					),
					array(
						'name'  => __( 'Review link', 'checkshop' ),
						'value' => $review_url,
					),
				),
			);
		}

		return array(
			'data' => $items,
			'done' => count( $orders ) < 50,
		);
	}

	/**
	 * Remove the invitation details stored on the customer's orders.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page number.
	 * @return array
	 */
	public static function erase_personal_data( $email, $page = 1 ) {
		$orders  = self::orders_for( $email, $page );
		$removed = false;
		$keys    = array(
			CheckShop_Reviews::META_SENT,
			CheckShop_Reviews::META_SCHEDULED,
			CheckShop_Reviews::META_ID,
			CheckShop_Reviews::META_URL,
			CheckShop_Reviews::META_ERROR,
		);

		foreach ( $orders as $order ) {
			$changed = false;
			if ( '' !== (string) $order->get_meta( CheckShop_Reviews::META_SCHEDULED ) ) {
				// Cancel the pending invitation too, so nothing is sent later.
				CheckShop_Reviews::unschedule( (int) $order->get_id() );
			}
			foreach ( $keys as $key ) {
				if ( '' !== (string) $order->get_meta( $key ) ) {
					$order->delete_meta_data( $key );
					$changed = true;
				}
			}
			if ( $changed ) {
				$order->save();
				$removed = true;
			}
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => $removed ? array( __( 'CheckShop invitation details were removed from this site. Data that was already sent to CheckShop has to be removed through CheckShop; see its privacy policy.', 'checkshop' ) ) : array(),
			'done'           => count( $orders ) < 50,
		);
	}
}
