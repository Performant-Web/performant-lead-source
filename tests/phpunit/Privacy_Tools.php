<?php
/**
 * Runs WordPress's Export and Erase Personal Data tools the way core's admin screens do (SPEC §15 item 8).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use ReflectionFunction;
use ReflectionMethod;

/**
 * For the adapter tests: what the privacy tools export and erase for an address, and which files their callbacks are in.
 */
trait Privacy_Tools {

	/**
	 * Every registered exporter's first page for the address, as one JSON string.
	 *
	 * @param string $email The address the site owner would enter.
	 */
	private static function exported( string $email ): string {
		$pages = array();
		foreach ( apply_filters( 'wp_privacy_personal_data_exporters', array() ) as $exporter ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.
			$pages[] = call_user_func( $exporter['callback'], $email, 1 );
		}
		return (string) wp_json_encode( $pages );
	}

	/**
	 * Runs every registered eraser's first page for the address.
	 *
	 * @param string $email The address the site owner would enter.
	 */
	private static function erase( string $email ): void {
		foreach ( apply_filters( 'wp_privacy_personal_data_erasers', array() ) as $eraser ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.
			call_user_func( $eraser['callback'], $email, 1 );
		}
	}

	/**
	 * Whether any registered exporter or eraser has its callback in the given plugin's folder.
	 *
	 * @param string $slug The plugin's folder name, e.g. contact-form-7.
	 */
	private static function plugin_has_privacy_tools( string $slug ): bool {
		$folder = wp_normalize_path( (string) realpath( dirname( __DIR__, 3 ) . '/' . $slug ) . '/' );
		$tools  = array_merge(
			apply_filters( 'wp_privacy_personal_data_exporters', array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.
			apply_filters( 'wp_privacy_personal_data_erasers', array() ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.
		);
		foreach ( $tools as $tool ) {
			$callback   = $tool['callback'];
			$reflection = is_array( $callback ) ? perflead_accessible( new ReflectionMethod( $callback[0], $callback[1] ) ) : new ReflectionFunction( $callback );
			if ( str_starts_with( wp_normalize_path( (string) realpath( (string) $reflection->getFileName() ) ), $folder ) ) {
				return true;
			}
		}
		return false;
	}
}
