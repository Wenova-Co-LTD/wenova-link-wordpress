<?php
/**
 * Offline test runner for Wenova Link.
 *
 * @package Wenova_Link
 */

require_once __DIR__ . '/bootstrap.php';

$failures = 0;

function wenova_link_assert( $condition, $message ) {
	global $failures;
	if ( $condition ) {
		echo 'PASS  ' . $message . PHP_EOL;
		return;
	}
	++$failures;
	echo 'FAIL  ' . $message . PHP_EOL;
}

echo "== Validator ==\n";
wenova_link_assert( true === Wenova_Link_Validator::validate_phone_number( '2012345678' ), 'accepts 20XXXXXXXX phone' );
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_phone_number( '8562012345678' ) ), 'rejects phone with 856 prefix' );
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_phone_number( '' ) ), 'rejects empty phone' );
$lao = "ສະບາຍດີ ทดสอบ hello\nline2";
wenova_link_assert( true === Wenova_Link_Validator::validate_message( $lao ), 'accepts Lao/Thai/English with newline' );
wenova_link_assert( "ສະບາຍດີ ทดสอบ hello\nline2" === Wenova_Link_Validator::sanitize_message( "ສະບາຍດີ ทดสอบ hello\r\nline2" ), 'preserves Unicode and normalizes CRLF to LF' );
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_message( 'See https://example.com' ) ), 'rejects messages with links' );
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_message( str_repeat( 'a', 501 ) ) ), 'rejects messages over 500 chars' );

echo "\n== API response ==\n";
$accepted = Wenova_Link_Api_Response::from_http( 200, wp_json_encode( array( 'success' => true, 'message' => 'Request successful', 'data' => array( 'resultCode' => '20000', 'resultDesc' => 'success' ), 'statusCode' => 200 ) ) );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_ACCEPTED === $accepted->outcome, 'gateway 20000 => accepted' );
$unconfirmed = Wenova_Link_Api_Response::from_http( 200, wp_json_encode( array( 'success' => true, 'message' => 'Request successful', 'data' => array() ) ) );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === $unconfirmed->outcome, 'success without resultCode => unconfirmed' );
$rejected = Wenova_Link_Api_Response::from_http( 404, wp_json_encode( array( 'statusCode' => 404, 'message' => 'SMS API token not found', 'code' => 30307 ) ) );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_REJECTED === $rejected->outcome, 'business error => rejected' );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === Wenova_Link_Api_Response::from_http( 200, '<html>oops</html>' )->outcome, 'invalid JSON => unconfirmed' );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === Wenova_Link_Api_Response::from_wp_error( new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' ) )->outcome, 'timeout => unconfirmed' );
$gateway_fail = Wenova_Link_Api_Response::from_http( 200, wp_json_encode( array( 'success' => true, 'data' => array( 'resultCode' => '50000', 'resultDesc' => 'invalid header' ) ) ) );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_REJECTED === $gateway_fail->outcome, 'non-20000 resultCode => rejected' );

