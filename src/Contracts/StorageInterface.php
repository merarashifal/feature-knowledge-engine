<?php
/**
 * Storage Port Interface.
 *
 * Provides a framework-agnostic filesystem directory manager for caching,
 * downloads, exports, and logs.
 *
 * @package           AKE
 * @subpackage        AKE\Contracts
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Contracts;

/**
 * Interface StorageInterface
 */
interface StorageInterface {

	/**
	 * Get base storage directory path.
	 *
	 * @return string
	 */
	public function get_base_dir(): string;

	/**
	 * Get cache directory path.
	 *
	 * @return string
	 */
	public function get_cache_dir(): string;

	/**
	 * Get downloads staging directory path.
	 *
	 * @return string
	 */
	public function get_downloads_dir(): string;

	/**
	 * Get exports directory path.
	 *
	 * @return string
	 */
	public function get_exports_dir(): string;

	/**
	 * Get logs directory path.
	 *
	 * @return string
	 */
	public function get_logs_dir(): string;

	/**
	 * Ensure directory exists and is writable.
	 *
	 * @param string $path Target path.
	 * @return bool
	 */
	public function ensure_directory( string $path ): bool;
}
