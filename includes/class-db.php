<?php
/**
 * Database abstraction layer, table definitions, and dbDelta schema management.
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
 * Class DB
 *
 * Handles database schema installation, migrations, table naming, and telemetry.
 */
class DB {

	/**
	 * Canonical table names without WordPress prefix.
	 *
	 * @var array<int, string>
	 */
	public const TABLES = array(
		'country',
		'state',
		'district',
		'place',
		'place_alias',
		'entity',
		'entity_relation',
		'setting',
		'job',
		'queue',
		'import_log',
		'export_log',
		'download_log',
		'api_key',
		'version_history',
	);

	/**
	 * Get full table name with WordPress database prefix.
	 *
	 * @param string $table_key Canonical table key (e.g. 'place', 'entity').
	 * @return string Full prefixed table name.
	 */
	public function get_table( string $table_key ): string {
		global $wpdb;
		return $wpdb->prefix . AKE_PLUGIN_PREFIX . $table_key;
	}

	/**
	 * Check if a table exists in the current WordPress database.
	 *
	 * @param string $full_table_name Prefixed table name.
	 * @return bool
	 */
	public function table_exists( string $full_table_name ): bool {
		global $wpdb;
		$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $full_table_name );
		return $wpdb->get_var( $query ) === $full_table_name;
	}

	/**
	 * Install or upgrade the database schema using WordPress dbDelta().
	 *
	 * @return array<string, string> dbDelta output array.
	 */
	public function install_or_upgrade(): array {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$schema          = $this->get_schema_sql( $charset_collate );

		return dbDelta( $schema );
	}

	/**
	 * Generate the complete dbDelta-compatible SQL schema for all 14 tables.
	 *
	 * Note: dbDelta requires strict formatting:
	 * - Two spaces after PRIMARY KEY
	 * - Lowercase data types
	 * - Standalone INDEX/KEY lines with named keys
	 *
	 * @param string $charset_collate Table charset and collation.
	 * @return string dbDelta SQL string.
	 */
	public function get_schema_sql( string $charset_collate ): string {
		$t_country         = $this->get_table( 'country' );
		$t_state           = $this->get_table( 'state' );
		$t_district        = $this->get_table( 'district' );
		$t_place           = $this->get_table( 'place' );
		$t_place_alias     = $this->get_table( 'place_alias' );
		$t_entity          = $this->get_table( 'entity' );
		$t_entity_relation = $this->get_table( 'entity_relation' );
		$t_setting         = $this->get_table( 'setting' );
		$t_job             = $this->get_table( 'job' );
		$t_queue           = $this->get_table( 'queue' );
		$t_import_log      = $this->get_table( 'import_log' );
		$t_export_log      = $this->get_table( 'export_log' );
		$t_download_log    = $this->get_table( 'download_log' );
		$t_api_key         = $this->get_table( 'api_key' );
		$t_version_history = $this->get_table( 'version_history' );

		return "
CREATE TABLE {$t_country} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  iso2 varchar(2) not null,
  iso3 varchar(3) default null,
  name varchar(100) not null,
  official_name varchar(150) default null,
  capital varchar(100) default null,
  currency varchar(10) default null,
  phone_code varchar(20) default null,
  latitude decimal(10,8) default null,
  longitude decimal(11,8) default null,
  metadata longtext default null,
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  UNIQUE KEY uk_iso2 (iso2),
  KEY idx_iso3 (iso3),
  KEY idx_name (name)
) {$charset_collate};

CREATE TABLE {$t_state} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  country_id bigint(20) unsigned not null,
  name varchar(150) not null,
  code varchar(20) default null,
  type varchar(50) default 'state',
  latitude decimal(10,8) default null,
  longitude decimal(11,8) default null,
  metadata longtext default null,
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  KEY idx_country_id (country_id),
  KEY idx_name (name),
  KEY idx_code (code)
) {$charset_collate};

