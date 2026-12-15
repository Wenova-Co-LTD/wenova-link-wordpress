<?php
/**
 * Minimal WordPress stubs for offline plugin unit tests.
 *
 * @package Wenova_Link
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

if ( ! defined( 'WENOVA_LINK_API_ENDPOINT' ) ) {
	define( 'WENOVA_LINK_API_ENDPOINT', 'https://apimicroservices.wenova.fun/sms/package' );
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;
		public function __construct( $code = '', $message = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
		}
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) { return $text; }
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = null ) { return $text; }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		$str = (string) $str;
		$str = str_replace( "\0", '', $str );
		$str = preg_replace( '/[\r\n\t]+/', ' ', $str );
		return trim( $str );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $key ) );
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}
if ( ! function_exists( 'wp_remote_post' ) ) {
	function wp_remote_post() {
		return new WP_Error( 'http_request_failed', 'wp_remote_post should not be called in mocked tests' );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $string ) {
		return trim( strip_tags( (string) $string ) );
	}
}

$GLOBALS['wenova_link_test_options'] = array();

if ( ! function_exists( 'add_option' ) ) {
	function add_option( $option, $value = '', $deprecated = '', $autoload = 'yes' ) {
		if ( array_key_exists( $option, $GLOBALS['wenova_link_test_options'] ) ) {
			return false;
		}
		$GLOBALS['wenova_link_test_options'][ $option ] = $value;
		return true;
	}
}
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $option, $default = false ) {
		if ( array_key_exists( $option, $GLOBALS['wenova_link_test_options'] ) ) {
			return $GLOBALS['wenova_link_test_options'][ $option ];
		}
		return $default;
	}
}
if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $option ) {
		if ( ! array_key_exists( $option, $GLOBALS['wenova_link_test_options'] ) ) {
			return false;
		}
		unset( $GLOBALS['wenova_link_test_options'][ $option ] );
		return true;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $option, $value, $autoload = null ) {
		$GLOBALS['wenova_link_test_options'][ $option ] = $value;
		return true;
	}
}
if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id() { return 1; }
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $transient, $value, $expiration = 0 ) {
		$GLOBALS['wenova_link_test_options'][ '_transient_' . $transient ] = $value;
		return true;
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $transient ) {
		$key = '_transient_' . $transient;
		return array_key_exists( $key, $GLOBALS['wenova_link_test_options'] ) ? $GLOBALS['wenova_link_test_options'][ $key ] : false;
	}
}
if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $transient ) {
		return delete_option( '_transient_' . $transient );
	}
}

require_once dirname( __DIR__ ) . '/includes/class-wenova-link-validator.php';
require_once dirname( __DIR__ ) . '/includes/class-wenova-link-options.php';
require_once dirname( __DIR__ ) . '/includes/class-wenova-link-api-response.php';
require_once dirname( __DIR__ ) . '/includes/class-wenova-link-api-client.php';
