<?php
/**
 * API response interpretation.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Interprets Wenova Link HTTP responses without exposing raw payloads to users.
 *
 * Response envelope fields are taken from published Wenova SDK documentation
 * (npm package wenova-link and Wenova-Co-LTD/wenova_microservices_sdk PHP README).
 * Delivery is only treated as gateway-confirmed when data.resultCode is "20000".
 */
class Wenova_Link_Api_Response {

	const OUTCOME_ACCEPTED     = 'accepted';
	const OUTCOME_REJECTED     = 'rejected';
	const OUTCOME_UNCONFIRMED  = 'unconfirmed';
	const OUTCOME_TRANSPORT    = 'transport_error';

	/**
	 * Outcome key.
	 *
	 * @var string
	 */
	public $outcome;

	/**
	 * Safe user-facing message.
	 *
	 * @var string
	 */
	public $message;

	/**
	 * HTTP status code when known.
	 *
	 * @var int|null
	 */
	public $http_status;

	/**
	 * Wenova business code when present.
	 *
	 * @var int|string|null
	 */
	public $business_code;

	/**
	 * Gateway resultCode when present.
	 *
	 * @var string|null
	 */
	public $gateway_result_code;

	/**
	 * Constructor.
	 *
	 * @param string          $outcome Outcome constant.
	 * @param string          $message Safe message.
	 * @param int|null        $http_status HTTP status.
	 * @param int|string|null $business_code Business code.
	 * @param string|null     $gateway_result_code Gateway result code.
	 */
	public function __construct( $outcome, $message, $http_status = null, $business_code = null, $gateway_result_code = null ) {
		$this->outcome             = $outcome;
		$this->message             = $message;
		$this->http_status         = $http_status;
		$this->business_code       = $business_code;
		$this->gateway_result_code = $gateway_result_code;
	}

	/**
	 * Builds a response object from a WP_Error transport failure.
	 *
	 * @param WP_Error $error Transport error.
	 * @return Wenova_Link_Api_Response
	 */
	public static function from_wp_error( WP_Error $error ) {
		$code = $error->get_error_code();

		if ( 'http_request_failed' === $code || false !== stripos( $error->get_error_message(), 'timed out' ) ) {
			return new self(
				self::OUTCOME_UNCONFIRMED,
				__( 'The request timed out or could not be completed. The SMS result could not be confirmed. Check your Wenova Link history before sending again. This plugin does not retry automatically.', 'wenova-link' )
			);
		}

		return new self(
			self::OUTCOME_TRANSPORT,
			__( 'Could not reach Wenova Link. Check your server network connection and try again later.', 'wenova-link' )
		);
	}

	/**
	 * Builds a response object from HTTP status and body.
	 *
	 * @param int    $status HTTP status.
	 * @param string $body   Raw response body.
	 * @return Wenova_Link_Api_Response
	 */
	public static function from_http( $status, $body ) {
		$status = (int) $status;
		$body   = is_string( $body ) ? $body : '';

		if ( '' === trim( $body ) ) {
			return new self(
				self::OUTCOME_UNCONFIRMED,
				__( 'Wenova Link returned an empty response. The SMS result could not be confirmed. Check your Wenova Link history before sending again.', 'wenova-link' ),
				$status
			);
		}

		$data = json_decode( $body, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return new self(
				self::OUTCOME_UNCONFIRMED,
				__( 'Wenova Link returned a response that could not be verified. The SMS result could not be confirmed. Check your Wenova Link history before sending again.', 'wenova-link' ),
				$status
			);
		}

		if ( $status < 200 || $status >= 300 ) {
			return self::from_error_payload( $data, $status );
		}

		return self::from_success_payload( $data, $status );
	}

