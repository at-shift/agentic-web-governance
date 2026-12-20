<?php
/**
 * Exercises the governance path through the MCP Adapter HTTP transport.
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

const AWG_E2E_ENDPOINT = 'http://127.0.0.1:8081/wp-json/mcp/mcp-adapter-default-server';
const AWG_E2E_PROTOCOL = '2026-07-28';
const AWG_E2E_ABILITY  = 'agentic-web-governance/site-summary';

$runtime_dir     = __DIR__ . '/runtime';
$wordpress_dir   = $runtime_dir . '/wordpress';
$credentials_file = $runtime_dir . '/credentials.json';

if ( ! is_file( $credentials_file ) || ! is_file( $wordpress_dir . '/wp-load.php' ) ) {
	fail( 'Run npm run e2e:wordpress:setup first.' );
}

$credentials = json_decode( (string) file_get_contents( $credentials_file ), true );
if ( ! is_array( $credentials ) ) {
	fail( 'The E2E credentials file is invalid.' );
}

require $wordpress_dir . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

global $wp_version;
assert_same( '7.2', $wp_version, 'WordPress version' );
assert_true( is_plugin_active( 'mcp-adapter/mcp-adapter.php' ), 'MCP Adapter is inactive.' );
assert_true(
	is_plugin_active( 'agentic-web-governance-reference/agentic-web-governance-reference.php' ),
	'Reference plugin is inactive.'
);
$mcp_data = get_plugin_data( WP_PLUGIN_DIR . '/mcp-adapter/mcp-adapter.php', false, false );
assert_same( '0.7.4', $mcp_data['Version'] ?? null, 'MCP Adapter version' );
pass( 'Pinned WordPress and MCP Adapter versions are active' );

$debug_log = WP_CONTENT_DIR . '/debug.log';
if ( false === file_put_contents( $debug_log, '' ) ) {
	fail( 'Could not reset the WordPress debug log.' );
}

$unauthenticated = request(
	null,
	array(
		'jsonrpc' => '2.0',
		'id'      => 1,
		'method'  => 'tools/list',
		'params'  => array(),
	)
);
assert_true(
	in_array( $unauthenticated['status'], array( 401, 403 ), true ),
	'Unauthenticated tools/list was not rejected.'
);
assert_true( empty( $unauthenticated['headers']['mcp-session-id'] ), 'Rejected request created a session.' );
pass( 'Unauthenticated sessionless MCP discovery is rejected' );

$admin_auth = array( $credentials['admin_username'], $credentials['admin_app_password'] );
$blocked_auth = array( $credentials['blocked_username'], $credentials['blocked_app_password'] );

// The current Adapter still serves the session-based revision used by the
// deployed-site verifier. Exercise its storage limit without widening AWG's
// application-version baseline or persisting an oversized session.
$admin_user_id = (int) $credentials['admin_user_id'];
wp_cache_delete( $admin_user_id, 'user_meta' );
$sessions_before = get_user_meta( $admin_user_id, 'mcp_adapter_sessions', true );
$oversized = request(
	$admin_auth,
	array(
		'jsonrpc' => '2.0',
		'id'      => 5,
		'method'  => 'initialize',
		'params'  => array(
			'protocolVersion' => '2025-11-25',
			'capabilities'    => array(
				'experimental' => array(
					'awg-storage-limit-test' => array( 'padding' => str_repeat( 'x', 8192 ) ),
				),
			),
			'clientInfo'      => array( 'name' => 'awg-storage-limit-test', 'version' => '0.1.0' ),
		),
	),
	'2025-11-25'
);
assert_same( 200, $oversized['status'], 'Oversized initialization HTTP status' );
assert_same( -32602, $oversized['json']['error']['code'] ?? null, 'Oversized initialization error' );
assert_contains( '4096', $oversized['json']['error']['message'] ?? '', 'Initialization was not rejected by the session-storage limit.' );
assert_true( empty( $oversized['headers']['mcp-session-id'] ), 'Oversized initialization created a session.' );
wp_cache_delete( $admin_user_id, 'user_meta' );
assert_same( $sessions_before, get_user_meta( $admin_user_id, 'mcp_adapter_sessions', true ), 'Session storage after rejected initialization' );
pass( 'Oversized initialization is rejected without creating or changing session storage' );

$tools = mcp_call( $admin_auth, 11, 'tools/list' );
assert_true( empty( $tools['headers']['mcp-session-id'] ), 'Sessionless discovery created a session.' );
$tool_names = array_column( $tools['result']['tools'] ?? array(), 'name' );
foreach (
	array(
		'mcp-adapter-discover-abilities',
		'mcp-adapter-get-ability-info',
		'mcp-adapter-execute-ability',
	) as $expected_tool
) {
	assert_true( in_array( $expected_tool, $tool_names, true ), 'Missing MCP tool: ' . $expected_tool );
}
pass( 'The 2026 sessionless server lists its three Ability tools' );

$discovery = call_tool( $admin_auth, 12, 'mcp-adapter-discover-abilities', array() );
assert_false( $discovery['result']['isError'] ?? true, 'Ability discovery returned an error.' );
$abilities = $discovery['result']['structuredContent']['abilities'] ?? array();
assert_true(
	in_array( AWG_E2E_ABILITY, array_column( $abilities, 'name' ), true ),
	'Reference Ability was not discoverable over MCP.'
);
pass( 'The MCP-only reference Ability is discoverable' );
assert_true( wp_has_ability( 'agentic-web-governance/e2e-hidden' ), 'Hidden Ability fixture was not registered.' );
assert_false(
	in_array( 'agentic-web-governance/e2e-hidden', array_column( $abilities, 'name' ), true ),
	'Hidden Ability appeared in MCP discovery.'
);

// A private Ability must be indistinguishable from a missing one. Do not turn
// the Adapter's discovery suggestions into an application inventory leak.
$missing = call_tool( $admin_auth, 13, 'mcp-adapter-execute-ability', array(
	'ability_name' => 'agentic-web-governance/does-not-exist',
	'parameters'   => new stdClass(),
) );
$hidden = call_tool( $admin_auth, 14, 'mcp-adapter-execute-ability', array(
	'ability_name' => 'agentic-web-governance/e2e-hidden',
	'parameters'   => new stdClass(),
) );
assert_true( true === ( $missing['result']['isError'] ?? false ), 'Missing Ability did not return a tool error.' );
assert_true( true === ( $hidden['result']['isError'] ?? false ), 'Hidden Ability was externally callable.' );
// The MCP wrapper may project WP_Error into text, so inspect the application
// error code at its authoritative boundary rather than invent a wire field.
wp_set_current_user( $admin_user_id );
foreach ( array( 'agentic-web-governance/does-not-exist', 'agentic-web-governance/e2e-hidden' ) as $ability_name ) {
	$permission = \WP\MCP\Abilities\ExecuteAbilityAbility::check_permission( array( 'ability_name' => $ability_name ) );
	assert_true( is_wp_error( $permission ), 'Missing or hidden Ability did not return WP_Error.' );
	assert_same( 'ability_not_found', $permission->get_error_code(), 'Unavailable Ability error code' );
}
wp_set_current_user( 0 );
assert_false( str_contains( json_encode( $hidden['result'] ), 'awg-private-fixture-marker' ), 'Hidden Ability metadata was disclosed.' );
pass( 'Unknown and non-exposed Abilities share the safe not-found error' );

reset_governance_state( (int) $credentials['admin_user_id'] );

$blocked = execute_reference_ability( $blocked_auth, 21 );
assert_true( true === ( $blocked['result']['isError'] ?? false ), 'Capability-less user was not denied.' );
assert_contains(
	'Permission denied',
	tool_text( $blocked ),
	'Application permission denial was not returned through MCP.'
);
pass( 'The target WordPress permission callback remains authoritative' );

$successful_results = array();
for ( $index = 1; $index <= 10; ++$index ) {
	$response = execute_reference_ability( $admin_auth, 100 + $index );
	assert_false( $response['result']['isError'] ?? true, 'Authorized call ' . $index . ' failed.' );
	$result = $response['result']['structuredContent'] ?? array();
	assert_true( true === ( $result['success'] ?? false ), 'Authorized call did not report success.' );
	$successful_results[] = $result['data'] ?? null;
}

$summary = $successful_results[0] ?? array();
assert_same( 'Agentic Web Governance E2E', $summary['name'] ?? null, 'Ability site name' );
assert_same( 'http://127.0.0.1:8081/', $summary['url'] ?? null, 'Ability home URL' );
pass( 'Ten authorized MCP calls return the expected site summary' );

$limited = execute_reference_ability( $admin_auth, 111 );
assert_true( true === ( $limited['result']['isError'] ?? false ), 'The eleventh call was not denied.' );
assert_contains( 'Governance policy denied', tool_text( $limited ), 'Governance denial was not returned through MCP.' );
pass( 'The eleventh call is denied by governance' );

wp_cache_delete( 'awg_reference_evidence', 'options' );
// This verifier deletes the option before separate HTTP requests recreate it.
// Clear WordPress's negative option cache as well as the value cache before the
// originating CLI process reads the database again.
wp_cache_delete( 'notoptions', 'options' );
$evidence = get_option( 'awg_reference_evidence', array() );
assert_true( is_array( $evidence ), 'Evidence option is not an array.' );
assert_true( count( $evidence ) <= 100, 'Evidence exceeded its configured bound.' );

$allowed = events_of_type( $evidence, 'policy.allowed' );
$denied  = events_of_type( $evidence, 'policy.denied' );
$started = events_of_type( $evidence, 'execution.started' );
$succeeded = events_of_type( $evidence, 'execution.succeeded' );

assert_same( 10, count( $allowed ), 'Allowed-decision evidence count' );
assert_same( 2, count( $denied ), 'Denied-decision evidence count' );
assert_same( 10, count( $started ), 'Started-execution evidence count' );
assert_same( 10, count( $succeeded ), 'Succeeded-execution evidence count' );

$application_denials = array_values(
	array_filter(
		$denied,
		static fn( array $event ): bool => false === ( $event['application_permission'] ?? null )
	)
);
$rate_denials = array_values(
	array_filter(
		$denied,
		static fn( array $event ): bool => in_array( 'rate_limit_exceeded', $event['reason_codes'] ?? array(), true )
	)
);
assert_same( 1, count( $application_denials ), 'Application denial evidence count' );
assert_same( 1, count( $rate_denials ), 'Rate-limit denial evidence count' );

$forbidden_fields = array( 'input', 'output', 'parameters', 'data', 'result' );
foreach ( $evidence as $event ) {
	foreach ( $forbidden_fields as $field ) {
		assert_false( array_key_exists( $field, $event ), 'Evidence contains raw field: ' . $field );
	}
}
assert_false(
	str_contains( wp_json_encode( $evidence ), 'Agentic Web Governance E2E' ),
	'Evidence serialized the Ability output.'
);
pass( 'Evidence proves one reservation per call and excludes raw input/output' );

// Compare the real Core path with the real MCP probe/execute path. Only
// synthetic input is stored in this isolated instrumentation option.
$fixture_ability = 'agentic-web-governance/e2e-input';
delete_option( 'awg_e2e_input_observations' );
wp_set_current_user( $admin_user_id );
$direct = wp_get_ability( $fixture_ability )->execute( array( 'count' => '2' ) );
assert_same( array( 'count' => 2 ), $direct, 'Direct prepared result' );
$direct_state = get_option( 'awg_e2e_input_observations', array() );
assert_same( array( array( 'count' => 2 ) ), $direct_state['permission'] ?? null, 'Direct permission input' );
assert_same( array( array( 'count' => 2 ) ), $direct_state['policy'] ?? null, 'Direct policy reservations' );
wp_set_current_user( 0 );
delete_option( 'awg_e2e_input_observations' );

foreach ( array( new stdClass(), array( 'count' => array() ), array( 'count' => '0' ), array( 'count' => 6 ) ) as $index => $invalid_input ) {
	$invalid = call_tool( $admin_auth, 200 + $index, 'mcp-adapter-execute-ability', array(
		'ability_name' => $fixture_ability,
		'parameters'   => $invalid_input,
	) );
	assert_true( true === ( $invalid['result']['isError'] ?? false ), 'Invalid fixture input was accepted.' );
	wp_cache_delete( 'awg_e2e_input_observations', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	assert_same( array(), get_option( 'awg_e2e_input_observations', array() ), 'Invalid input reached permission, policy, or execution' );
}
pass( 'Invalid MCP input is rejected before permission, governance reservation, and execution' );

$prepared = call_tool( $admin_auth, 210, 'mcp-adapter-execute-ability', array(
	'ability_name' => $fixture_ability,
	'parameters'   => array( 'count' => '2' ),
) );
assert_false( $prepared['result']['isError'] ?? true, 'Normalized fixture call failed.' );
assert_same( $direct, $prepared['result']['structuredContent']['data'] ?? null, 'Direct/MCP prepared result parity' );
wp_cache_delete( 'awg_e2e_input_observations', 'options' );
wp_cache_delete( 'notoptions', 'options' );
$prepared_state = get_option( 'awg_e2e_input_observations', array() );
assert_true( count( $prepared_state['permission'] ?? array() ) >= 2, 'MCP permission probe and execute were not both observed.' );
foreach ( $prepared_state['permission'] as $input ) {
	assert_same( array( 'count' => 2 ), $input, 'Prepared MCP permission input' );
}
assert_same( array( array( 'count' => 2 ) ), $prepared_state['policy'] ?? null, 'One normalized MCP call reserves policy once' );
assert_same( array( array( 'count' => 2 ) ), $prepared_state['execution'] ?? null, 'One normalized MCP execution' );
pass( 'Core and MCP authorize the same normalized input with one governance reservation' );

$prepared_denied = call_tool( $blocked_auth, 211, 'mcp-adapter-execute-ability', array(
	'ability_name' => $fixture_ability,
	'parameters'   => array( 'count' => '2' ),
) );
assert_true( true === ( $prepared_denied['result']['isError'] ?? false ), 'Normalized input bypassed application permission.' );
wp_cache_delete( 'awg_e2e_input_observations', 'options' );
$denied_state = get_option( 'awg_e2e_input_observations', array() );
assert_same( $prepared_state['permission'], $denied_state['permission'] ?? null, 'Missing required capability reached the permission callback' );
assert_same( false, end( $denied_state['native_permission'] ), 'Missing required capability was not denied before governance' );
assert_same( $prepared_state['policy'], $denied_state['policy'] ?? null, 'Denied principal reserved policy' );
assert_same( $prepared_state['execution'], $denied_state['execution'] ?? null, 'Denied principal executed' );
pass( 'Required-capability denial survives governance without callback, reservation, or execution' );

// Sanitization can invalidate a value that passed the first validation. Exercise
// the real 7.2 preparation path; never repair it in a late MCP filter.
delete_option( 'awg_e2e_input_observations' );
wp_set_current_user( $admin_user_id );
$trimmed_invalid = wp_get_ability( $fixture_ability )->execute( array( 'count' => 2, 'label' => '   ' ) );
assert_true( is_wp_error( $trimmed_invalid ), 'Direct sanitization accepted a now-empty required label.' );
assert_same( 'ability_invalid_input', $trimmed_invalid->get_error_code(), 'Changed-value validation error' );
wp_set_current_user( 0 );
$trimmed_invalid = call_tool( $admin_auth, 212, 'mcp-adapter-execute-ability', array(
	'ability_name' => $fixture_ability,
	'parameters' => array( 'count' => 2, 'label' => '   ' ),
) );
assert_true( true === ( $trimmed_invalid['result']['isError'] ?? false ), 'MCP sanitization accepted an empty label.' );
wp_cache_delete( 'awg_e2e_input_observations', 'options' );
wp_cache_delete( 'notoptions', 'options' );
$trimmed_state = get_option( 'awg_e2e_input_observations', array() );
assert_same( array( '   ', '', '   ', '' ), array_column( $trimmed_state['validation'] ?? array(), 'label' ), 'Direct/MCP validation before and after sanitization' );
foreach ( array( 'permission', 'native_permission', 'policy', 'execution' ) as $stage ) {
	assert_false( isset( $trimmed_state[ $stage ] ), 'Invalid sanitized input reached ' . $stage );
}
pass( 'Direct and MCP input changed by sanitization is revalidated before every permission and effect' );

delete_option( 'awg_e2e_input_observations' );
$sanitized = call_tool( $admin_auth, 213, 'mcp-adapter-execute-ability', array(
	'ability_name' => $fixture_ability,
	'parameters' => array( 'count' => '2', 'label' => '  safe  ' ),
) );
assert_same( array( 'count' => 2, 'label' => 'safe' ), $sanitized['result']['structuredContent']['data'] ?? null, 'Sanitized MCP output' );
wp_cache_delete( 'awg_e2e_input_observations', 'options' );
// This CLI process cached the deletion; HTTP recreated the option elsewhere.
wp_cache_delete( 'notoptions', 'options' );
$sanitized_state = get_option( 'awg_e2e_input_observations', array() );
assert_same( array( array( 'count' => 2, 'label' => 'safe' ) ), $sanitized_state['policy'] ?? null, 'Sanitized MCP invocation reserves policy once' );
assert_same( $sanitized_state['policy'], $sanitized_state['execution'] ?? null, 'Permission/effect binds sanitized input' );
assert_true( count( $sanitized_state['permission'] ?? array() ) >= 2, 'Sanitized MCP probe and execute were not both observed.' );
foreach ( $sanitized_state['permission'] ?? array() as $input ) {
	assert_same( $sanitized_state['policy'][0], $input, 'Permission callback received different sanitized input' );
}
pass( 'MCP permission and execution bind sanitized input with one reservation' );

// Exercise the native REST handler as a separate path, using authenticated HTTP.
// Ordinary application passwords here do not establish agent-scoped/OAuth proof.
foreach ( array( $admin_auth, $blocked_auth ) as $index => $auth ) {
	$rest = wp_remote_post( 'http://127.0.0.1:8081/wp-json/wp-abilities/v1/abilities/' . $fixture_ability . '/run', array(
		'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Basic ' . base64_encode( $auth[0] . ':' . $auth[1] ) ),
		'body' => wp_json_encode( array( 'input' => array( 'count' => '2', 'label' => '  safe  ' ) ) ),
	) );
	assert_false( is_wp_error( $rest ), 'Native REST request failed.' );
	assert_same( 0 === $index ? 200 : 403, wp_remote_retrieve_response_code( $rest ), 'Native REST capability status' );
	wp_cache_delete( 'awg_e2e_input_observations', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	$rest_state = get_option( 'awg_e2e_input_observations', array() );
	if ( 0 === $index ) {
		assert_same( array( 'count' => 2, 'label' => 'safe' ), json_decode( wp_remote_retrieve_body( $rest ), true ), 'Native REST prepared result' );
		$rest_allowed_state = $rest_state;
	} else {
		foreach ( array( 'permission', 'policy', 'execution' ) as $stage ) {
			assert_same( $rest_allowed_state[ $stage ], $rest_state[ $stage ] ?? null, 'Denied REST call reached ' . $stage );
		}
		assert_same( false, end( $rest_state['native_permission'] ), 'REST did not preserve native capability denial' );
	}
}
wp_set_current_user( (int) $credentials['blocked_user_id'] );
$direct_denied = wp_get_ability( $fixture_ability )->execute( array( 'count' => 2 ) );
assert_true( is_wp_error( $direct_denied ), 'Direct call bypassed required capabilities.' );
assert_same( 'ability_invalid_permissions', $direct_denied->get_error_code(), 'Direct required-capability denial code' );
wp_set_current_user( 0 );
pass( 'Direct, native REST, and MCP paths preserve required-capability denial' );

// The Adapter retains 0.7.2's relaxed headers only for negotiated older revisions.
// The current sessionless contract must still reject a headerless request.
$headerless = request( $admin_auth, array( 'jsonrpc' => '2.0', 'id' => 220, 'method' => 'tools/list' ), AWG_E2E_PROTOCOL, false );
assert_same( 400, $headerless['status'], 'Current revision without version header' );
assert_true( empty( $headerless['headers']['mcp-session-id'] ), 'Headerless refusal created a session.' );
pass( 'MCP 2026-07-28 still requires its version header after the Adapter compatibility fix' );

// initialize is a separate, older transport path in this test. Preserve the
// malformed value so the actual Adapter, not this verifier, classifies it.
$malformed = request( $admin_auth, array( 'jsonrpc' => '2.0', 'id' => 221, 'method' => 'initialize', 'params' => 'invalid' ), '2025-11-25' );
assert_same( -32602, $malformed['json']['error']['code'] ?? null, 'Malformed initialize parameter code' );
assert_contains( 'Expected object, got string', $malformed['json']['error']['message'] ?? '', 'Malformed initialize error identifies the types.' );
assert_true( empty( $malformed['headers']['mcp-session-id'] ), 'Malformed initialization created a session.' );
pass( 'Malformed initialization returns typed invalid-params without creating a session' );

delete_option( 'awg_e2e_input_observations' );
$failure = call_tool( $admin_auth, 222, 'mcp-adapter-execute-ability', array(
	'ability_name' => $fixture_ability,
	'parameters'   => array( 'count' => 2, 'label' => 'fail after recording' ),
) );
assert_same( true, $failure['result']['isError'] ?? null, 'Thrown callback result classification' );
assert_contains( 'The callback threw an exception.', $failure['result']['content'][0]['text'] ?? '', 'Client receives a fixed callback error.' );
assert_false( str_contains( wp_json_encode( $failure ), 'awg-e2e-internal-exception-marker' ), 'The client received private exception detail.' );
wp_cache_delete( 'awg_e2e_input_observations', 'options' );
wp_cache_delete( 'notoptions', 'options' );
$failure_state = get_option( 'awg_e2e_input_observations', array() );
$effect = array( array( 'count' => 2, 'label' => 'fail after recording' ) );
assert_same( $effect, $failure_state['policy'] ?? null, 'Failure reserved policy once' );
assert_same( $effect, $failure_state['execution'] ?? null, 'The synthetic effect persisted despite the wire error' );
pass( 'Adapter withholds internal exception detail after a recorded synthetic effect' );

$debug_output = (string) file_get_contents( $debug_log );
foreach ( array( 'PHP Fatal error', 'PHP Parse error', 'PHP Warning', 'PHP Notice', 'PHP Deprecated' ) as $php_problem ) {
	assert_false( str_contains( $debug_output, $php_problem ), 'WordPress debug log contains: ' . $php_problem );
}
pass( 'The accepted flow emits no PHP runtime warnings or fatal errors' );

echo "\nWordPress MCP governance E2E: ACCEPTED\n";

function mcp_call( array $auth, int $id, string $method, array $params = array() ): array {
	$response = request(
		$auth,
		array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'method'  => $method,
			'params'  => $params,
		)
	);
	if ( 200 !== $response['status'] ) {
		fail( $method . ' HTTP status expected 200, got ' . $response['status'] . '. Response: ' . $response['body'] );
	}
	assert_true( is_array( $response['json'] ), $method . ' did not return JSON.' );
	assert_false( isset( $response['json']['error'] ), $method . ' returned a JSON-RPC error.' );

	return array_merge( $response['json'], array( 'headers' => $response['headers'] ) );
}

function call_tool( array $auth, int $id, string $tool, array $arguments ): array {
	return mcp_call(
		$auth,
		$id,
		'tools/call',
		array(
			'name'      => $tool,
			'arguments' => array() === $arguments ? new stdClass() : $arguments,
		)
	);
}

function execute_reference_ability( array $auth, int $id ): array {
	return call_tool(
		$auth,
		$id,
		'mcp-adapter-execute-ability',
		array(
			'ability_name' => AWG_E2E_ABILITY,
			'parameters'   => new stdClass(),
		)
	);
}

function request( ?array $auth, array $payload, string $protocol = AWG_E2E_PROTOCOL, bool $include_version_header = true ): array {
	$method = $payload['method'] ?? null;
	if ( ! is_string( $method ) ) {
		fail( 'MCP request method is missing.' );
	}
	$params = $payload['params'] ?? array();
	// MCP 2026-07-28 is sessionless. Each request carries the exact revision and
	// client context, so this verifier cannot accidentally pass by reusing a
	// legacy 2025 session negotiated by an initialize request.
	if ( AWG_E2E_PROTOCOL === $protocol ) {
		assert_true( is_array( $params ), 'Sessionless test parameters must support _meta.' );
		$params['_meta'] = array(
			'io.modelcontextprotocol/protocolVersion'    => AWG_E2E_PROTOCOL,
			'io.modelcontextprotocol/clientCapabilities' => new stdClass(),
			'io.modelcontextprotocol/clientInfo'         => array(
				'name'    => 'agentic-web-governance-e2e',
				'version' => '0.1.0',
			),
		);
	}
	$payload['params'] = $params;

	$headers = array(
		'Accept: application/json, text/event-stream',
		'Content-Type: application/json',
		'Mcp-Method: ' . $method,
	);
	if ( $include_version_header ) {
		$headers[] = 'MCP-Protocol-Version: ' . $protocol;
	}
	if ( in_array( $method, array( 'tools/call', 'resources/read', 'prompts/get' ), true ) ) {
		$name_field = 'resources/read' === $method ? 'uri' : 'name';
		$headers[] = 'Mcp-Name: ' . (string) ( $params[ $name_field ] ?? '' );
	}

	$response_headers = array();
	$handle = curl_init( AWG_E2E_ENDPOINT );
	curl_setopt_array(
		$handle,
		array(
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode( $payload, JSON_UNESCAPED_SLASHES ),
			CURLOPT_HTTPHEADER     => $headers,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 15,
			CURLOPT_HEADERFUNCTION => static function ( $curl, string $line ) use ( &$response_headers ): int {
				$length = strlen( $line );
				if ( ! str_contains( $line, ':' ) ) {
					return $length;
				}
				list( $name, $value ) = explode( ':', $line, 2 );
				$response_headers[ strtolower( trim( $name ) ) ][] = trim( $value );
				return $length;
			},
		)
	);
	if ( null !== $auth ) {
		curl_setopt( $handle, CURLOPT_USERPWD, $auth[0] . ':' . $auth[1] );
		curl_setopt( $handle, CURLOPT_HTTPAUTH, CURLAUTH_BASIC );
	}

	$body = curl_exec( $handle );
	if ( false === $body ) {
		$error = curl_error( $handle );
		curl_close( $handle );
		fail( 'HTTP request failed: ' . $error );
	}
	$status = (int) curl_getinfo( $handle, CURLINFO_RESPONSE_CODE );
	curl_close( $handle );

	$json = '' === $body ? null : json_decode( $body, true );
	return array(
		'status'  => $status,
		'headers' => $response_headers,
		'body'    => $body,
		'json'    => $json,
	);
}

function reset_governance_state( int $admin_user_id ): void {
	delete_option( 'awg_reference_evidence' );
	delete_option( 'awg_reference_evidence_lock' );
	$bucket = 'wp-user:' . $admin_user_id . '|' . AWG_E2E_ABILITY;
	$digest = substr( hash( 'sha256', $bucket ), 0, 40 );
	delete_transient( 'awg_ref_rate_' . $digest );
	delete_option( 'awg_ref_rate_lock_' . $digest );
	wp_cache_delete( 'awg_reference_evidence', 'options' );
}

function events_of_type( array $events, string $type ): array {
	return array_values(
		array_filter(
			$events,
			static fn( array $event ): bool => $type === ( $event['event_type'] ?? null )
		)
	);
}

function tool_text( array $response ): string {
	return (string) ( $response['result']['content'][0]['text'] ?? '' );
}

function assert_true( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fail( $message );
	}
}

function assert_false( bool $condition, string $message ): void {
	assert_true( ! $condition, $message );
}

function assert_same( $expected, $actual, string $label ): void {
	if ( $expected !== $actual ) {
		fail( $label . ' expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . '.' );
	}
}

function assert_contains( string $needle, string $haystack, string $message ): void {
	assert_true( str_contains( $haystack, $needle ), $message . ' Response: ' . $haystack );
}

function pass( string $message ): void {
	echo "PASS: {$message}\n";
}

function fail( string $message ): void {
	fwrite( STDERR, "FAIL: {$message}\n" );
	exit( 1 );
}
