<?php
/**
 * Versioned, Idempotent Database Migration Runner.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Safely upgrades existing v1.0.0 databases to the current schema without data loss.
 */
class PingC_Migrator {

	/**
	 * Run migrations automatically if stored schema version differs from PINGC_DB_VERSION.
	 *
	 * @return void
	 */
	public static function maybe_migrate() {
		$current = (string) get_option( 'pingc_db_version', '' );
		if ( PINGC_DB_VERSION === $current ) {
			return;
		}
		if ( get_transient( 'pingc_migrating_lock' ) ) {
			return;
		}
		set_transient( 'pingc_migrating_lock', 1, 30 );
		try {
			self::run_migrations();
		} finally {
			delete_transient( 'pingc_migrating_lock' );
		}
	}

	/**
	 * Apply current schema via dbDelta (idempotent column/index/table upgrades).
	 *
	 * @return void
	 */
	public static function run_migrations() {
		PingC_Activator::create_tables();
	}
}
