<?php
/**
 * Public-facing plugin functionality.
 *
 * @package Rextea_SMWFW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles frontend script enqueue.
 */
class Rextea_SMWFW_Public {

	/**
	 * Enqueue frontend scripts.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		$settings = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), Rextea_SMWFW_Admin::get_default_settings() );

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$deps = array();

		if ( ! empty( $settings['load_polyfill'] ) ) {
			wp_enqueue_script(
				'rextea-smwfw-mcp-b-global',
				REXTEA_SMWFW_PLUGIN_URL . 'assets/js/mcp-b-global.iife.js',
				array(),
				REXTEA_SMWFW_VERSION,
				false
			);

			$deps[] = 'rextea-smwfw-mcp-b-global';
		}

		wp_enqueue_script(
			'rextea-smwfw-bridge',
			REXTEA_SMWFW_PLUGIN_URL . 'assets/js/rextea-smwfw-bridge.js',
			$deps,
			REXTEA_SMWFW_VERSION,
			true
		);

		wp_localize_script(
			'rextea-smwfw-bridge',
			'rexteaSmwfwConfig',
			array(
				'configUrl' => esc_url_raw( rest_url( REXTEA_SMWFW_REST_NAMESPACE . '/config' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'restUrl'   => esc_url_raw( rest_url() ),
			)
		);
	}
}
