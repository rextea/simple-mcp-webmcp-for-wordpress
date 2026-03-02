<?php
/**
 * Uninstall Simple MCP - WebMCP for WordPress.
 *
 * @package Rextea_SMWFW
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'rextea_smwfw_settings' );
delete_transient( 'rextea_smwfw_config_cache' );
