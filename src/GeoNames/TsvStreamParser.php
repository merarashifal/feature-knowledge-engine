<?php
/**
 * Zero-Memory TSV and ZIP Stream Parser.
 *
 * Efficiently streams multi-gigabyte tab-delimited GeoNames datasets
 * using PHP Generators (yield), preventing PHP memory exhaustion.
 *
 * @package           AKE
 * @subpackage        AKE\GeoNames
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\GeoNames;

use Generator;
use RuntimeException;
use ZipArchive;

/**
 * Class TsvStreamParser
 */
class TsvStreamParser {

	/**
	 * Stream individual rows one at a time.
	 *
	 * @param string      $file_path Source file path (.txt or .zip).
	 * @param string|null $entry_name Target filename inside zip if file is .zip.
	 * @return Generator<int, array<int, string>> Yields [line_number => columns_array]
	 * @throws RuntimeException If file cannot be read.
	 */
	public static function stream_rows( string $file_path, ?string $entry_name = null ): Generator {
		$stream_handle = self::open_stream( $file_path, $entry_name );

		try {
			$line_num = 0;
			while ( ( $row = fgetcsv( $stream_handle, 0, "\t" ) ) !== false ) {
				$line_num++;

				// Skip empty rows or comment lines
				if ( empty( $row ) || ( isset( $row[0] ) && str_starts_with( trim( $row[0] ), '#' ) ) ) {
					continue;
				}

				yield $line_num => $row;
			}
		} finally {
			if ( is_resource( $stream_handle ) ) {
				fclose( $stream_handle );
			}
		}
	}

	/**
	 * Stream rows grouped in memory-safe chunks of specified size.
	 *
	 * @param string      $file_path  Source file path (.txt or .zip).
	 * @param int         $chunk_size Number of rows per chunk. Default 1000.
	 * @param string|null $entry_name Target filename inside zip if file is .zip.
	 * @return Generator<int, array<int, array<int, string>>> Yields array of rows
	 */
	public static function stream_chunks( string $file_path, int $chunk_size = 1000, ?string $entry_name = null ): Generator {
		$chunk = array();

		foreach ( self::stream_rows( $file_path, $entry_name ) as $row ) {
			$chunk[] = $row;
			if ( count( $chunk ) >= $chunk_size ) {
				yield $chunk;
				$chunk = array();
			}
		}

		if ( ! empty( $chunk ) ) {
			yield $chunk;
		}
	}

	/**
	 * Open a readable stream handle for raw file or compressed zip entry.
	 *
	 * @param string      $file_path  File path.
	 * @param string|null $entry_name Entry file inside zip.
	 * @return resource
	 * @throws RuntimeException
	 */
	private static function open_stream( string $file_path, ?string $entry_name = null ) {
		if ( ! file_exists( $file_path ) ) {
			throw new RuntimeException( "File not found for streaming: {$file_path}" );
		}

		// Handle ZIP files
		if ( str_ends_with( strtolower( $file_path ), '.zip' ) ) {
			if ( ! class_exists( 'ZipArchive' ) ) {
				throw new RuntimeException( 'PHP ZipArchive extension required to stream .zip archives.' );
			}

			$zip = new ZipArchive();
			if ( true !== $zip->open( $file_path ) ) {
				throw new RuntimeException( "Failed to open zip archive: {$file_path}" );
			}

			// If entry name not provided, find the primary .txt file in the zip
			if ( null === $entry_name ) {
				for ( $i = 0; $i < $zip->numFiles; $i++ ) {
					$name = $zip->getNameIndex( $i );
					if ( str_ends_with( strtolower( $name ), '.txt' ) && ! str_contains( $name, 'readme' ) ) {
						$entry_name = $name;
						break;
					}
				}
			}

			if ( null === $entry_name ) {
				$zip->close();
				throw new RuntimeException( "No suitable .txt entry found inside zip archive: {$file_path}" );
			}

			$stream = $zip->getStream( $entry_name );
			if ( false === $stream ) {
				$zip->close();
				throw new RuntimeException( "Failed to extract stream for {$entry_name} from {$file_path}" );
			}

			return $stream;
		}

		// Plain text file
		$handle = fopen( $file_path, 'rb' );
		if ( false === $handle ) {
			throw new RuntimeException( "Failed to open file for read: {$file_path}" );
		}

		return $handle;
	}

	/**
	 * Quickly count total non-comment lines in a file.
	 *
	 * @param string      $file_path  Source file.
	 * @param string|null $entry_name Zip entry name.
	 * @return int Total lines.
	 */
	public static function count_lines( string $file_path, ?string $entry_name = null ): int {
		$count = 0;
		foreach ( self::stream_rows( $file_path, $entry_name ) as $row ) {
			$count++;
		}
		return $count;
	}
}
