<?php
/**
 * Plugin Name: Simple MCP - WebMCP for WordPress
 * Plugin URI:  https://github.com/rextea/simple-mcp-webmcp-for-wordpress
 * Description: Make your WordPress site agent-ready. Exposes site capabilities as WebMCP tools that AI agents can discover and use via the W3C WebMCP standard.
 * Version:     1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author:      rextea
 * Author URI:  https://github.com/rextea
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-mcp-webmcp-for-wordpress
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'REXTEA_SMWFW_VERSION', '1.0.0' );
define( 'REXTEA_SMWFW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'REXTEA_SMWFW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'REXTEA_SMWFW_OPTION_KEY', 'rextea_smwfw_settings' );
define( 'REXTEA_SMWFW_REST_NAMESPACE', 'simple-mcp-webmcp-for-wordpress/v1' );
define( 'REXTEA_SMWFW_CONFIG_TRANSIENT', 'rextea_smwfw_config_cache' );

require_once REXTEA_SMWFW_PLUGIN_DIR . 'includes/class-rextea-smwfw-loader.php';
require_once REXTEA_SMWFW_PLUGIN_DIR . 'includes/class-rextea-smwfw-activator.php';
require_once REXTEA_SMWFW_PLUGIN_DIR . 'includes/class-rextea-smwfw-deactivator.php';
require_once REXTEA_SMWFW_PLUGIN_DIR . 'admin/class-rextea-smwfw-admin.php';
require_once REXTEA_SMWFW_PLUGIN_DIR . 'public/class-rextea-smwfw-public.php';
require_once REXTEA_SMWFW_PLUGIN_DIR . 'rest-api/class-rextea-smwfw-rest.php';

/**
 * Main plugin class.
 */
class Rextea_SMWFW {

	/**
	 * Hook loader.
	 *
	 * @var Rextea_SMWFW_Loader
	 */
	private $loader;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->loader = new Rextea_SMWFW_Loader();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_rest_hooks();
		$this->define_shared_hooks();
	}

	/**
	 * Define admin hooks.
	 *
	 * @return void
	 */
	private function define_admin_hooks() {
		$admin = new Rextea_SMWFW_Admin();
		$this->loader->add_action( 'admin_menu', $admin, 'add_plugin_admin_menu' );
		$this->loader->add_action( 'admin_init', $admin, 'register_settings' );
		$this->loader->add_action( 'admin_notices', $admin, 'render_admin_notices' );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_styles' );
	}

	/**
	 * Define public hooks.
	 *
	 * @return void
	 */
	private function define_public_hooks() {
		$public = new Rextea_SMWFW_Public();
		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_scripts' );
	}

	/**
	 * Define REST hooks.
	 *
	 * @return void
	 */
	private function define_rest_hooks() {
		$rest = new Rextea_SMWFW_REST();
		$this->loader->add_action( 'rest_api_init', $rest, 'register_routes' );
	}

	/**
	 * Define shared hooks.
	 *
	 * @return void
	 */
	private function define_shared_hooks() {
		$this->loader->add_action( 'update_option_' . REXTEA_SMWFW_OPTION_KEY, $this, 'flush_config_cache', 10, 2 );
	}

	/**
	 * Flush plugin config transient cache.
	 *
	 * @return void
	 */
	public function flush_config_cache() {
		delete_transient( REXTEA_SMWFW_CONFIG_TRANSIENT );
	}

	/**
	 * Run plugin.
	 *
	 * @return void
	 */
	public function run() {
		$this->loader->run();
	}
}

/**
 * Activation callback.
 *
 * @return void
 */
function rextea_smwfw_activate() {
	Rextea_SMWFW_Activator::activate();
}

/**
 * Deactivation callback.
 *
 * @return void
 */
function rextea_smwfw_deactivate() {
	Rextea_SMWFW_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'rextea_smwfw_activate' );
register_deactivation_hook( __FILE__, 'rextea_smwfw_deactivate' );

$rextea_smwfw = new Rextea_SMWFW();
$rextea_smwfw->run();
