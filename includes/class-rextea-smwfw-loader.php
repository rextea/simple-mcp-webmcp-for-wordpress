<?php
/**
 * Loader class.
 *
 * @package Rextea_SMWFW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and runs plugin hooks.
 */
class Rextea_SMWFW_Loader {

	/**
	 * Action hooks.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected $actions;

	/**
	 * Filter hooks.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected $filters;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->actions = array();
		$this->filters = array();
	}

	/**
	 * Add action.
	 *
	 * @param string $hook Hook name.
	 * @param object $component Object instance.
	 * @param string $callback Callback method.
	 * @param int    $priority Priority.
	 * @param int    $accepted_args Accepted args.
	 *
	 * @return void
	 */
	public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->actions[] = array(
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}

	/**
	 * Add filter.
	 *
	 * @param string $hook Hook name.
	 * @param object $component Object instance.
	 * @param string $callback Callback method.
	 * @param int    $priority Priority.
	 * @param int    $accepted_args Accepted args.
	 *
	 * @return void
	 */
	public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->filters[] = array(
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}

	/**
	 * Run loader.
	 *
	 * @return void
	 */
	public function run() {
		foreach ( $this->filters as $hook ) {
			add_filter( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
		}

		foreach ( $this->actions as $hook ) {
			add_action( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
		}
	}
}
