<?php
/**
 * CheckShop API client.
 *
 * Only the API-key endpoints live here (connection check and review
 * invitations). The trust mark does not use this class: the visitor's
 * browser loads it straight from checkshop.eu.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small wrapper around wp_remote_request() for the CheckShop API.
 */
class CheckShop_API {

	/**
	 * Check the API key: GET /api/v1/verify.
	 *
	 * @return array{ok: bool, code: int, data: array, message: string}
	 */
	public static function verify_connection() {
		return self::request( 'GET', '/verify' );
	}

	/**
	 * Create a review invitation: POST /api/v1/invitations.
	 *
	 * @param string $email           Customer e-mail address.
	 * @param string $name            Customer name (may be empty).
	 * @param string $order_reference Order number shown to the customer.
	 * @return array{ok: bool, code: int, data: array, message: string}
	 */
	public static function create_invitation( $email, $name, $order_reference ) {
		$body = array(
			'customerEmail'  => $email,
			'orderReference' => $order_reference,
		);
		if ( '' !== $name ) {
			$body['customerName'] = $name;
		}
		return self::request( 'POST', '/invitations', $body );
	}

	/**
	 * Send a request and normalise the answer.
	 *
	 * The server decides what the shop's plan allows. Any refusal (for
	 * example HTTP 429 when the monthly invitation limit is reached) is passed back with the
	 * server's own message so the store owner sees exactly why.
	 *
	 * @param string $method   HTTP method.
	 * @param string $endpoint Path below /api/v1.
	 * @param array  $body     JSON body for POST requests.
	 * @return array{ok: bool, code: int, data: array, message: string}
	 */
	private static function request( $method, $endpoint, $body = array() ) {
		$api_key = trim( CheckShop_Plugin::option( 'checkshop_api_key' ) );
		if ( '' === $api_key ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'data'    => array(),
				'message' => __( 'No API key entered. Add your CheckShop API key under WooCommerce > Settings > CheckShop.', 'checkshop' ),
			);
		}

		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'x-api-key'    => $api_key,
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
				'User-Agent'   => 'CheckShop-WordPress/' . CHECKSHOP_VERSION,
			),
		);
		if ( 'POST' === $method ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( CHECKSHOP_API_BASE . $endpoint, $args );

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'data'    => array(),
				'message' => sprintf(
					/* translators: %s: technical error message from WordPress */
					__( 'Could not reach CheckShop: %s', 'checkshop' ),
					$response->get_error_message()
				),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}

		if ( $code >= 200 && $code < 300 && ! empty( $data['ok'] ) ) {
			return array(
				'ok'      => true,
				'code'    => $code,
				'data'    => $data,
				'message' => '',
			);
		}

		// /invitations answers { error: "plan_limit", detail: "<sentence>" };
		// other endpoints answer { error: "<sentence>" }. Prefer the sentence.
		$server_message = '';
		if ( ! empty( $data['detail'] ) && is_string( $data['detail'] ) ) {
			$server_message = $data['detail'];
		} elseif ( ! empty( $data['error'] ) && is_string( $data['error'] ) ) {
			$server_message = $data['error'];
		}

		if ( '' !== $server_message ) {
			$message = sprintf(
				/* translators: 1: message from the CheckShop server, 2: HTTP status code */
				__( 'CheckShop answered: %1$s (HTTP %2$d)', 'checkshop' ),
				$server_message,
				$code
			);
		} else {
			$message = sprintf(
				/* translators: %d: HTTP status code */
				__( 'CheckShop answered with HTTP %d and no explanation.', 'checkshop' ),
				$code
			);
		}

		return array(
			'ok'      => false,
			'code'    => $code,
			'data'    => $data,
			'message' => $message,
		);
	}
}
