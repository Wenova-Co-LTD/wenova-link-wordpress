<?php
/**
 * Wenova Link HTTP transport.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends SMS requests to the fixed Wenova Link endpoint.
 */
class Wenova_Link_Api_Client {

	/**
	 * Request timeout in seconds.
	 */
	const TIMEOUT = 15;

	/**
	 * Maximum accepted API response body size in bytes.
	 */
	const MAX_RESPONSE_BYTES = 65536;

	/**
	 * Optional transport override for tests: callable( array $args ): array|WP_Error
	 *
	 * @var callable|null
	 */
	private $transport;

	/**
	 * Constructor.
	 *
	 * @param callable|null $transport Optional mock transport.
	 */
	public function __construct( $transport = null ) {
		$this->transport = $transport;
	}

	/**
	 * Sends an SMS using the documented JSON body.
	 *
	 * @param string $sender_id    Sender ID (JSON "header").
	 * @param string $phone_number Recipient phone number as string.
	 * @param string $message      SMS body.
	 * @param string $token        API token.
	 * @return Wenova_Link_Api_Response
	 */
	public function send_sms( $sender_id, $phone_number, $message, $token ) {
		$body = array(
			'header'      => (string) $sender_id,
			'phoneNumber' => (string) $phone_number,
			'message'     => (string) $message,
			'token'       => (string) $token,
			'usePackage'  => true,
		);

		$encoded = wp_json_encode( $body );
		if ( false === $encoded || ! is_string( $encoded ) ) {
			return new Wenova_Link_Api_Response(
				Wenova_Link_Api_Response::OUTCOME_TRANSPORT,
				__( 'Could not prepare the SMS request. No request was sent.', 'wenova-link' )
			);
		}

		$args = array(
			'method'      => 'POST',
			'timeout'     => self::TIMEOUT,
			'redirection' => 0,
			'httpversion' => '1.1',
			'blocking'    => true,
			'headers'     => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
			'body'        => $encoded,
			'data_format' => 'body',
			'sslverify'   => true,
		);

		// Endpoint is a plugin constant only — never taken from user input.
		$response = $this->dispatch( WENOVA_LINK_API_ENDPOINT, $args );

		if ( is_wp_error( $response ) ) {
			return Wenova_Link_Api_Response::from_wp_error( $response );
		}

		$status = isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
		$raw    = isset( $response['body'] ) ? (string) $response['body'] : '';

		if ( strlen( $raw ) > self::MAX_RESPONSE_BYTES ) {
			return new Wenova_Link_Api_Response(
				Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED,
				__( 'Wenova Link returned an oversized response. The SMS result could not be confirmed. Check your Wenova Link history before sending again.', 'wenova-link' ),
				$status
			);
		}

		return Wenova_Link_Api_Response::from_http( $status, $raw );
	}

	/**
	 * Dispatches the HTTP request.
	 *
	 * @param string $url  Endpoint URL.
	 * @param array  $args Request arguments.
	 * @return array|WP_Error
	 */
	private function dispatch( $url, array $args ) {
		if ( is_callable( $this->transport ) ) {
			return call_user_func( $this->transport, $url, $args );
		}

		return wp_remote_post( $url, $args );
	}
}
