<?php
/**
 * Test-only: the leftover scan of QUALITY §3.1 for tests/e2e/org/lifecycle.spec.ts. Run with
 * `wp eval-file <this file>`, with the plugin inactive or uninstalled: it uses no plugin code.
 *
 * Prints a JSON list of what still carries our prefix, each as `<where>:<name>`: options and network
 * options, user and post meta keys, cron hooks on any site, Action Scheduler groups, tables, and an
 * uploads folder.
 *
 * @package Performant\LeadSource
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.NamingConventions.PrefixAllGlobals -- a test-only scan.

global $wpdb;
$perflead_like  = '%' . $wpdb->esc_like( 'perflead' ) . '%';
$perflead_found = array();
$perflead_scan  = static function ( string $where, string $sql ) use ( $wpdb, &$perflead_found ) {
	foreach ( (array) $wpdb->get_col( $sql ) as $name ) {
		$perflead_found[] = $where . ':' . $name;
	}
};

$perflead_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );
foreach ( $perflead_sites as $perflead_site ) {
	if ( is_multisite() ) {
		switch_to_blog( (int) $perflead_site );
	}
	$perflead_scan( 'option', $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $perflead_like ) );
	$perflead_scan( 'postmeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $perflead_like ) );
	wp_cache_delete( 'cron', 'options' );
	foreach ( (array) _get_cron_array() as $perflead_hooks ) {
		foreach ( array_keys( (array) $perflead_hooks ) as $perflead_hook ) {
			if ( false !== strpos( (string) $perflead_hook, 'perflead' ) ) {
				$perflead_found[] = 'cron:' . $perflead_hook;
			}
		}
	}
	// Tables named with this site's prefix: the database also holds other installs' (Plugin Check's `wp_pc_`).
	$perflead_scan( 'table', $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'perflead' ) . '%' ) );
	$perflead_groups = $wpdb->prefix . 'actionscheduler_groups';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $perflead_groups ) ) ) ) {
		$perflead_scan( 'actionscheduler_group', $wpdb->prepare( "SELECT slug FROM {$perflead_groups} WHERE slug LIKE %s", $perflead_like ) );
	}
	if ( is_multisite() ) {
		restore_current_blog();
	}
}
if ( is_multisite() ) {
	$perflead_scan( 'sitemeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $perflead_like ) );
}
$perflead_scan( 'usermeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $perflead_like ) );
foreach ( (array) glob( wp_upload_dir( null, false )['basedir'] . '/*perflead*' ) as $perflead_path ) {
	$perflead_found[] = 'uploads:' . basename( (string) $perflead_path );
}

$perflead_found = array_values( array_unique( $perflead_found ) );
sort( $perflead_found );
echo wp_json_encode( $perflead_found );
