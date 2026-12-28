<?php
/**
 * Keeps readme.txt in step with the field names and filters the code defines (SPEC §9, §13).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Field_Names;
use WP_UnitTestCase;

/**
 * Covers readme.txt, the setup help the owner reads and wordpress.org shows.
 */
class Readme_Test extends WP_UnitTestCase {

	/**
	 * Reads the readme text.
	 *
	 * @return string
	 */
	private function readme(): string {
		return (string) file_get_contents( PERFLEAD_DIR . '/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	}

	public function test_every_base_field_name_is_written_in_backticks() {
		$readme = $this->readme();
		foreach ( Field_Names::BASE as $name ) {
			$this->assertStringContainsString( '`' . $name . '`', $readme, "Missing `$name`." );
		}
	}

	public function test_both_filter_names_are_documented() {
		$readme = $this->readme();
		$this->assertStringContainsString( 'perflead_field_names', $readme );
		$this->assertStringContainsString( 'perflead_max_length', $readme );
	}

	public function test_setup_faq_and_privacy_sections_exist() {
		$readme = $this->readme();
		$this->assertStringContainsString( "== Installation ==\n", $readme );
		$this->assertStringContainsString( "== Frequently Asked Questions ==\n", $readme );
		$this->assertStringContainsString( "== Privacy ==\n", $readme );
	}

	/**
	 * The header tells wordpress.org which release the plugin was last tested on, so it must name the
	 * WordPress the dev-check suite runs on (major.minor). Read locally: no request leaves the site.
	 */
	public function test_tested_up_to_matches_the_running_wordpress() {
		preg_match( '/^Tested up to:\s*(\S+)/mi', $this->readme(), $header );
		$this->assertArrayHasKey( 1, $header, 'readme.txt has no "Tested up to" header.' );
		preg_match( '/^\d+\.\d+/', (string) $GLOBALS['wp_version'], $running );
		$this->assertSame(
			$running[0] ?? '',
			$header[1],
			'"Tested up to" must be the major.minor of the WordPress the tests run on.'
		);
	}

	public function test_makes_no_compliance_claim() {
		$this->assertDoesNotMatchRegularExpression( '/compliant/i', $this->readme() );
	}

	/**
	 * The 0.1.0 entry is the release's changelog for users, so it must not be a placeholder.
	 */
	public function test_release_changelog_is_written_not_a_placeholder() {
		$this->assertMatchesRegularExpression( '/^= 0\.1\.0 =$/m', $this->readme() );
		preg_match( '/^= 0\.1\.0 =\n(.*?)(?=^= |\z)/ms', $this->readme(), $entry );
		$this->assertNotEmpty( $entry[1] ?? '', 'The 0.1.0 changelog entry is empty.' );
		$this->assertDoesNotMatchRegularExpression( '/in development/i', $entry[1] ?? '' );
	}
}
