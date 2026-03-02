<?php
/**
 * Settings tests.
 */

class Rextea_SMWFW_Test_Settings extends WP_UnitTestCase {

	public function test_default_options_on_activation() {
		delete_option( REXTEA_SMWFW_OPTION_KEY );
		Rextea_SMWFW_Activator::activate();
		$options  = get_option( REXTEA_SMWFW_OPTION_KEY, array() );
		$defaults = Rextea_SMWFW_Admin::get_default_settings();
		$this->assertSame( $defaults['max_results'], $options['max_results'] );
		$this->assertTrue( (bool) $options['enabled'] );
	}

	public function test_sanitize_clamps_max_results() {
		$admin = new Rextea_SMWFW_Admin();

		$low = $admin->sanitize_settings( array( 'max_results' => -1 ) );
		$this->assertSame( 1, $low['max_results'] );

		$high = $admin->sanitize_settings( array( 'max_results' => 999 ) );
		$this->assertSame( 50, $high['max_results'] );
	}

	public function test_boolean_fields_casted() {
		$admin = new Rextea_SMWFW_Admin();
		$data  = $admin->sanitize_settings(
			array(
				'enabled'             => '1',
				'tool_get_content'    => '',
				'load_polyfill'       => '1',
			)
		);

		$this->assertTrue( $data['enabled'] );
		$this->assertFalse( $data['tool_get_content'] );
		$this->assertTrue( $data['load_polyfill'] );
	}
}
