<?php
/**
 * Storage Guardian: Directory management, permission verification, and security isolation.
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
 * Class Storage
 *
 * Enforces directory structures, verifies write permissions, and secures storage paths against direct HTTP traversal.
 */
class Storage {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Base storage directory path with trailing slash.
	 *
	 * @var string
	 */
	private string $base_dir;

	/**
	 * Required managed storage subdirectories.
	 *
	 * @var array<string, string>
	 */
	private array $directories = array(
		'cache'     => 'cache',
		'downloads' => 'downloads',
		'exports'   => 'exports',
		'logs'      => 'logs',
	);

	/**
	 * Get singleton instance.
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
		$this->base_dir = trailingslashit( AKE_PLUGIN_DIR . 'storage' );
		$this->ensure_directories();
	}

	/**
	 * Ensure all required directories exist and are secured.
	 *
	 * @return void
	 */
	public function ensure_directories(): void {
		if ( ! file_exists( $this->base_dir ) ) {
			wp_mkdir_p( $this->base_dir );
		}
		$this->secure_directory( $this->base_dir );

		foreach ( $this->directories as $subdir ) {
			$path = $this->base_dir . $subdir;
			if ( ! file_exists( $path ) ) {
				wp_mkdir_p( $path );
			}
			$this->secure_directory( $path );
		}
	}

	/**
	 * Secure a directory by placing index.php and .htaccess denying direct HTTP access.
	 *
	 * @param string $dir_path Absolute directory path.
	 * @return void
	 */
	public function secure_directory( string $dir_path ): void {
		$dir_path = trailingslashit( $dir_path );

		// 1. Create index.php
		$index_file = $dir_path . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
		}

		// 2. Create .htaccess to block direct browser access
		$htaccess_file = $dir_path . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content = "# Protect AKE storage from direct HTTP access\n"
				. "<IfModule authz_core_module>\n"
				. "    Require all denied\n"
				. "</IfModule>\n"
				. "<IfModule !authz_core_module>\n"
				. "    Deny from all\n"
				. "</IfModule>\n";
			@file_put_contents( $htaccess_file, $htaccess_content );
		}
	}

	/**
	 * Get base storage directory path.
	 *
	 * @return string
	 */
	public function get_base_dir(): string {
		return $this->base_dir;
	}

	/**
	 * Get cache directory path.
	 *
	 * @return string
	 */
	public function get_cache_dir(): string {
		return trailingslashit( $this->base_dir . $this->directories['cache'] );
	}

	/**
	 * Get downloads directory path.
	 *
	 * @return string
	 */
	public function get_downloads_dir(): string {
		return trailingslashit( $this->base_dir . $this->directories['downloads'] );
	}

	/**
	 * Get exports directory path.
	 *
	 * @return string
	 */
	public function get_exports_dir(): string {
		return trailingslashit( $this->base_dir . $this->directories['exports'] );
	}

	/**
	 * Get logs directory path.
	 *
	 * @return string
	 */
	public function get_logs_dir(): string {
		return trailingslashit( $this->base_dir . $this->directories['logs'] );
	}

	/**
	 * Run comprehensive health audit on all storage directories.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function check_health(): array {
		$health = array(
			'base' => $this->audit_path( $this->base_dir ),
		);

		foreach ( $this->directories as $key => $sub ) {
			$health[ $key ] = $this->audit_path( $this->base_dir . $sub );
		}

		return $health;
	}

	/**
	 * Audit a specific directory path for existence, writability, and size.
	 *
	 * @param string $path Path to check.
	 * @return array<string, mixed>
	 */
	private function audit_path( string $path ): array {
		$exists   = file_exists( $path ) && is_dir( $path );
		$writable = $exists && is_writable( $path );

		$file_count = 0;
		$total_size = 0;

		if ( $exists ) {
			$files = scandir( $path );
			if ( false !== $files ) {
				foreach ( $files as $file ) {
					if ( '.' === $file || '..' === $file || '.gitkeep' === $file ) {
						continue;
					}
					$full_file = trailingslashit( $path ) . $file;
					if ( is_file( $full_file ) ) {
						$file_count++;
						$total_size += (int) filesize( $full_file );
					}
				}
			}
		}

		return array(
			'path'       => $path,
			'exists'     => $exists,
			'writable'   => $writable,
			'file_count' => $file_count,
			'total_size' => $total_size,
			'size_human' => Utils::bytes_to_human( $total_size ),
		);
	}

	/**
	 * Clean expired files in a target storage subdirectory.
	 *
	 * @param string $directory_key 'cache', 'downloads', 'exports', or 'logs'.
	 * @param int    $max_age_seconds Maximum age in seconds before removal.
	 * @return int Number of files purged.
	 */
	public function purge_older_than( string $directory_key, int $max_age_seconds ): int {
		if ( ! isset( $this->directories[ $directory_key ] ) ) {
			return 0;
		}

		$dir = trailingslashit( $this->base_dir . $this->directories[ $directory_key ] );
		if ( ! is_dir( $dir ) ) {
			return 0;
		}

		$files        = scandir( $dir );
		$purged_count = 0;
		$now          = time();

		if ( false !== $files ) {
			foreach ( $files as $file ) {
				if ( '.' === $file || '..' === $file || '.gitkeep' === $file || 'index.php' === $file || '.htaccess' === $file ) {
					continue;
				}

				$filepath = $dir . $file;
				if ( is_file( $filepath ) ) {
					$mtime = filemtime( $filepath );
					if ( false !== $mtime && ( $now - $mtime ) > $max_age_seconds ) {
						if ( @unlink( $filepath ) ) {
							$purged_count++;
						}
					}
				}
			}
		}

		return $purged_count;
	}
}
