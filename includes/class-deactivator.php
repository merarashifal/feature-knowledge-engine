<?php
/**
 * Fired during plugin deactivation.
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
 * Class Deactivator
 *
 * Clears scheduled cron workers and transient execution locks on deactivation.
 */
class Deactivator {

	/**
	 * Main deactivation handler.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Clear any scheduled background queue crons.
		$timestamp = wp_next_scheduled( 'ake_process_queue_cron' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'ake_process_queue_cron' );
		}

		// Clear transient locks.
		delete_transient( 'ake_queue_worker_lock' );

		// Log deactivation.
		$storage = Storage::get_instance();
		$logger  = Logger::get_instance( $storage );
		$logger->info( 'Antarman Knowledge Engine deactivated.' );
	}
}
