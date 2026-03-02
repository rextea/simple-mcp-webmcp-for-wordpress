<?php
/**
 * Tool registration config tests.
 */

class Rextea_SMWFW_Test_Tool_Registration extends WP_UnitTestCase {

	public function test_tool_names_are_expected_strings() {
		$request  = new WP_REST_Request( 'GET', '/' . REXTEA_SMWFW_REST_NAMESPACE . '/config' );
		$response = rest_do_request( $request );
		$data     = $response->get_data();

		foreach ( $data['enabled_tools'] as $tool_name ) {
			$this->assertIsString( $tool_name );
			$this->assertNotEmpty( $tool_name );
		}
	}

	public function test_disabling_archives_removes_tool() {
		$settings = Rextea_SMWFW_Admin::get_default_settings();
		$settings['tool_list_archives'] = false;
		update_option( REXTEA_SMWFW_OPTION_KEY, $settings );
		delete_transient( REXTEA_SMWFW_CONFIG_TRANSIENT );

		$request  = new WP_REST_Request( 'GET', '/' . REXTEA_SMWFW_REST_NAMESPACE . '/config' );
		$response = rest_do_request( $request );
		$data     = $response->get_data();

		$this->assertNotContains( 'list_archives', $data['enabled_tools'] );
	}
}
