<?php
if ( ! defined( 'ABSPATH' ) && getenv( 'WP_TESTS_DIR' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rextea_smwfw_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/tmp/wordpress-tests-lib';

require_once $rextea_smwfw_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function() {
		require dirname( __DIR__ ) . '/simple-mcp-webmcp-for-wordpress.php';
	}
);

require $rextea_smwfw_tests_dir . '/includes/bootstrap.php';