CREATE TABLE {$t_district} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  state_id bigint(20) unsigned not null,
  country_id bigint(20) unsigned not null,
  name varchar(150) not null,
  headquarters varchar(150) default null,
  latitude decimal(10,8) default null,
  longitude decimal(11,8) default null,
  metadata longtext default null,
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  KEY idx_state_id (state_id),
  KEY idx_country_id (country_id),
  KEY idx_name (name)
) {$charset_collate};

CREATE TABLE {$t_place} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  country_id bigint(20) unsigned not null,
  state_id bigint(20) unsigned default null,
  district_id bigint(20) unsigned default null,
  name varchar(200) not null,
  asciiname varchar(200) default null,
  place_type varchar(100) not null default 'populated_place',
  latitude decimal(10,8) not null,
  longitude decimal(11,8) not null,
  elevation int(11) default null,
  timezone varchar(50) default null,
  population bigint(20) default null,
  geoname_id bigint(20) unsigned default null,
  metadata longtext default null,
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  KEY idx_place_type (place_type),
  KEY idx_geoname_id (geoname_id),
  KEY idx_country_state_district (country_id, state_id, district_id),
  KEY idx_name (name(50)),
  KEY idx_asciiname (asciiname(50)),
  KEY idx_coordinates (latitude, longitude)
) {$charset_collate};

CREATE TABLE {$t_place_alias} (
  id bigint(20) unsigned not null auto_increment,
  place_id bigint(20) unsigned not null,
  language_code varchar(10) not null default 'en',
  alias varchar(255) not null,
  is_preferred tinyint(1) not null default 0,
  is_historic tinyint(1) not null default 0,
  created_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  KEY idx_place_id (place_id),
  KEY idx_alias (alias(50)),
  KEY idx_lang_place (language_code, place_id)
) {$charset_collate};

CREATE TABLE {$t_entity} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  entity_type varchar(50) not null,
  name varchar(255) not null,
  slug varchar(255) not null,
  place_id bigint(20) unsigned default null,
  description longtext default null,
  metadata longtext default null,
  ai_attributes longtext default null,
  status varchar(20) not null default 'published',
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  KEY idx_entity_type (entity_type),
  KEY idx_slug (slug(50)),
  KEY idx_place_id (place_id),
  KEY idx_status (status)
) {$charset_collate};

CREATE TABLE {$t_entity_relation} (
  id bigint(20) unsigned not null auto_increment,
  source_entity_id bigint(20) unsigned not null,
  target_entity_id bigint(20) unsigned not null,
  relation_type varchar(50) not null,
  weight decimal(5,2) not null default 1.00,
  metadata longtext default null,
  created_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  KEY idx_source_relation (source_entity_id, relation_type),
  KEY idx_target_relation (target_entity_id, relation_type),
  KEY idx_relation_type (relation_type)
) {$charset_collate};

CREATE TABLE {$t_setting} (
  setting_key varchar(100) not null,
  setting_value longtext not null,
  autoload tinyint(1) not null default 1,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (setting_key)
) {$charset_collate};

CREATE TABLE {$t_job} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  job_type varchar(50) not null,
  title varchar(255) not null,
  total_items bigint(20) unsigned not null default 0,
  processed_items bigint(20) unsigned not null default 0,
  failed_items bigint(20) unsigned not null default 0,
  status varchar(20) not null default 'pending',
  initiated_by bigint(20) unsigned not null default 0,
  started_at datetime default null,
  finished_at datetime default null,
  metadata longtext default null,
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  KEY idx_job_type (job_type),
  KEY idx_status (status)
) {$charset_collate};

CREATE TABLE {$t_queue} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  job_id bigint(20) unsigned not null,
  task_type varchar(50) not null,
  payload longtext not null,
  priority tinyint(3) unsigned not null default 5,
  status varchar(20) not null default 'pending',
  attempts tinyint(3) unsigned not null default 0,
  max_attempts tinyint(3) unsigned not null default 3,
  error_message text default null,
  scheduled_at datetime not null default current_timestamp,
  started_at datetime default null,
  completed_at datetime default null,
  created_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  KEY idx_job_status (job_id, status),
  KEY idx_priority_status (priority, status),
  KEY idx_scheduled_status (status, scheduled_at)
) {$charset_collate};

