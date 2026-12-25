<?php
/**
 * Smoke test: the plugin bootstraps inside WordPress.
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Plugin;
use WP_UnitTestCase;

/**
 * Covers the bootstrap file.
 */
class PluginLoadsTest extends WP_UnitTestCase {

	public function test_constants_are_defined() {
		$this->assertTrue( defined( 'PERFLEAD_VERSION' ) );
		$this->assertTrue( defined( 'PERFLEAD_FILE' ) );
		$this->assertTrue( defined( 'PERFLEAD_DIR' ) );
		$this->assertFileExists( PERFLEAD_FILE );
	}

	public function test_version_constant_matches_the_header_and_the_readme() {
		$data = get_plugin_data( PERFLEAD_FILE, false, false );
		$this->assertSame( $data['Version'], PERFLEAD_VERSION );
		$this->assertStringContainsString( 'Stable tag: ' . PERFLEAD_VERSION . "\n", (string) file_get_contents( PERFLEAD_DIR . '/readme.txt' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	}

	public function test_classes_autoload() {
		$this->assertTrue( class_exists( Plugin::class ) );
	}

	public function test_boot_runs_once() {
		Plugin::boot();
		$this->assertSame( 1, did_action( 'perflead_loaded' ) );
	}
}
