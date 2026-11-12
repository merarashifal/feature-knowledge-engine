<?php
/**
 * Fired when the plugin is uninstalled via WordPress Admin.
 *
 * @package           AKE
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Check if user has explicitly requested to delete all tables and data on uninstall.
$purge_on_uninstall = get_option( 'ake_purge_data_on_uninstall', 'no' );

if ( 'yes' === $purge_on_uninstall ) {
	global $wpdb;

	$tables = array(
		$wpdb->prefix . 'ake_version_history',
		$wpdb->prefix . 'ake_download_log',
		$wpdb->prefix . 'ake_export_log',
		$wpdb->prefix . 'ake_import_log',
		$wpdb->prefix . 'ake_queue',
		$wpdb->prefix . 'ake_job',
		$wpdb->prefix . 'ake_entity_relation',
		$wpdb->prefix . 'ake_entity',
		$wpdb->prefix . 'ake_place_alias',
		$wpdb->prefix . 'ake_place',
		$wpdb->prefix . 'ake_district',
		$wpdb->prefix . 'ake_state',
		$wpdb->prefix . 'ake_country',
		$wpdb->prefix . 'ake_setting',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}

	// Remove registered options.
	delete_option( 'ake_version' );
	delete_option( 'ake_db_version' );
	delete_option( 'ake_settings' );
	delete_option( 'ake_purge_data_on_uninstall' );
}