	/**
	 * Interprets a documented success envelope.
	 *
	 * @param array $data   Decoded JSON.
	 * @param int   $status HTTP status.
	 * @return Wenova_Link_Api_Response
	 */
	private static function from_success_payload( array $data, $status ) {
		$has_success_flag = array_key_exists( 'success', $data );

		if ( $has_success_flag && true !== $data['success'] ) {
			return self::from_error_payload( $data, $status );
		}

		if ( ! $has_success_flag && ! array_key_exists( 'data', $data ) && ! array_key_exists( 'statusCode', $data ) ) {
			return new self(
				self::OUTCOME_UNCONFIRMED,
				__( 'Wenova Link returned an unrecognized response. The SMS result could not be confirmed. Check your Wenova Link history before sending again.', 'wenova-link' ),
				$status
			);
		}

		$payload = ( isset( $data['data'] ) && is_array( $data['data'] ) ) ? $data['data'] : array();
		$result_code = null;

		if ( array_key_exists( 'resultCode', $payload ) ) {
			$result_code = null === $payload['resultCode'] ? null : (string) $payload['resultCode'];
		}

		if ( '20000' === $result_code ) {
			return new self(
				self::OUTCOME_ACCEPTED,
				__( 'Wenova Link accepted the request and the SMS gateway reported success. This does not by itself prove handset delivery.', 'wenova-link' ),
				$status,
				null,
				$result_code
			);
		}

		if ( null !== $result_code && '' !== $result_code ) {
			$desc = '';
			if ( isset( $payload['resultDesc'] ) && is_scalar( $payload['resultDesc'] ) ) {
				$desc = trim( (string) $payload['resultDesc'] );
			}

			$desc = Wenova_Link_Validator::sanitize_notice_text( $desc );

			$message = __( 'The SMS gateway did not confirm success.', 'wenova-link' );
			if ( '' !== $desc ) {
				$message = sprintf(
					/* translators: %s: gateway result description */
					__( 'The SMS gateway did not confirm success: %s', 'wenova-link' ),
					$desc
				);
			}

			return new self(
				self::OUTCOME_REJECTED,
				$message,
				$status,
				null,
				$result_code
			);
		}

		// HTTP/API accepted the request, but gateway delivery fields are missing.
		$api_message = '';
		if ( isset( $data['message'] ) && is_scalar( $data['message'] ) ) {
			$api_message = Wenova_Link_Validator::sanitize_notice_text( $data['message'] );
		}

		$base = __( 'Wenova Link accepted the API request, but delivery status could not be confirmed from the response. Check your Wenova Link history before sending again.', 'wenova-link' );
		if ( '' !== $api_message ) {
			$base = sprintf(
				/* translators: %s: API message text */
				__( 'Wenova Link accepted the API request (%s), but delivery status could not be confirmed. Check your Wenova Link history before sending again.', 'wenova-link' ),
				$api_message
			);
		}

		return new self(
			self::OUTCOME_UNCONFIRMED,
			$base,
			$status,
			null,
			$result_code
		);
	}

	/**
	 * Interprets a documented error envelope.
	 *
	 * @param array $data   Decoded JSON.
	 * @param int   $status HTTP status.
	 * @return Wenova_Link_Api_Response
	 */
	private static function from_error_payload( array $data, $status ) {
		$code = null;
		if ( isset( $data['code'] ) && ( is_int( $data['code'] ) || is_string( $data['code'] ) ) ) {
			$code = $data['code'];
		}

		$api_message = '';
		if ( isset( $data['message'] ) && is_scalar( $data['message'] ) ) {
			$api_message = Wenova_Link_Validator::sanitize_notice_text( $data['message'] );
		}

		if ( '' === $api_message ) {
			return new self(
				self::OUTCOME_UNCONFIRMED,
				__( 'Wenova Link rejected the request, but the error details could not be verified. Check your Wenova Link history and account settings.', 'wenova-link' ),
				$status,
				$code
			);
		}

		$code_text = ( null !== $code && is_scalar( $code ) ) ? Wenova_Link_Validator::sanitize_notice_text( (string) $code ) : '';

		if ( '' !== $code_text ) {
			$message = sprintf(
				/* translators: 1: business code, 2: API message */
				__( 'Wenova Link rejected the request [%1$s]: %2$s', 'wenova-link' ),
				$code_text,
				$api_message
			);
		} else {
			$message = sprintf(
				/* translators: %s: API message */
				__( 'Wenova Link rejected the request: %s', 'wenova-link' ),
				$api_message
			);
		}

		return new self(
			self::OUTCOME_REJECTED,
			$message,
			$status,
			$code
		);
	}

	/**
	 * Whether the outcome should be shown as a success-style notice.
	 *
	 * @return bool
	 */
	public function is_success_notice() {
		return self::OUTCOME_ACCEPTED === $this->outcome;
	}

	/**
	 * Whether the outcome is a warning-style unconfirmed state.
	 *
	 * @return bool
	 */
	public function is_warning_notice() {
		return self::OUTCOME_UNCONFIRMED === $this->outcome;
	}
}