echo "\n== API client mock transport ==\n";
$captured = null;
$client = new Wenova_Link_Api_Client( function ( $url, $args ) use ( &$captured ) {
	$captured = array( 'url' => $url, 'args' => $args );
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'success' => true, 'message' => 'Request successful', 'data' => array( 'resultCode' => '20000', 'resultDesc' => 'success' ) ) ) );
} );
$result = $client->send_sms( 'MY-SENDER', '2012345678', 'ທົດສອบ OTP 123', 'secret-token-value' );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_ACCEPTED === $result->outcome, 'mock send returns accepted' );
wenova_link_assert( WENOVA_LINK_API_ENDPOINT === $captured['url'], 'uses fixed endpoint' );
wenova_link_assert( 0 === (int) $captured['args']['redirection'], 'disables redirects' );
wenova_link_assert( true === $captured['args']['sslverify'], 'SSL verify enabled' );
wenova_link_assert( 15 === (int) $captured['args']['timeout'], 'timeout is 15 seconds' );
$body = json_decode( $captured['args']['body'], true );
wenova_link_assert( is_array( $body ), 'body is JSON object' );
wenova_link_assert( 'MY-SENDER' === $body['header'], 'header is Sender ID' );
wenova_link_assert( '2012345678' === $body['phoneNumber'], 'phoneNumber is string digits' );
wenova_link_assert( 'ທົດສອบ OTP 123' === $body['message'], 'Unicode message preserved in JSON' );
wenova_link_assert( 'secret-token-value' === $body['token'], 'token sent in JSON body' );
wenova_link_assert( true === $body['usePackage'], 'usePackage is boolean true' );
wenova_link_assert( ! isset( $captured['args']['headers']['Authorization'] ), 'no Authorization header' );
$deny_client = new Wenova_Link_Api_Client( function () { return new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 15000 milliseconds' ); } );
$deny_result = $deny_client->send_sms( 'MY-SENDER', '2012345678', 'hello', 'token' );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === $deny_result->outcome, 'client maps timeout to unconfirmed' );
wenova_link_assert( false === strpos( strtolower( $deny_result->message ), 'secret-token-value' ), 'token not present in timeout message' );

echo "\n== Security regressions ==\n";
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_phone_number( array( '2012345678' ) ) ), 'rejects array phone number' );
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_message( array( 'hello' ) ) ), 'rejects array message' );
wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_api_token( array( 'x' ) ) ), 'rejects array token' );
$xss_notice = Wenova_Link_Validator::sanitize_notice_text( '<img src=x onerror=alert(1)>stolen' );
wenova_link_assert( false === strpos( $xss_notice, '<' ), 'notice sanitizer strips HTML tags' );
wenova_link_assert( false === strpos( $xss_notice, 'onerror' ), 'notice sanitizer removes event handlers' );
$xss_reject = Wenova_Link_Api_Response::from_http( 400, wp_json_encode( array( 'statusCode' => 400, 'message' => '<script>alert(1)</script>bad token', 'code' => 30307 ) ) );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_REJECTED === $xss_reject->outcome, 'API HTML error still rejected outcome' );
wenova_link_assert( false === strpos( $xss_reject->message, '<script>' ), 'API HTML stripped from user message' );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === Wenova_Link_Api_Response::from_http( 200, '{}' )->outcome, 'HTTP 200 alone is not success' );
$success_no_gateway = Wenova_Link_Api_Response::from_http( 200, wp_json_encode( array( 'success' => true, 'message' => 'Request successful' ) ) );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === $success_no_gateway->outcome, 'success without gateway code is unconfirmed' );
$GLOBALS['wenova_link_test_options'] = array();
wenova_link_assert( true === Wenova_Link_Options::claim_request_id( 'req-abc-123' ), 'first claim_request_id succeeds' );
wenova_link_assert( false === Wenova_Link_Options::claim_request_id( 'req-abc-123' ), 'second claim_request_id is rejected (atomic dedupe)' );
wenova_link_assert( false === Wenova_Link_Options::claim_request_id( 'bad.id!' ), 'rejects malformed request ids' );

wenova_link_assert( is_wp_error( Wenova_Link_Validator::validate_phone_number( "2012345678,2099999999" ) ), 'rejects multi-recipient comma list' );
$oversized_client = new Wenova_Link_Api_Client( function () {
	return array(
		'response' => array( 'code' => 200 ),
		'body'     => str_repeat( 'A', Wenova_Link_Api_Client::MAX_RESPONSE_BYTES + 1 ),
	);
} );
$oversized = $oversized_client->send_sms( 'MY-SENDER', '2012345678', 'hello', 'token' );
wenova_link_assert( Wenova_Link_Api_Response::OUTCOME_UNCONFIRMED === $oversized->outcome, 'oversized API body is unconfirmed (not success)' );
$GLOBALS['wenova_link_test_options'] = array();
wenova_link_assert( true === Wenova_Link_Options::claim_request_id( 'req-expire-1' ), 'claim before expiry simulation' );
// Simulate expired row still present: second claim must still fail (no reclaim race).
$GLOBALS['wenova_link_test_options'][ Wenova_Link_Options::DEDUP_OPTION . md5( 'req-expire-1' ) ] = (string) ( time() - 10 );
wenova_link_assert( false === Wenova_Link_Options::claim_request_id( 'req-expire-1' ), 'expired request id is not reclaimed' );


echo "\n";
if ( $failures > 0 ) {
	echo "FAILED: {$failures} assertion(s)\n";
	exit( 1 );
}
echo "All tests passed.\n";
exit( 0 );
