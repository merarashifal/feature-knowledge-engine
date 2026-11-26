<?php
/**
 * Register all actions and filters for the plugin, and handle autoloading.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Loader
 *
 * Orchestrates class autoloading across the plugin directory structure
 * and coordinates all WordPress actions and filters.
 */
class Loader {

	/**
	 * Registered actions.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected array $actions = array();

	/**
	 * Registered filters.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected array $filters = array();

	/**
	 * Class autoloader instance.
	 *
	 * @var bool
	 */
	private static bool $autoload_registered = false;

	/**
	 * Register the PSR-4 / WordPress hybrid autoloader for the AKE namespace.
	 *
	 * @return void
	 */
	public static function register_autoloader(): void {
		if ( self::$autoload_registered ) {
			return;
		}

		spl_autoload_register(
			function ( string $class_name ): void {
				// Only autoload classes within the AKE root namespace.
				if ( ! str_starts_with( $class_name, 'AKE\\' ) ) {
					return;
				}

				$relative_class = substr( $class_name, 4 );

				// 1. Check PSR-4 path in src/ (Framework-agnostic domain core)
				$psr4_file = AKE_PLUGIN_DIR . 'src' . DIRECTORY_SEPARATOR . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';
				if ( file_exists( $psr4_file ) ) {
					require_once $psr4_file;
					return;
				}

				// 2. Fallback to WordPress standard naming: class-[name].php
				$parts      = explode( '\\', $relative_class );
				$class_leaf = array_pop( $parts );
				$file_name  = 'class-' . strtolower( str_replace( '_', '-', $class_leaf ) ) . '.php';

				$sub_dir = '';
				if ( ! empty( $parts ) ) {
					$sub_dir = strtolower( implode( DIRECTORY_SEPARATOR, $parts ) ) . DIRECTORY_SEPARATOR;
				}

				$search_paths = array(
					AKE_PLUGIN_DIR . 'includes' . DIRECTORY_SEPARATOR . $sub_dir . $file_name,
					AKE_PLUGIN_DIR . 'admin' . DIRECTORY_SEPARATOR . $sub_dir . $file_name,
					AKE_PLUGIN_DIR . 'includes' . DIRECTORY_SEPARATOR . $file_name,
					AKE_PLUGIN_DIR . 'admin' . DIRECTORY_SEPARATOR . $file_name,
				);

				foreach ( $search_paths as $file ) {
					if ( file_exists( $file ) ) {
						require_once $file;
						return;
					}
				}
			}
		);

		self::$autoload_registered = true;
	}

	/**
	 * Add a new action to the collection.
	 *
	 * @param string $hook          The name of the WordPress action.
	 * @param object $component     Reference to the class instance where callback is defined.
	 * @param string $callback      The name of the method to call.
	 * @param int    $priority      Optional. Priority at which the function should be fired. Default 10.
	 * @param int    $accepted_args Optional. Number of arguments that should be passed. Default 1.
	 * @return void
	 */
	public function add_action( string $hook, object $component, string $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * Add a new filter to the collection.
	 *
	 * @param string $hook          The name of the WordPress filter.
	 * @param object $component     Reference to the class instance where callback is defined.
	 * @param string $callback      The name of the method to call.
	 * @param int    $priority      Optional. Priority at which the function should be fired. Default 10.
	 * @param int    $accepted_args Optional. Number of arguments that should be passed. Default 1.
	 * @return void
	 */
	public function add_filter( string $hook, object $component, string $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * Utility function to register actions and filters into a target collection.
	 *
	 * @param array<int, array<string, mixed>> $hooks         Hook collection.
	 * @param string                           $hook          WordPress hook name.
	 * @param object                           $component     Target object.
	 * @param string                           $callback      Method name.
	 * @param int                              $priority      Execution priority.
	 * @param int                              $accepted_args Number of arguments.
	 * @return array<int, array<string, mixed>>
	 */
	private function add( array $hooks, string $hook, object $component, string $callback, int $priority, int $accepted_args ): array {
		$hooks[] = array(
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);

		return $hooks;
	}

	/**
	 * Register all actions and filters with WordPress.
	 *
	 * @return void
	 */
	public function run(): void {
		foreach ( $this->filters as $hook ) {
			add_filter(
				$hook['hook'],
				array( $hook['component'], $hook['callback'] ),
				$hook['priority'],
				$hook['accepted_args']
			);
		}

		foreach ( $this->actions as $hook ) {
			add_action(
				$hook['hook'],
				array( $hook['component'], $hook['callback'] ),
				$hook['priority'],
				$hook['accepted_args']
			);
		}
	}
}
