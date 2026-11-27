<?php
/**
 * Admin interface coordinator, menu registry, and asset loader.
 *
 * @package           AKE
 * @subpackage        AKE/Admin
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

use AKE\Admin\Settings;
use AKE\Admin\Import;
use AKE\Admin\Export;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin
 *
 * Dispatches admin screens, registers menus, and enqueues stylesheets and scripts.
 */
class Admin {

	/**
	 * Storage guardian instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Logger instance.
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
	 * Version manager instance.
	 *
	 * @var Version
	 */
	private Version $version;

	/**
	 * Settings manager.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Dashboard controller.
	 *
	 * @var Dashboard
	 */
	private Dashboard $dashboard;

	/**
	 * Import manager.
	 *
	 * @var Import
	 */
	private Import $import;

	/**
	 * Export manager.
	 *
	 * @var Export
	 */
	private Export $export;

	/**
	 * Constructor.
	 *
	 * @param Storage $storage Storage manager instance.
	 * @param Logger  $logger  Logger instance.
	 * @param DB      $db      DB layer.
	 * @param Version $version Version manager.
	 */
	public function __construct( Storage $storage, Logger $logger, DB $db, Version $version ) {
		$this->storage   = $storage;
		$this->logger    = $logger;
		$this->db        = $db;
		$this->version   = $version;
		$this->settings  = new Settings( $storage );
		$this->dashboard = new Dashboard( $storage, $logger, $db );
		$this->import    = new Import( $storage, $logger );
		$this->export    = new Export( $storage, $logger );
	}

	/**
	 * Get Settings manager.
	 *
	 * @return Settings
	 */
	public function get_settings(): Settings {
		return $this->settings;
	}

