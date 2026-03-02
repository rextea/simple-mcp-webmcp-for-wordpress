<?php
/**
 * Activator class.
 *
 * @package Rextea_SMWFW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin activation.
 */
class Rextea_SMWFW_Activator {

	/**
	 * Set default options.
	 *
	 * @return void
	 */
	public static function activate() {
		$existing = get_option( REXTEA_SMWFW_OPTION_KEY, array() );
		$defaults = Rextea_SMWFW_Admin::get_default_settings();
		$merged   = wp_parse_args( $existing, $defaults );

		update_option( REXTEA_SMWFW_OPTION_KEY, $merged );
		delete_transient( REXTEA_SMWFW_CONFIG_TRANSIENT );
	}
}
