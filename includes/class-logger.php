<?php
/**
 * Daily rotating logger following RFC 5424 severity standards.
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
 * Class Logger
 *
 * Thread-safe, rotating log facility writing structured audit entries to storage/logs/.
 */
class Logger {

	public const DEBUG   = 100;
	public const INFO    = 200;
	public const WARNING = 300;
	public const ERROR   = 400;

	/**
	 * Log level mapping.
	 *
	 * @var array<string, int>
	 */
	private static array $level_map = array(
		'DEBUG'   => self::DEBUG,
		'INFO'    => self::INFO,
		'WARNING' => self::WARNING,
		'ERROR'   => self::ERROR,
	);

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Storage guardian instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Active minimum log level.
	 *
	 * @var int
	 */
	private int $min_level;

	/**
	 * Retrieve singleton instance.
	 *
	 * @param Storage|null $storage Storage manager instance.
	 * @return self
	 */
	public static function get_instance( ?Storage $storage = null ): self {
		if ( null === self::$instance ) {
			$storage        = $storage ?? Storage::get_instance();
			self::$instance = new self( $storage );
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 *
	 * @param Storage $storage Storage manager instance.
	 */
	private function __construct( Storage $storage ) {
		$this->storage = $storage;
		$this->reload_level();
	}

	/**
	 * Reload configured log level from options.
	 *
	 * @return void
	 */
	public function reload_level(): void {
		$settings        = get_option( 'ake_settings', array() );
		$configured_str  = is_array( $settings ) && ! empty( $settings['log_level'] ) ? (string) $settings['log_level'] : 'INFO';
		$this->min_level = self::$level_map[ strtoupper( $configured_str ) ] ?? self::INFO;
	}

	/**
	 * Set minimum log level dynamically.
	 *
	 * @param int $level Minimum integer level.
	 * @return void
	 */
	public function set_min_level( int $level ): void {
		$this->min_level = $level;
	}

	/**
	 * Log a DEBUG message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Additional structured context.
	 * @return void
	 */
	public function debug( string $message, array $context = array() ): void {
		$this->log( self::DEBUG, 'DEBUG', $message, $context );
	}

	/**
	 * Log an INFO message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Additional structured context.
	 * @return void
	 */
	public function info( string $message, array $context = array() ): void {
		$this->log( self::INFO, 'INFO', $message, $context );
	}

	/**
	 * Log a WARNING message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Additional structured context.
	 * @return void
	 */
	public function warning( string $message, array $context = array() ): void {
		$this->log( self::WARNING, 'WARNING', $message, $context );
	}

	/**
	 * Log an ERROR message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Additional structured context.
	 * @return void
	 */
	public function error( string $message, array $context = array() ): void {
		$this->log( self::ERROR, 'ERROR', $message, $context );
	}

	/**
	 * Internal log writer.
	 *
	 * @param int                  $level_num Level numeric severity.
	 * @param string               $level_str Human readable level label.
	 * @param string               $message   Log message text.
	 * @param array<string, mixed> $context   Additional metadata context.
	 * @return void
	 */
	public function log( int $level_num, string $level_str, string $message, array $context = array() ): void {
		if ( $level_num < $this->min_level ) {
			return;
		}

		$date_stamp = gmdate( 'Y-m-d' );
		$time_stamp = gmdate( 'Y-m-d H:i:s' );
		$log_file   = $this->storage->get_logs_dir() . "ake-{$date_stamp}.log";

		$memory_mb = round( memory_get_usage( true ) / ( 1024 * 1024 ), 2 );
		$context_json = ! empty( $context ) ? ' ' . wp_json_encode( $context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';

		$entry = sprintf(
			"[%s UTC] [%s] [Mem: %sMB] %s%s\n",
			$time_stamp,
			$level_str,
			$memory_mb,
			$message,
			$context_json
		);

		@file_put_contents( $log_file, $entry, FILE_APPEND | LOCK_EX );
	}

	/**
	 * Retrieve a list of existing daily log files.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_available_log_files(): array {
		$dir = $this->storage->get_logs_dir();
		if ( ! is_dir( $dir ) ) {
			return array();
		}

		$files = glob( $dir . 'ake-*.log' );
		if ( empty( $files ) ) {
			return array();
		}

		$result = array();
		rsort( $files ); // Most recent first.

		foreach ( $files as $filepath ) {
			$basename = basename( $filepath );
			$size     = filesize( $filepath );
			$mtime    = filemtime( $filepath );

			$result[] = array(
				'filename'   => $basename,
				'filepath'   => $filepath,
				'size'       => $size,
				'size_human' => Utils::bytes_to_human( false !== $size ? $size : 0 ),
				'modified'   => false !== $mtime ? gmdate( 'Y-m-d H:i:s', $mtime ) : 'Unknown',
			);
		}

		return $result;
	}

	/**
	 * Read the tail (last N lines) of a specific log file safely.
	 *
	 * @param string $filename  Log filename (e.g. ake-2026-11-13.log).
	 * @param int    $max_lines Maximum number of lines to return. Default 200.
	 * @return array<int, string>
	 */
	public function read_log_tail( string $filename, int $max_lines = 200 ): array {
		$sanitized_filename = sanitize_file_name( $filename );
		$filepath           = $this->storage->get_logs_dir() . $sanitized_filename;

		if ( ! file_exists( $filepath ) || ! is_readable( $filepath ) ) {
			return array();
		}

		$lines = file( $filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		if ( false === $lines ) {
			return array();
		}

		if ( count( $lines ) > $max_lines ) {
			return array_slice( $lines, -$max_lines );
		}

		return $lines;
	}

	/**
	 * Get latest log entries across today's log.
	 *
	 * @param int $max_lines Maximum lines. Default 10.
	 * @return array<int, string>
	 */
	public function get_latest_entries( int $max_lines = 10 ): array {
		$today_file = 'ake-' . gmdate( 'Y-m-d' ) . '.log';
		return $this->read_log_tail( $today_file, $max_lines );
	}

	/**
	 * Purge all log files.
	 *
	 * @return int Number of files purged.
	 */
	public function clear_all_logs(): int {
		$files   = glob( $this->storage->get_logs_dir() . 'ake-*.log' );
		$cleared = 0;

		if ( ! empty( $files ) ) {
			foreach ( $files as $file ) {
				if ( @unlink( $file ) ) {
					$cleared++;
				}
			}
		}

		return $cleared;
	}
}