	/**
	 * Register Admin Menus and submenus.
	 *
	 * @return void
	 */
	public function register_menus(): void {
		$capability = 'manage_options';

		// Main top-level menu.
		add_menu_page(
			__( 'Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Knowledge Engine', 'antarman-knowledge-engine' ),
			$capability,
			'ake-dashboard',
			array( $this->dashboard, 'render' ),
			'dashicons-database',
			30
		);

		// Submenus.
		add_submenu_page(
			'ake-dashboard',
			__( 'Dashboard — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Dashboard', 'antarman-knowledge-engine' ),
			$capability,
			'ake-dashboard',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'Entities & Knowledge Graph — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Entities & Graph', 'antarman-knowledge-engine' ),
			$capability,
			'ake-entities',
			array( $this, 'render_entities' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'Downloads — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Downloads', 'antarman-knowledge-engine' ),
			$capability,
			'ake-downloads',
			array( $this, 'render_downloads' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'Import Datasets — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Import', 'antarman-knowledge-engine' ),
			$capability,
			'ake-import',
			array( $this, 'render_import' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'Export Datasets — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Export', 'antarman-knowledge-engine' ),
			$capability,
			'ake-export',
			array( $this, 'render_export' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'API Keys & Developer SDKs — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'API Keys & SDKs', 'antarman-knowledge-engine' ),
			$capability,
			'ake-api-keys',
			array( $this, 'render_api_keys' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'AI & Semantic Search — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'AI & Semantic Search', 'antarman-knowledge-engine' ),
			$capability,
			'ake-ai',
			array( $this, 'render_ai' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'Settings — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Settings', 'antarman-knowledge-engine' ),
			$capability,
			'ake-settings',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'Audit Logs — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Logs', 'antarman-knowledge-engine' ),
			$capability,
			'ake-logs',
			array( $this, 'render_logs' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'System Tools — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'Tools', 'antarman-knowledge-engine' ),
			$capability,
			'ake-tools',
			array( $this, 'render_tools' )
		);

		add_submenu_page(
			'ake-dashboard',
			__( 'About — Antarman Knowledge Engine', 'antarman-knowledge-engine' ),
			__( 'About', 'antarman-knowledge-engine' ),
			$capability,
			'ake-about',
			array( $this, 'render_about' )
		);
	}

	/**
	 * Enqueue admin scripts and stylesheets.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		// Only load assets on AKE admin screens.
		if ( ! str_contains( $hook_suffix, 'ake-' ) ) {
			return;
		}

		wp_enqueue_style(
			'ake-admin-css',
			AKE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			AKE_VERSION
		);

		wp_enqueue_script(
			'ake-admin-js',
			AKE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			AKE_VERSION,
			true
		);

		wp_localize_script(
			'ake-admin-js',
			'akeAdmin',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'ake_admin_action' ),
				'strings'  => array(
					'clearing_logs' => __( 'Clearing logs...', 'antarman-knowledge-engine' ),
					'logs_cleared'  => __( 'Logs cleared successfully.', 'antarman-knowledge-engine' ),
					'confirm_clear' => __( 'Are you sure you want to clear all log files?', 'antarman-knowledge-engine' ),
					'error'         => __( 'An error occurred. Please try again.', 'antarman-knowledge-engine' ),
				),
			)
		);
	}

	/**
	 * Render settings view.
	 *
	 * @return void
	 */
	public function render_settings(): void {
		$download_path = $this->storage->get_downloads_dir();
		$export_path   = $this->storage->get_exports_dir();
		$settings      = $this->settings->get_all();

		include AKE_PLUGIN_DIR . 'admin/views/settings.php';
	}

	/**
	 * Render logs view.
	 *
	 * @return void
	 */
	public function render_logs(): void {
		$selected_file = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$available_files = $this->logger->get_available_log_files();

		if ( empty( $selected_file ) && ! empty( $available_files ) ) {
			$selected_file = $available_files[0]['filename'];
		}

		$lines = ! empty( $selected_file ) ? $this->logger->read_log_tail( $selected_file, 500 ) : array();

		include AKE_PLUGIN_DIR . 'admin/views/logs.php';
	}

	/**
	 * Render downloads view.
	 *
	 * @return void
	 */
	public function render_downloads(): void {
		include AKE_PLUGIN_DIR . 'admin/views/downloads.php';
	}

	/**
	 * Render import view.
	 *
	 * @return void
	 */
	public function render_import(): void {
		$drivers = $this->import->get_supported_drivers();
		include AKE_PLUGIN_DIR . 'admin/views/imports.php';
	}

	/**
	 * Render export view.
	 *
	 * @return void
	 */
	public function render_export(): void {
		$db_adapter   = new \AKE\Adapters\WordPressDatabaseAdapter();
		$orchestrator = new \AKE\Export\ExportOrchestrator( $db_adapter, $this->storage, $this->logger );
		$drivers      = $orchestrator->get_drivers();

		// Fetch existing export log history
		$t_export_log = $this->db->get_table( 'export_log' );
		global $wpdb;
		$history = array();
		if ( $this->db->table_exists( $t_export_log ) ) {
			$history = $wpdb->get_results( "SELECT * FROM `{$t_export_log}` ORDER BY id DESC LIMIT 20", ARRAY_A ) ?: array();
		}

		include AKE_PLUGIN_DIR . 'admin/views/exports.php';
	}

	/**
	 * AJAX handler: Trigger dataset export generation.
	 *
	 * @return void
	 */
	public function ajax_generate_export(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$format   = isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : 'geojson';
		$scope    = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'places';
		$compress = ! empty( $_POST['compress'] );

		$db_adapter   = new \AKE\Adapters\WordPressDatabaseAdapter();
		$orchestrator = new \AKE\Export\ExportOrchestrator( $db_adapter, $this->storage, $this->logger );

		try {
			$res = $orchestrator->export( $format, $scope, array(), $compress, 1000 );
			$res['download_url'] = admin_url( 'admin-post.php?action=ake_download_export&file=' . urlencode( $res['file_name'] ) . '&nonce=' . wp_create_nonce( 'ake_download_export' ) );

			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: 1: file name, 2: human size */
					__( 'Export generated successfully: %1$s (%2$s)', 'antarman-knowledge-engine' ),
					$res['file_name'],
					$res['file_size_human']
				),
				'data' => $res,
			) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}
	}

	/**
	 * Securely stream and download an export artifact file.
	 *
	 * @return void
	 */
	public function post_download_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'antarman-knowledge-engine' ), 403 );
		}

		$nonce = isset( $_GET['nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ake_download_export' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'antarman-knowledge-engine' ), 403 );
		}

		$filename = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		$filepath = $this->storage->get_exports_dir() . $filename;

		if ( empty( $filename ) || ! file_exists( $filepath ) ) {
			wp_die( esc_html__( 'Export file not found or has been purged.', 'antarman-knowledge-engine' ), 404 );
		}

		$mime = str_ends_with( $filename, '.zip' ) ? 'application/zip' : 'application/octet-stream';

		header( 'Content-Description: File Transfer' );
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="' . basename( $filename ) . '"' );
		header( 'Content-Length: ' . filesize( $filepath ) );
		header( 'Cache-Control: must-revalidate' );
		header( 'Pragma: public' );

		readfile( $filepath );
		exit;
	}

	/**
	 * Render API Keys & Developer SDKs screen.
	 *
	 * @return void
	 */
	public function render_api_keys(): void {
		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$key_mgr    = new \AKE\Auth\ApiKeyManager( $db_adapter, $this->storage, $this->logger );
		$keys       = $key_mgr->list_keys( 100 );

		include AKE_PLUGIN_DIR . 'admin/views/api-keys.php';
	}

	/**
	 * AJAX handler: Generate a new API Key.
	 *
	 * @return void
	 */
	public function ajax_create_api_key(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$name        = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$tier        = isset( $_POST['tier'] ) ? sanitize_key( wp_unslash( $_POST['tier'] ) ) : 'standard';
		$rate_limit  = isset( $_POST['rate_limit'] ) ? max( 1, (int) $_POST['rate_limit'] ) : 60;
		$permissions = isset( $_POST['permissions'] ) && is_array( $_POST['permissions'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['permissions'] ) )
			: array( 'read' );

		if ( empty( $name ) ) {
			wp_send_json_error( array( 'message' => __( 'API Key name is required.', 'antarman-knowledge-engine' ) ), 400 );
		}

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$key_mgr    = new \AKE\Auth\ApiKeyManager( $db_adapter, $this->storage, $this->logger );

		try {
			$created = $key_mgr->create_key( $name, $tier, $rate_limit, $permissions );
			wp_send_json_success( array(
				'message' => __( 'API Key created successfully. Copy the key now as it will not be shown again!', 'antarman-knowledge-engine' ),
				'data'    => $created,
			) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}
	}

	/**
	 * AJAX handler: Revoke API Key.
	 *
	 * @return void
	 */
	public function ajax_revoke_api_key(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$key_id = isset( $_POST['key_id'] ) ? (int) $_POST['key_id'] : 0;
		if ( $key_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid API Key ID.', 'antarman-knowledge-engine' ) ), 400 );
		}

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$key_mgr    = new \AKE\Auth\ApiKeyManager( $db_adapter, $this->storage, $this->logger );

		$revoked = $key_mgr->revoke_key( $key_id );
		if ( $revoked ) {
			wp_send_json_success( array( 'message' => sprintf( __( 'API Key #%d revoked.', 'antarman-knowledge-engine' ), $key_id ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to revoke API Key.', 'antarman-knowledge-engine' ) ), 500 );
		}
	}

	/**
	 * Render AI & Semantic Search Hub.
	 *
	 * @return void
	 */
	public function render_ai(): void {
		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$indexer    = new \AKE\AI\SemanticIndexer( $db_adapter, $this->logger );
		$stats      = $indexer->get_stats();

		include AKE_PLUGIN_DIR . 'admin/views/ai.php';
	}

	/**
	 * AJAX handler: Natural Language Semantic Vector Search.
	 *
	 * @return void
	 */
	public function ajax_semantic_search(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$query     = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$type      = isset( $_POST['type'] ) && ! empty( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : null;
		$limit     = isset( $_POST['limit'] ) ? max( 1, min( 50, (int) $_POST['limit'] ) ) : 10;
		$min_score = isset( $_POST['min_score'] ) ? (float) $_POST['min_score'] : 0.05;

		if ( empty( $query ) ) {
			wp_send_json_error( array( 'message' => __( 'Search query cannot be empty.', 'antarman-knowledge-engine' ) ), 400 );
		}

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$engine     = new \AKE\AI\VectorSearchEngine( $db_adapter, $this->logger );

		$results = $engine->search( $query, $type, $limit, $min_score );

		wp_send_json_success( array(
			'count'   => count( $results ),
			'results' => $results,
		) );
	}

	/**
	 * AJAX handler: Knowledge Graph Narrative Generation.
	 *
	 * @return void
	 */
	public function ajax_generate_ai_narrative(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$entity_id = isset( $_POST['entity_id'] ) ? sanitize_text_field( wp_unslash( $_POST['entity_id'] ) ) : '';
		$style     = isset( $_POST['style'] ) ? sanitize_key( wp_unslash( $_POST['style'] ) ) : 'astrological';

		if ( empty( $entity_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Entity ID or Slug is required.', 'antarman-knowledge-engine' ) ), 400 );
		}

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$narrative  = new \AKE\AI\GraphNarrativeEngine( $db_adapter, $this->logger );

		try {
			$report = $narrative->generate_narrative( $entity_id, $style, 1 );
			wp_send_json_success( $report );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 404 );
		}
	}

	/**
	 * AJAX handler: Trigger Batch Semantic Vector Indexing.
	 *
	 * @return void
	 */
	public function ajax_run_ai_indexing(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$chunk_size  = isset( $_POST['chunk_size'] ) ? max( 50, min( 500, (int) $_POST['chunk_size'] ) ) : 200;
		$reindex_all = ! empty( $_POST['reindex_all'] );

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$indexer    = new \AKE\AI\SemanticIndexer( $db_adapter, $this->logger );

		try {
			$stats = $indexer->index_all( $chunk_size, $reindex_all );
			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: 1: indexed count, 2: duration seconds */
					__( 'Semantic indexing finished: %1$d entities vectorized in %2$ss.', 'antarman-knowledge-engine' ),
					$stats['indexed'],
					$stats['duration_seconds']
				),
				'stats'   => $stats,
			) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}
	}

	/**
	 * Render tools view.
	 *
	 * @return void
	 */
	public function render_tools(): void {
		include AKE_PLUGIN_DIR . 'admin/views/tools.php';
	}

	/**
	 * Render about view.
	 *
	 * @return void
	 */
	public function render_about(): void {
		include AKE_PLUGIN_DIR . 'admin/views/about.php';
	}

	/**
	 * Render Knowledge Graph Entities view.
	 *
	 * @return void
	 */
	public function render_entities(): void {
		$type_filter = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$search      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$page        = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$entity_mgr = new \AKE\Graph\EntityManager( $db_adapter, $this->logger );

		$filters = array();
		if ( ! empty( $type_filter ) ) {
			$filters['type'] = $type_filter;
		}
		if ( ! empty( $search ) ) {
			$filters['search'] = $search;
		}

		$results = $entity_mgr->list( $filters, $page, 20 );
		include AKE_PLUGIN_DIR . 'admin/views/entities.php';
	}

	/**
	 * AJAX handler: Create a new Knowledge Graph entity.
	 *
	 * @return void
	 */
	public function ajax_create_entity(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$data = array(
			'entity_type' => isset( $_POST['entity_type'] ) ? sanitize_key( wp_unslash( $_POST['entity_type'] ) ) : '',
			'name'        => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'description' => isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '',
			'place_id'    => ! empty( $_POST['place_id'] ) ? (int) $_POST['place_id'] : null,
		);

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$entity_mgr = new \AKE\Graph\EntityManager( $db_adapter, $this->logger );

		try {
			$res = $entity_mgr->create( $data );
			wp_send_json_success( array( 'message' => __( 'Entity created successfully.', 'antarman-knowledge-engine' ), 'data' => $res ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 400 );
		}
	}

	/**
	 * AJAX handler: Connect two entities with a directed relationship edge.
	 *
	 * @return void
	 */
	public function ajax_link_relation(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$source_id = isset( $_POST['source_id'] ) ? (int) $_POST['source_id'] : 0;
		$target_id = isset( $_POST['target_id'] ) ? (int) $_POST['target_id'] : 0;
		$type      = isset( $_POST['relation_type'] ) ? sanitize_key( wp_unslash( $_POST['relation_type'] ) ) : '';
		$weight    = isset( $_POST['weight'] ) ? (float) $_POST['weight'] : 1.0;

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$rel_mgr    = new \AKE\Graph\RelationManager( $db_adapter, $this->logger );

		try {
			$edge_id = $rel_mgr->link( $source_id, $target_id, $type, $weight );
			wp_send_json_success( array( 'message' => __( 'Relationship linked successfully.', 'antarman-knowledge-engine' ), 'edge_id' => $edge_id ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 400 );
		}
	}

	/**
	 * AJAX handler: Fetch entity subgraph cluster for visual inspection.
	 *
	 * @return void
	 */
	public function ajax_get_entity_subgraph(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$entity_id = isset( $_POST['entity_id'] ) ? (int) $_POST['entity_id'] : 0;
		$depth     = isset( $_POST['depth'] ) ? min( 2, max( 1, (int) $_POST['depth'] ) ) : 1;

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$rel_mgr    = new \AKE\Graph\RelationManager( $db_adapter, $this->logger );

		$subgraph = $rel_mgr->get_subgraph( $entity_id, $depth );
		wp_send_json_success( $subgraph );
	}

	/**
	 * AJAX handler: Clear log files.
	 *
	 * @return void
	 */
	public function ajax_clear_logs(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$cleared = $this->logger->clear_all_logs();

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: count of files deleted */
					__( 'Successfully cleared %d log file(s).', 'antarman-knowledge-engine' ),
					$cleared
				),
				'cleared' => $cleared,
			)
		);
	}

	/**
	 * AJAX handler: Live system health metrics.
	 *
	 * @return void
	 */
	public function ajax_system_health(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$telemetry = $this->dashboard->get_telemetry_data();
		wp_send_json_success( $telemetry );
	}

	/**
	 * AJAX handler: Trigger download of a GeoNames archive.
	 *
	 * @return void
	 */
	public function ajax_download_dataset(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$dataset_key = isset( $_POST['dataset_key'] ) ? sanitize_key( wp_unslash( $_POST['dataset_key'] ) ) : 'country_info';
		$country_iso = isset( $_POST['country_iso'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country_iso'] ) ) ) : 'IN';

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$http       = new \AKE\Adapters\WordPressHttpAdapter();
		$downloader = new \AKE\GeoNames\GeoNamesDownloader( $http, $this->storage, $db_adapter, $this->logger );

		try {
			if ( 'places_country' === $dataset_key ) {
				$path = $downloader->download_country_places( $country_iso, null, true );
			} else {
				$path = $downloader->download_dataset( $dataset_key, null, true );
			}

			$size = file_exists( $path ) ? (int) filesize( $path ) : 0;

			wp_send_json_success(
				array(
					'message'    => sprintf(
						/* translators: 1: dataset key, 2: human size */
						__( 'Successfully downloaded %1$s (%2$s).', 'antarman-knowledge-engine' ),
						$dataset_key,
						Utils::bytes_to_human( $size )
					),
					'path'       => $path,
					'size_human' => Utils::bytes_to_human( $size ),
				)
			);
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}
	}

	/**
	 * AJAX handler: Run a specific ingestion phase.
	 *
	 * @return void
	 */
	public function ajax_run_ingestion_chunk(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$step        = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : 'countries';
		$country_iso = isset( $_POST['country_iso'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country_iso'] ) ) ) : 'IN';
		$batch_size  = isset( $_POST['batch_size'] ) ? max( 100, min( 5000, (int) $_POST['batch_size'] ) ) : 1000;

		$db_adapter = new \AKE\Adapters\WordPressDatabaseAdapter();
		$importer   = new \AKE\GeoNames\GeoNamesImporter( $db_adapter, $this->logger );

		try {
			$downloads_dir = $this->storage->get_downloads_dir();

			if ( 'countries' === $step ) {
				$file = $downloads_dir . 'countryInfo.txt';
				if ( ! file_exists( $file ) ) {
					throw new \RuntimeException( __( 'countryInfo.txt not found. Please download it first.', 'antarman-knowledge-engine' ) );
				}
				$res = $importer->import_countries( $file );
				wp_send_json_success( array( 'step' => 'countries', 'processed' => $res['processed'], 'next_step' => 'states' ) );
			}

			if ( 'states' === $step ) {
				$file = $downloads_dir . 'admin1CodesASCII.txt';
				if ( ! file_exists( $file ) ) {
					throw new \RuntimeException( __( 'admin1CodesASCII.txt not found. Please download it first.', 'antarman-knowledge-engine' ) );
				}
				$res = $importer->import_states( $file, $country_iso );
				wp_send_json_success( array( 'step' => 'states', 'processed' => $res['processed'], 'next_step' => 'districts' ) );
			}

			if ( 'districts' === $step ) {
				$file = $downloads_dir . 'admin2Codes.txt';
				if ( ! file_exists( $file ) ) {
					throw new \RuntimeException( __( 'admin2Codes.txt not found. Please download it first.', 'antarman-knowledge-engine' ) );
				}
				$res = $importer->import_districts( $file, $country_iso );
				wp_send_json_success( array( 'step' => 'districts', 'processed' => $res['processed'], 'next_step' => 'places' ) );
			}

			if ( 'places' === $step ) {
				$file = $downloads_dir . "{$country_iso}.zip";
				if ( ! file_exists( $file ) ) {
					$file = $downloads_dir . "{$country_iso}.txt";
				}
				if ( ! file_exists( $file ) ) {
					throw new \RuntimeException( sprintf( __( 'Places archive %s.zip not found. Please download it first.', 'antarman-knowledge-engine' ), $country_iso ) );
				}
				$res = $importer->import_places( $file, null, $batch_size );
				wp_send_json_success( array(
					'step'               => 'places',
					'processed_places'   => $res['processed_places'],
					'projected_entities' => $res['projected_entities'],
					'next_step'          => 'complete',
				) );
			}

			wp_send_json_error( array( 'message' => __( 'Unknown ingestion step.', 'antarman-knowledge-engine' ) ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}
	}

	/**
	 * AJAX handler: Retrieve status of staged files in downloads directory.
	 *
	 * @return void
	 */
	public function ajax_get_dataset_status(): void {
		check_ajax_referer( 'ake_admin_action', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'antarman-knowledge-engine' ) ), 403 );
		}

		$downloads_dir = $this->storage->get_downloads_dir();
		$files = array(
			'country_info' => 'countryInfo.txt',
			'admin1_codes' => 'admin1CodesASCII.txt',
			'admin2_codes' => 'admin2Codes.txt',
			'places_in'    => 'IN.zip',
		);

		$status = array();
		foreach ( $files as $key => $file ) {
			$path   = $downloads_dir . $file;
			$exists = file_exists( $path ) && filesize( $path ) > 0;
			$status[ $key ] = array(
				'filename'   => $file,
				'exists'     => $exists,
				'size_human' => $exists ? Utils::bytes_to_human( (int) filesize( $path ) ) : '0 B',
			);
		}

		wp_send_json_success( array( 'datasets' => $status ) );
	}
}
