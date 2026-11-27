<?php
/**
 * Plugin Name:       Antarman Knowledge Engine
 * Plugin URI:        https://antarman.com
 * Description:       Enterprise Knowledge Graph, Geospatial Hub, and Entity Relationship System for the Antarman ecosystem.
 * Version:           1.0.0-alpha6
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Antarman Technologies
 * Author URI:        https://antarman.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       antarman-knowledge-engine
 * Domain Path:       /languages
 *
 * @package           AKE
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Core Plugin Constants.
define( 'AKE_VERSION', '1.0.0-alpha6' );
define( 'AKE_DB_VERSION', '101' );
define( 'AKE_PLUGIN_FILE', __FILE__ );
define( 'AKE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AKE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AKE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'AKE_PLUGIN_PREFIX', 'ake_' );

// Require autoloader and bootstrap.
require_once AKE_PLUGIN_DIR . 'includes/class-loader.php';
Loader::register_autoloader();

// Register activation and deactivation hooks.
register_activation_hook(
	AKE_PLUGIN_FILE,
	static function (): void {
		Activator::activate();
	}
);

register_deactivation_hook(
	AKE_PLUGIN_FILE,
	static function (): void {
		Deactivator::deactivate();
	}
);

/**
 * Main Engine Singleton
 *
 * Coordinates subsystems, hooks, and lifecycle execution.
 */
final class Engine {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Hook and autoloader registry.
	 *
	 * @var Loader
	 */
	private Loader $loader;

	/**
	 * Storage Guardian instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Rotating Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Database controller instance.
	 *
	 * @var DB
	 */
	private DB $db;

	/**
	 * Version & Migration manager instance.
	 *
	 * @var Version
	 */
	private Version $version;

	/**
	 * Admin controller instance.
	 *
	 * @var Admin|null
	 */
	private ?Admin $admin = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->loader = new Loader();
		$this->init_subsystems();
		$this->define_hooks();
	}

	/**
	 * Initialize foundational subsystems.
	 *
	 * @return void
	 */
	private function init_subsystems(): void {
		// Initialize Storage Guardian.
		$this->storage = Storage::get_instance();

		// Initialize Logger.
		$this->logger = Logger::get_instance( $this->storage );

		// Initialize Database Layer.
		$this->db = new DB();

		// Initialize Version & Migration Controller.
		$this->version = new Version( $this->db, $this->logger );

		// Initialize Admin if in WordPress dashboard.
		if ( is_admin() ) {
			$this->admin = new Admin( $this->storage, $this->logger, $this->db, $this->version );
		}
	}

	/**
	 * Define plugin-wide WordPress action and filter hooks.
	 *
	 * @return void
	 */
	private function define_hooks(): void {
		// Internationalization.
		$this->loader->add_action( 'plugins_loaded', $this, 'load_plugin_textdomain' );

		// Automatic database schema verification and migration on admin_init.
		$this->loader->add_action( 'admin_init', $this->version, 'check_and_migrate' );

		// API Key authentication and sliding-window rate limiting for REST API.
		$auth = new Auth();
		$this->loader->add_filter( 'rest_authentication_errors', $auth, 'authenticate_rest_request' );

		// Register REST API namespace.
		$rest = new REST();
		$this->loader->add_action( 'rest_api_init', $rest, 'register_routes' );

		// Register admin hooks if in admin.
		if ( null !== $this->admin ) {
			$this->loader->add_action( 'admin_menu', $this->admin, 'register_menus' );
			$this->loader->add_action( 'admin_enqueue_scripts', $this->admin, 'enqueue_assets' );
			$this->loader->add_action( 'admin_init', $this->admin->get_settings(), 'register_settings' );
			$this->loader->add_action( 'wp_ajax_ake_clear_logs', $this->admin, 'ajax_clear_logs' );
			$this->loader->add_action( 'wp_ajax_ake_system_health', $this->admin, 'ajax_system_health' );
			$this->loader->add_action( 'wp_ajax_ake_download_dataset', $this->admin, 'ajax_download_dataset' );
			$this->loader->add_action( 'wp_ajax_ake_run_ingestion_chunk', $this->admin, 'ajax_run_ingestion_chunk' );
			$this->loader->add_action( 'wp_ajax_ake_get_dataset_status', $this->admin, 'ajax_get_dataset_status' );
			$this->loader->add_action( 'wp_ajax_ake_create_entity', $this->admin, 'ajax_create_entity' );
			$this->loader->add_action( 'wp_ajax_ake_link_relation', $this->admin, 'ajax_link_relation' );
			$this->loader->add_action( 'wp_ajax_ake_get_entity_subgraph', $this->admin, 'ajax_get_entity_subgraph' );
			$this->loader->add_action( 'wp_ajax_ake_generate_export', $this->admin, 'ajax_generate_export' );
			$this->loader->add_action( 'admin_post_ake_download_export', $this->admin, 'post_download_export' );
			$this->loader->add_action( 'wp_ajax_ake_create_api_key', $this->admin, 'ajax_create_api_key' );
			$this->loader->add_action( 'wp_ajax_ake_revoke_api_key', $this->admin, 'ajax_revoke_api_key' );
			$this->loader->add_action( 'wp_ajax_ake_semantic_search', $this->admin, 'ajax_semantic_search' );
			$this->loader->add_action( 'wp_ajax_ake_generate_ai_narrative', $this->admin, 'ajax_generate_ai_narrative' );
			$this->loader->add_action( 'wp_ajax_ake_run_ai_indexing', $this->admin, 'ajax_run_ai_indexing' );
		}
	}

	/**
	 * Load text domain for translations.
	 *
	 * @return void
	 */
	public function load_plugin_textdomain(): void {
		load_plugin_textdomain(
			'antarman-knowledge-engine',
			false,
			dirname( AKE_PLUGIN_BASENAME ) . '/languages/'
		);
	}

	/**
	 * Execute all registered hooks.
	 *
	 * @return void
	 */
	public function run(): void {
		$this->loader->run();
	}

	/**
	 * Get Storage manager.
	 *
	 * @return Storage
	 */
	public function get_storage(): Storage {
		return $this->storage;
	}

	/**
	 * Get Logger.
	 *
	 * @return Logger
	 */
	public function get_logger(): Logger {
		return $this->logger;
	}

	/**
	 * Get DB controller.
	 *
	 * @return DB
	 */
	public function get_db(): DB {
		return $this->db;
	}

	/**
	 * Get Version manager.
	 *
	 * @return Version
	 */
	public function get_version(): Version {
		return $this->version;
	}
}

/**
 * Main instance accessor function.
 *
 * @return Engine
 */
function ake(): Engine {
	return Engine::get_instance();
}

// Bootstrap the plugin once all plugins are loaded.
add_action(
	'plugins_loaded',
	static function (): void {
		ake()->run();
	},
	5
);
