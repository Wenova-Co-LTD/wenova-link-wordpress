<?php
/**
 * Plugin options storage.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes plugin options without autoload.
 */
class Wenova_Link_Options {

	const OPTION_API_TOKEN = 'wenova_link_api_token';
	const OPTION_SENDER_ID = 'wenova_link_sender_id';
	const TRANSIENT_NOTICE = 'wenova_link_admin_notice_';
	const DEDUP_OPTION     = 'wenova_link_dedup_';

	/**
	 * Ensures options exist with autoload disabled.
	 *
	 * @return void
	 */
	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION_API_TOKEN, false ) ) {
			add_option( self::OPTION_API_TOKEN, '', '', 'no' );
		}

		if ( false === get_option( self::OPTION_SENDER_ID, false ) ) {
			add_option( self::OPTION_SENDER_ID, '', '', 'no' );
		}

		self::force_no_autoload( self::OPTION_API_TOKEN );
		self::force_no_autoload( self::OPTION_SENDER_ID );
	}

	/**
	 * Forces autoload=no for a plugin option row.
	 *
	 * @param string $option_name Option name.
	 * @return void
	 */
	private static function force_no_autoload( $option_name ) {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return;
		}

		// WordPress 6.6+ stores autoload as on/off; older rows may use yes/no.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->options,
			array( 'autoload' => 'off' ),
			array( 'option_name' => $option_name ),
			array( '%s' ),
			array( '%s' )
		);
	}

	/**
	 * Returns whether an API token is stored.
	 *
	 * @return bool
	 */
	public static function has_api_token() {
		return '' !== self::get_api_token();
	}

	/**
	 * Returns the stored API token.
	 *
	 * @return string
	 */
	public static function get_api_token() {
		$token = get_option( self::OPTION_API_TOKEN, '' );
		return is_string( $token ) ? $token : '';
	}

	/**
	 * Saves the API token.
	 *
	 * @param string $token API token.
	 * @return bool
	 */
	public static function set_api_token( $token ) {
		self::ensure_defaults();
		$updated = update_option( self::OPTION_API_TOKEN, (string) $token, false );
		self::force_no_autoload( self::OPTION_API_TOKEN );
		return $updated;
	}

	/**
	 * Deletes the stored API token.
	 *
	 * @return bool
	 */
	public static function delete_api_token() {
		return delete_option( self::OPTION_API_TOKEN );
	}

	/**
	 * Returns the configured Sender ID.
	 *
	 * @return string
	 */
	public static function get_sender_id() {
		$sender = get_option( self::OPTION_SENDER_ID, '' );
		return is_string( $sender ) ? $sender : '';
	}

	/**
	 * Saves the Sender ID.
	 *
	 * @param string $sender_id Sender ID.
	 * @return bool
	 */
	public static function set_sender_id( $sender_id ) {
		self::ensure_defaults();
		$updated = update_option( self::OPTION_SENDER_ID, (string) $sender_id, false );
		self::force_no_autoload( self::OPTION_SENDER_ID );
		return $updated;
	}

	/**
	 * Deletes the Sender ID option.
	 *
	 * @return bool
	 */
	public static function delete_sender_id() {
		return delete_option( self::OPTION_SENDER_ID );
	}

	/**
	 * Returns true when token and sender are both set.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return self::has_api_token() && '' !== self::get_sender_id();
	}

	/**
	 * Stores a one-time admin notice for the current user.
	 *
	 * @param string $type    Notice type: success|error|warning|info.
	 * @param string $message Notice message.
	 * @return void
	 */
	public static function set_notice( $type, $message ) {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		set_transient(
			self::TRANSIENT_NOTICE . $user_id,
			array(
				'type'    => sanitize_key( $type ),
				'message' => Wenova_Link_Validator::sanitize_notice_text( $message ),
			),
			120
		);
	}

	/**
	 * Consumes and returns the current user's admin notice.
	 *
	 * @return array{type:string,message:string}|null
	 */
	public static function consume_notice() {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return null;
		}

		$key    = self::TRANSIENT_NOTICE . $user_id;
		$notice = get_transient( $key );
		delete_transient( $key );

		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return null;
		}

		return array(
			'type'    => isset( $notice['type'] ) ? (string) $notice['type'] : 'info',
			'message' => Wenova_Link_Validator::sanitize_notice_text( $notice['message'] ),
		);
	}

	/**
	 * Atomically claims a send request id to prevent duplicate SMS.
	 *
	 * Uses add_option() so concurrent claims for the same id cannot both succeed.
	 *
	 * @param string $request_id Unique request id.
	 * @return bool True when newly claimed, false when already used/invalid.
	 */
	public static function claim_request_id( $request_id ) {
		$request_id = is_string( $request_id ) ? $request_id : '';
		if ( '' === $request_id || strlen( $request_id ) > 64 ) {
			return false;
		}

		if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $request_id ) ) {
			return false;
		}

		$option_name = self::DEDUP_OPTION . md5( $request_id );
		$expires     = (string) ( time() + ( 15 * MINUTE_IN_SECONDS ) );

		// add_option fails when the row already exists — atomic under MySQL.
		// Do not delete+reclaim expired rows here: that recreate race would allow
		// two concurrent claims after expiry. Same request_id stays blocked until uninstall cleanup.
		return (bool) add_option( $option_name, $expires, '', 'no' );
	}

	/**
	 * Deletes all plugin options and related rows for the current site only.
	 *
	 * @return void
	 */
	public static function uninstall() {
		self::delete_api_token();
		self::delete_sender_id();

		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . self::TRANSIENT_NOTICE ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::TRANSIENT_NOTICE ) . '%',
				$wpdb->esc_like( self::DEDUP_OPTION ) . '%',
				$wpdb->esc_like( '_transient_' . self::DEDUP_OPTION ) . '%'
			)
		);
	}
}
