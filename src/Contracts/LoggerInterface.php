<?php
/**
 * Logger Port Interface.
 *
 * Provides a framework-agnostic logging contract compatible with PSR-3.
 *
 * @package           AKE
 * @subpackage        AKE\Contracts
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Contracts;

/**
 * Interface LoggerInterface
 */
interface LoggerInterface {

	/**
	 * Log a DEBUG message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @return void
	 */
	public function debug( string $message, array $context = array() ): void;

	/**
	 * Log an INFO message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @return void
	 */
	public function info( string $message, array $context = array() ): void;

	/**
	 * Log a WARNING message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @return void
	 */
	public function warning( string $message, array $context = array() ): void;

	/**
	 * Log an ERROR message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @return void
	 */
	public function error( string $message, array $context = array() ): void;

	/**
	 * Log message with arbitrary severity tier.
	 *
	 * @param int                  $level_num Level code.
	 * @param string               $level_str Label ('DEBUG', 'INFO', etc.).
	 * @param string               $message   Log message.
	 * @param array<string, mixed> $context   Context payload.
	 * @return void
	 */
	public function log( int $level_num, string $level_str, string $message, array $context = array() ): void;
}
