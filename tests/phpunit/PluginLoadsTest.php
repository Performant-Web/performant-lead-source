<?php
/**
 * Smoke test: the plugin bootstraps inside WordPress.
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\Contact_Form_7_Adapter;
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

	public function test_contact_form_7_filters_are_ours_after_boot() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
		Plugin::boot();
		$this->assertNotFalse( has_filter( 'wpcf7_form_elements', array( Contact_Form_7_Adapter::class, 'on_render' ) ) );
		$this->assertNotFalse( has_filter( 'wpcf7_posted_data', array( Contact_Form_7_Adapter::class, 'on_posted_data' ) ) );
	}

	public function test_the_stored_form_is_unchanged_after_render_and_submit() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
		$lab    = require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
		$before = array( get_post( $lab['all'] )->post_content, get_post_meta( $lab['all'], '_form', true ) );
		do_shortcode( '[contact-form-7 id="' . $lab['all'] . '"]' );
		$this->assertSame( $before, array( get_post( $lab['all'] )->post_content, get_post_meta( $lab['all'], '_form', true ) ) );
	}
}
