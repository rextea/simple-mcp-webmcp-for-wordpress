<?php
/**
 * REST API tests.
 */

class Rextea_SMWFW_Test_REST_API extends WP_UnitTestCase {

	public function test_config_endpoint_registered() {
		do_action( 'rest_api_init' );
		$server  = rest_get_server();
		$routes  = $server->get_routes();
		$path    = '/' . REXTEA_SMWFW_REST_NAMESPACE . '/config';
		$this->assertArrayHasKey( $path, $routes );
	}

	public function test_config_response_shape() {
		$request  = new WP_REST_Request( 'GET', '/' . REXTEA_SMWFW_REST_NAMESPACE . '/config' );
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertArrayHasKey( 'site_name', $data );
		$this->assertArrayHasKey( 'enabled_tools', $data );
		$this->assertArrayHasKey( 'enabled_post_types', $data );
		$this->assertArrayHasKey( 'taxonomies', $data );
	}

	public function test_enabled_tools_follow_settings() {
		$defaults = Rextea_SMWFW_Admin::get_default_settings();
		$defaults['tool_get_content'] = false;
		update_option( REXTEA_SMWFW_OPTION_KEY, $defaults );
		delete_transient( REXTEA_SMWFW_CONFIG_TRANSIENT );

		$request  = new WP_REST_Request( 'GET', '/' . REXTEA_SMWFW_REST_NAMESPACE . '/config' );
		$response = rest_do_request( $request );
		$data     = $response->get_data();

		$this->assertNotContains( 'get_content', $data['enabled_tools'] );
	}
}
