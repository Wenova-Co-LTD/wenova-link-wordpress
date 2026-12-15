<?php
/**
 * Admin form handlers.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles save settings, remove API key, and send SMS POSTs.
 */
class Wenova_Link_Handlers {

	/**
	 * Processes plugin admin POST actions.
	 *
	 * @return void
	 */
	public function handle_requests() {
		if ( ! is_admin() ) {
			return;
		}

		// Only mutate via POST. Ignore GET/HEAD probes that include a forged query flag.
		$request_method = isset( $_SERVER['REQUEST_METHOD'] )
			? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) )
			: '';
		if ( empty( $_POST['wenova_link_action'] ) || 'POST' !== $request_method ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to manage Wenova Link settings.', 'wenova-link' ),
				esc_html__( 'Forbidden', 'wenova-link' ),
				array( 'response' => 403 )
			);
		}

		$action = sanitize_key( wp_unslash( $_POST['wenova_link_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		switch ( $action ) {
			case 'save_settings':
				$this->handle_save_settings();
				break;
			case 'remove_api_key':
				$this->handle_remove_api_key();
				break;
			case 'send_sms':
				$this->handle_send_sms();
				break;
			default:
				Wenova_Link_Options::set_notice(
					'error',
					__( 'Unknown action.', 'wenova-link' )
				);
				$this->redirect_settings();
		}
	}

	/**
	 * Saves Sender ID and optional new API token.
	 *
	 * @return void
	 */
	private function handle_save_settings() {
		check_admin_referer( 'wenova_link_save_settings', 'wenova_link_nonce' );

		$sender_raw = isset( $_POST['wenova_link_sender_id'] ) ? wp_unslash( $_POST['wenova_link_sender_id'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$sender_type = Wenova_Link_Validator::require_string( $sender_raw, __( 'Sender ID', 'wenova-link' ) );
		if ( is_wp_error( $sender_type ) ) {
			Wenova_Link_Options::set_notice( 'error', $sender_type->get_error_message() );
			$this->redirect_settings();
		}

		$sender_id = Wenova_Link_Validator::sanitize_sender_id( $sender_raw );
		$sender_ok = Wenova_Link_Validator::validate_sender_id( $sender_id );
		if ( is_wp_error( $sender_ok ) ) {
			Wenova_Link_Options::set_notice( 'error', $sender_ok->get_error_message() );
			$this->redirect_settings();
		}

		$token_submitted = array_key_exists( 'wenova_link_api_token', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$token_raw       = $token_submitted ? wp_unslash( $_POST['wenova_link_api_token'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( $token_submitted && ! is_string( $token_raw ) ) {
			Wenova_Link_Options::set_notice(
				'error',
				__( 'API Key / Token must be plain text.', 'wenova-link' )
			);
			$this->redirect_settings();
		}

		$token_raw = is_string( $token_raw ) ? trim( $token_raw ) : '';

		if ( '' !== $token_raw ) {
			$token_ok = Wenova_Link_Validator::validate_api_token( $token_raw );
			if ( is_wp_error( $token_ok ) ) {
				Wenova_Link_Options::set_notice( 'error', $token_ok->get_error_message() );
				$this->redirect_settings();
			}
			Wenova_Link_Options::set_api_token( $token_raw );
		}
		// Blank string keeps the existing key intentionally. Non-string already rejected.

		Wenova_Link_Options::set_sender_id( $sender_id );

		Wenova_Link_Options::set_notice(
			'success',
			__( 'Settings saved. Saving settings does not verify that the API Key works.', 'wenova-link' )
		);

		$this->redirect_settings();
	}

	/**
	 * Removes the stored API token only.
	 *
	 * @return void
	 */
	private function handle_remove_api_key() {
		check_admin_referer( 'wenova_link_remove_api_key', 'wenova_link_nonce' );

		Wenova_Link_Options::delete_api_token();
		Wenova_Link_Options::set_notice(
			'success',
			__( 'API Key removed.', 'wenova-link' )
		);

		$this->redirect_settings();
	}

	/**
	 * Sends a real SMS through Wenova Link.
	 *
	 * @return void
	 */
	private function handle_send_sms() {
		check_admin_referer( 'wenova_link_send_sms', 'wenova_link_nonce' );

		$request_id_raw = isset( $_POST['wenova_link_request_id'] ) ? wp_unslash( $_POST['wenova_link_request_id'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_string( $request_id_raw ) ) {
			Wenova_Link_Options::set_notice(
				'warning',
				__( 'This send request was already processed or is invalid. No duplicate SMS was sent.', 'wenova-link' )
			);
			$this->redirect_settings();
		}

		$request_id = sanitize_text_field( $request_id_raw );
		if ( '' === $request_id || ! Wenova_Link_Options::claim_request_id( $request_id ) ) {
			Wenova_Link_Options::set_notice(
				'warning',
				__( 'This send request was already processed or is invalid. No duplicate SMS was sent.', 'wenova-link' )
			);
			$this->redirect_settings();
		}

		if ( ! Wenova_Link_Options::is_configured() ) {
			Wenova_Link_Options::set_notice(
				'error',
				__( 'Save your API Key / Token and Sender ID before sending SMS.', 'wenova-link' )
			);
			$this->redirect_settings();
		}

		$phone_raw = isset( $_POST['wenova_link_phone_number'] ) ? wp_unslash( $_POST['wenova_link_phone_number'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$phone_type = Wenova_Link_Validator::require_string( $phone_raw, __( 'Recipient phone number', 'wenova-link' ) );
		if ( is_wp_error( $phone_type ) ) {
			Wenova_Link_Options::set_notice( 'error', $phone_type->get_error_message() );
			$this->redirect_settings();
		}

		$phone    = trim( sanitize_text_field( $phone_raw ) );
		$phone_ok = Wenova_Link_Validator::validate_phone_number( $phone );
		if ( is_wp_error( $phone_ok ) ) {
			Wenova_Link_Options::set_notice( 'error', $phone_ok->get_error_message() );
			$this->redirect_settings();
		}

		$message_raw = isset( $_POST['wenova_link_message'] ) ? wp_unslash( $_POST['wenova_link_message'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$message_type = Wenova_Link_Validator::require_string( $message_raw, __( 'Message', 'wenova-link' ) );
		if ( is_wp_error( $message_type ) ) {
			Wenova_Link_Options::set_notice( 'error', $message_type->get_error_message() );
			$this->redirect_settings();
		}

		$message    = Wenova_Link_Validator::sanitize_message( $message_raw );
		$message_ok = Wenova_Link_Validator::validate_message( $message );
		if ( is_wp_error( $message_ok ) ) {
			Wenova_Link_Options::set_notice( 'error', $message_ok->get_error_message() );
			$this->redirect_settings();
		}

		$sender_id = Wenova_Link_Options::get_sender_id();
		$token     = Wenova_Link_Options::get_api_token();

		$client   = new Wenova_Link_Api_Client();
		$response = $client->send_sms( $sender_id, $phone, $message, $token );

		if ( $response->is_success_notice() ) {
			$type = 'success';
		} elseif ( $response->is_warning_notice() ) {
			$type = 'warning';
		} else {
			$type = 'error';
		}

		Wenova_Link_Options::set_notice( $type, $response->message );
		$this->redirect_settings();
	}

	/**
	 * Redirects back to the settings screen (PRG).
	 *
	 * @return void
	 */
	private function redirect_settings() {
		wp_safe_redirect(
			add_query_arg(
				array( 'page' => 'wenova-link' ),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}
}