CREATE TABLE {$t_import_log} (
  id bigint(20) unsigned not null auto_increment,
  job_id bigint(20) unsigned default null,
  source varchar(100) not null,
  batch_number int(10) unsigned not null default 1,
  records_processed int(10) unsigned not null default 0,
  records_failed int(10) unsigned not null default 0,
  details longtext default null,
  created_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  KEY idx_job_id (job_id),
  KEY idx_source (source)
) {$charset_collate};

CREATE TABLE {$t_export_log} (
  id bigint(20) unsigned not null auto_increment,
  job_id bigint(20) unsigned default null,
  format varchar(20) not null,
  file_name varchar(255) not null,
  file_size bigint(20) unsigned not null default 0,
  record_count bigint(20) unsigned not null default 0,
  checksum varchar(64) default null,
  created_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  KEY idx_job_id (job_id),
  KEY idx_format (format)
) {$charset_collate};

CREATE TABLE {$t_download_log} (
  id bigint(20) unsigned not null auto_increment,
  source_url text not null,
  local_path varchar(255) not null,
  file_size bigint(20) unsigned not null default 0,
  http_status int(5) not null default 0,
  duration_seconds decimal(8,2) not null default 0.00,
  status varchar(20) not null default 'completed',
  created_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  KEY idx_status (status)
) {$charset_collate};

CREATE TABLE {$t_api_key} (
  id bigint(20) unsigned not null auto_increment,
  uuid char(36) not null,
  name varchar(100) not null,
  key_prefix varchar(16) not null,
  key_hash char(64) not null,
  tier varchar(20) not null default 'standard',
  rate_limit int(10) unsigned not null default 60,
  permissions text not null,
  allowed_origins text default null,
  last_used_at datetime default null,
  request_count bigint(20) unsigned not null default 0,
  status varchar(20) not null default 'active',
  created_at datetime not null default current_timestamp,
  updated_at datetime not null default current_timestamp on update current_timestamp,
  PRIMARY KEY  (id),
  UNIQUE KEY uk_uuid (uuid),
  UNIQUE KEY uk_key_hash (key_hash),
  KEY idx_key_prefix (key_prefix),
  KEY idx_status (status)
) {$charset_collate};

CREATE TABLE {$t_version_history} (
  id bigint(20) unsigned not null auto_increment,
  version varchar(20) not null,
  db_version int(10) unsigned not null,
  migration_script varchar(100) not null,
  execution_time_ms decimal(8,2) not null default 0.00,
  status varchar(20) not null default 'success',
  executed_at datetime not null default current_timestamp,
  PRIMARY KEY  (id),
  KEY idx_version (version),
  KEY idx_db_version (db_version)
) {$charset_collate};
";
	}

	/**
	 * Retrieve telemetry row counts and table status for the dashboard.
	 *
	 * @return array<string, array<string, mixed>> Table key to metadata map.
	 */
	public function get_table_metrics(): array {
		global $wpdb;

		$metrics = array();

		foreach ( self::TABLES as $table_key ) {
			$full_name = $this->get_table( $table_key );
			$exists    = $this->table_exists( $full_name );
			$rows      = 0;
			$size_bytes = 0;

			if ( $exists ) {
				// Fast row estimate or exact count
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$full_name}" );

				// Get table data length
				$status = $wpdb->get_row(
					$wpdb->prepare(
						'SELECT DATA_LENGTH, INDEX_LENGTH FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s',
						$wpdb->dbname,
						$full_name
					)
				);

				if ( $status ) {
					$size_bytes = (int) $status->DATA_LENGTH + (int) $status->INDEX_LENGTH;
				}
			}

			$metrics[ $table_key ] = array(
				'name'       => $full_name,
				'exists'     => $exists,
				'rows'       => $rows,
				'size_bytes' => $size_bytes,
				'size_human' => Utils::bytes_to_human( $size_bytes ),
			);
		}

		return $metrics;
	}
}
