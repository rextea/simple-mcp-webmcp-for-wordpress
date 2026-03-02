<?php
/**
 * Deactivator class.
 *
 * @package Rextea_SMWFW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin deactivation.
 */
class Rextea_SMWFW_Deactivator {

	/**
	 * Deactivation callback.
	 *
	 * @return void
	 */
	public static function deactivate() {
		delete_transient( REXTEA_SMWFW_CONFIG_TRANSIENT );
	}
}
