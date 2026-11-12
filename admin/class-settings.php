<?php
/**
 * Settings API registration, sanitization, and options access.
 *
 * @package           AKE
 * @subpackage        AKE/Admin
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Admin;

use AKE\Storage;
use AKE\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Settings
 *
 * Manages plugin configuration, options registration, sanitization, and defaults.
 */
class Settings {

	public const OPTION_NAME = 'ake_settings';

	/**
	 * Storage guardian instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Constructor.
	 *
	 * @param Storage $storage Storage manager instance.
	 */
	public function __construct( Storage $storage ) {
		$this->storage = $storage;
	}

	/**
	 * Retrieve all configured settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all(): array {
		$defaults = $this->get_defaults();
		$options  = get_option( self::OPTION_NAME, array() );

		return is_array( $options ) ? array_merge( $defaults, $options ) : $defaults;
	}

	/**
	 * Retrieve a specific setting value.
	 *
	 * @param string $key     Setting key name.
	 * @param mixed  $default Fallback value if setting not found.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$settings = $this->get_all();
		return $settings[ $key ] ?? $default;
	}

	/**
	 * Default engine configuration values.
	 *
	 * @return array<string, mixed>
	 */
	public function get_defaults(): array {
		return array(
			'download_path'   => $this->storage->get_downloads_dir(),
			'export_path'     => $this->storage->get_exports_dir(),
			'batch_size'      => 1000,
			'memory_limit'    => '512M',
			'execution_time'  => 300,
			'log_level'       => 'INFO',
			'log_retention'   => 30,
			'enable_ai_hooks' => 1,
		);
	}

	/**
	 * Register Settings API fields and sections with WordPress.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'ake_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->get_defaults(),
			)
		);

		// Section: Storage & Environment
		add_settings_section(
			'ake_storage_section',
			__( 'Storage & Environment Settings', 'antarman-knowledge-engine' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Configure storage locations and batch processing limits for the knowledge engine.', 'antarman-knowledge-engine' ) . '</p>';
			},
			'ake_settings'
		);

		// Section: Logging & Telemetry
		add_settings_section(
			'ake_logging_section',
			__( 'Logging & Telemetry', 'antarman-knowledge-engine' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Manage audit logging thresholds and retention cycles.', 'antarman-knowledge-engine' ) . '</p>';
			},
			'ake_settings'
		);

		// Fields
		add_settings_field(
			'batch_size',
			__( 'Batch Processing Size', 'antarman-knowledge-engine' ),
			array( $this, 'render_batch_size_field' ),
			'ake_settings',
			'ake_storage_section'
		);

		add_settings_field(
			'memory_limit',
			__( 'Execution Memory Limit', 'antarman-knowledge-engine' ),
			array( $this, 'render_memory_limit_field' ),
			'ake_settings',
			'ake_storage_section'
		);

		add_settings_field(
			'execution_time',
			__( 'Max Execution Time (seconds)', 'antarman-knowledge-engine' ),
			array( $this, 'render_execution_time_field' ),
			'ake_settings',
			'ake_storage_section'
		);

		add_settings_field(
			'log_level',
			__( 'Minimum Log Level', 'antarman-knowledge-engine' ),
			array( $this, 'render_log_level_field' ),
			'ake_settings',
			'ake_logging_section'
		);

		add_settings_field(
			'log_retention',
			__( 'Log Retention (Days)', 'antarman-knowledge-engine' ),
			array( $this, 'render_log_retention_field' ),
			'ake_settings',
			'ake_logging_section'
		);
	}

	/**
	 * Sanitize submitted settings inputs.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( mixed $input ): array {
		$sanitized = $this->get_defaults();

		if ( ! is_array( $input ) ) {
			return $sanitized;
		}

		if ( isset( $input['batch_size'] ) ) {
			$batch = (int) $input['batch_size'];
			$sanitized['batch_size'] = max( 100, min( 10000, $batch ) );
		}

		if ( isset( $input['memory_limit'] ) ) {
			$valid_limits = array( '256M', '512M', '1024M', '2048M' );
			$sanitized['memory_limit'] = in_array( $input['memory_limit'], $valid_limits, true ) ? $input['memory_limit'] : '512M';
		}

		if ( isset( $input['execution_time'] ) ) {
			$time = (int) $input['execution_time'];
			$sanitized['execution_time'] = max( 30, min( 3600, $time ) );
		}

		if ( isset( $input['log_level'] ) ) {
			$valid_levels = array( 'DEBUG', 'INFO', 'WARNING', 'ERROR' );
			$sanitized['log_level'] = in_array( $input['log_level'], $valid_levels, true ) ? $input['log_level'] : 'INFO';
		}

		if ( isset( $input['log_retention'] ) ) {
			$retention = (int) $input['log_retention'];
			$sanitized['log_retention'] = max( 7, min( 365, $retention ) );
		}

		return $sanitized;
	}

	/**
	 * Field renderers.
	 */
	public function render_batch_size_field(): void {
		$val = $this->get( 'batch_size', 1000 );
		?>
		<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[batch_size]" value="<?php echo esc_attr( (string) $val ); ?>" class="regular-text" min="100" max="10000" step="100" />
		<p class="description"><?php esc_html_e( 'Number of records processed in each queue batch chunk (Recommended: 1000).', 'antarman-knowledge-engine' ); ?></p>
		<?php
	}

	public function render_memory_limit_field(): void {
		$val = $this->get( 'memory_limit', '512M' );
		$options = array( '256M', '512M', '1024M', '2048M' );
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[memory_limit]">
			<?php foreach ( $options as $opt ) : ?>
				<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $val, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Memory limit allocated during heavy batch import/export tasks.', 'antarman-knowledge-engine' ); ?></p>
		<?php
	}

	public function render_execution_time_field(): void {
		$val = $this->get( 'execution_time', 300 );
		?>
		<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[execution_time]" value="<?php echo esc_attr( (string) $val ); ?>" class="regular-text" min="30" max="3600" step="30" />
		<p class="description"><?php esc_html_e( 'Maximum PHP execution time in seconds for worker operations (0 = unlimited where supported).', 'antarman-knowledge-engine' ); ?></p>
		<?php
	}

	public function render_log_level_field(): void {
		$val = $this->get( 'log_level', 'INFO' );
		$levels = array( 'DEBUG', 'INFO', 'WARNING', 'ERROR' );
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[log_level]">
			<?php foreach ( $levels as $lvl ) : ?>
				<option value="<?php echo esc_attr( $lvl ); ?>" <?php selected( $val, $lvl ); ?>><?php echo esc_html( $lvl ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Audit logging verbosity. DEBUG records detailed trace context.', 'antarman-knowledge-engine' ); ?></p>
		<?php
	}

	public function render_log_retention_field(): void {
		$val = $this->get( 'log_retention', 30 );
		?>
		<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[log_retention]" value="<?php echo esc_attr( (string) $val ); ?>" class="regular-text" min="7" max="365" />
		<p class="description"><?php esc_html_e( 'Number of days to preserve daily rotating log files before automated pruning.', 'antarman-knowledge-engine' ); ?></p>
		<?php
	}
}
