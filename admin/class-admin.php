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
		$drivers = $this->export->get_supported_drivers();
		include AKE_PLUGIN_DIR . 'admin/views/exports.php';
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
}
