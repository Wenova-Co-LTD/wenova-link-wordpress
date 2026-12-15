<?php
/**
 * Input validation helpers.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validates settings and SMS fields against documented API rules.
 */
class Wenova_Link_Validator {

	/**
	 * Maximum SMS message length documented by Wenova SDKs.
	 */
	const MESSAGE_MAX_LENGTH = 500;

	/**
	 * Rejects non-string scalar input (arrays/objects) for text fields.
	 *
	 * @param mixed  $value Field value.
	 * @param string $label Human-readable field label.
	 * @return true|WP_Error
	 */
	public static function require_string( $value, $label ) {
		if ( is_string( $value ) ) {
			return true;
		}

		return new WP_Error(
			'wenova_link_invalid_type',
			sprintf(
				/* translators: %s: field label */
				__( '%s must be plain text.', 'wenova-link' ),
				$label
			)
		);
	}

	/**
	 * Sanitizes text destined for admin notices (API-derived or user-facing).
	 *
	 * @param mixed $text Raw text.
	 * @return string
	 */
	public static function sanitize_notice_text( $text ) {
		if ( ! is_scalar( $text ) ) {
			return '';
		}

		$text = (string) $text;
		$text = wp_strip_all_tags( $text );
		$text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, 500, 'UTF-8' );
		}

		return substr( $text, 0, 500 );
	}

	/**
	 * Validates a Lao mobile number as documented: 10 digits starting with 20.
	 *
	 * Does not rewrite country codes or prepend 856.
	 *
	 * @param mixed $phone Phone number.
	 * @return true|WP_Error
	 */
	public static function validate_phone_number( $phone ) {
		$type_ok = self::require_string( $phone, __( 'Recipient phone number', 'wenova-link' ) );
		if ( is_wp_error( $type_ok ) ) {
			return $type_ok;
		}

		$phone = trim( $phone );

		if ( '' === $phone ) {
			return new WP_Error(
				'wenova_link_phone_required',
				__( 'Recipient phone number is required.', 'wenova-link' )
			);
		}

		if ( ! preg_match( '/^20\d{8}$/', $phone ) ) {
			return new WP_Error(
				'wenova_link_phone_invalid',
				__( 'Enter a valid phone number as 10 digits starting with 20 (example: 2012345678). Do not add +856 or change the format.', 'wenova-link' )
			);
		}

		return true;
	}

	/**
	 * Validates SMS message content.
	 *
	 * Preserves Unicode and newlines. Rejects empty messages, overlong messages,
	 * and messages containing links (API code 30102).
	 *
	 * @param mixed $message Message body.
	 * @return true|WP_Error
	 */
	public static function validate_message( $message ) {
		$type_ok = self::require_string( $message, __( 'Message', 'wenova-link' ) );
		if ( is_wp_error( $type_ok ) ) {
			return $type_ok;
		}

		// Normalize only CRLF/CR to LF so Unicode text is preserved.
		$message = str_replace( array( "\r\n", "\r" ), "\n", $message );

		if ( '' === trim( $message ) ) {
			return new WP_Error(
				'wenova_link_message_required',
				__( 'SMS message is required.', 'wenova-link' )
			);
		}

		if ( function_exists( 'mb_strlen' ) ) {
			$length = mb_strlen( $message, 'UTF-8' );
		} else {
			$length = strlen( $message );
		}

		if ( $length > self::MESSAGE_MAX_LENGTH ) {
			return new WP_Error(
				'wenova_link_message_too_long',
				sprintf(
					/* translators: %d: maximum character count */
					__( 'SMS message must be %d characters or fewer.', 'wenova-link' ),
					self::MESSAGE_MAX_LENGTH
				)
			);
		}

		if ( self::message_contains_link( $message ) ) {
			return new WP_Error(
				'wenova_link_message_has_link',
				__( 'Links are not allowed in SMS messages.', 'wenova-link' )
			);
		}

		return true;
	}

	/**
	 * Returns a sanitized message string ready for the API body.
	 *
	 * @param mixed $message Raw message.
	 * @return string
	 */
	public static function sanitize_message( $message ) {
		if ( ! is_string( $message ) ) {
			return '';
		}
		$message = str_replace( array( "\r\n", "\r" ), "\n", $message );
		// Keep Unicode letters and newlines; strip null bytes only.
		return str_replace( "\0", '', $message );
	}

	/**
	 * Validates Sender ID (API "header" field).
	 *
	 * @param mixed $sender_id Sender ID.
	 * @return true|WP_Error
	 */
	public static function validate_sender_id( $sender_id ) {
		$type_ok = self::require_string( $sender_id, __( 'Sender ID', 'wenova-link' ) );
		if ( is_wp_error( $type_ok ) ) {
			return $type_ok;
		}

		$sender_id = trim( $sender_id );

		if ( '' === $sender_id ) {
			return new WP_Error(
				'wenova_link_sender_required',
				__( 'Sender ID is required.', 'wenova-link' )
			);
		}

		if ( strlen( $sender_id ) > 64 ) {
			return new WP_Error(
				'wenova_link_sender_invalid',
				__( 'Sender ID is too long.', 'wenova-link' )
			);
		}

		return true;
	}

	/**
	 * Sanitizes Sender ID for storage.
	 *
	 * @param mixed $sender_id Sender ID.
	 * @return string
	 */
	public static function sanitize_sender_id( $sender_id ) {
		if ( ! is_string( $sender_id ) ) {
			return '';
		}
		return sanitize_text_field( trim( $sender_id ) );
	}

	/**
	 * Validates API token input when the user intends to set a new value.
	 *
	 * @param mixed $token Token.
	 * @return true|WP_Error
	 */
	public static function validate_api_token( $token ) {
		$type_ok = self::require_string( $token, __( 'API Key / Token', 'wenova-link' ) );
		if ( is_wp_error( $type_ok ) ) {
			return $type_ok;
		}

		$token = trim( $token );

		if ( '' === $token ) {
			return new WP_Error(
				'wenova_link_token_required',
				__( 'API Key / Token is required.', 'wenova-link' )
			);
		}

		if ( strlen( $token ) > 512 ) {
			return new WP_Error(
				'wenova_link_token_invalid',
				__( 'API Key / Token is too long.', 'wenova-link' )
			);
		}

		return true;
	}

	/**
	 * Detects likely links/domains in a message (API rejects them).
	 *
	 * @param string $message Message body.
	 * @return bool
	 */
	private static function message_contains_link( $message ) {
		if ( preg_match( '#https?://#i', $message ) ) {
			return true;
		}

		if ( preg_match( '/\bwww\./i', $message ) ) {
			return true;
		}

		// Common domain pattern, e.g. example.com or bit.ly/abc.
		if ( preg_match( '/\b[a-z0-9-]+\.(com|net|org|la|fun|io|co|app|info|biz|xyz|me|tv|cc)\b/i', $message ) ) {
			return true;
		}

		return false;
	}
}
