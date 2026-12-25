<?php
/**
 * The lab forms fixture: Contact Form 7 forms and pages for later tests.
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use WP_UnitTestCase;
use WPCF7_ContactForm;

/**
 * Covers tests/fixtures/lead-forms.php.
 */
class Lab_Forms_Test extends WP_UnitTestCase {

	private function run_fixture() {
		return require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
	}

	private function hidden_names( $form_id ) {
		$form = WPCF7_ContactForm::get_instance( $form_id );
		return array_values( wp_list_pluck( $form->scan_form_tags( array( 'type' => 'hidden' ) ), 'name' ) );
	}

	public function set_up() {
		parent::set_up();
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
	}

	public function test_the_fixture_returns_the_forms_and_pages() {
		$lab = $this->run_fixture();
		$this->assertGreaterThan( 0, $lab['all'] );
		$this->assertGreaterThan( 0, $lab['none'] );
		$this->assertSame( array( 'lab-form', 'lab-form-2', 'lab-no-fields', 'lab-plain' ), array_keys( $lab['pages'] ) );
		foreach ( $lab['pages'] as $id ) {
			$this->assertGreaterThan( 0, $id );
		}
	}

	public function test_the_forms_carry_the_expected_hidden_fields() {
		$lab = $this->run_fixture();
		$this->assertSame(
			array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'perflead_referrer', 'perflead_first_page' ),
			$this->hidden_names( $lab['all'] )
		);
		$this->assertSame( array( 'other_field' ), $this->hidden_names( $lab['none'] ) );
	}

	public function test_a_second_run_creates_nothing() {
		$first  = $this->run_fixture();
		$forms  = wp_count_posts( 'wpcf7_contact_form' )->publish;
		$pages  = wp_count_posts( 'page' )->publish;
		$second = $this->run_fixture();
		$this->assertSame( $first, $second );
		$this->assertEquals( $forms, wp_count_posts( 'wpcf7_contact_form' )->publish );
		$this->assertEquals( $pages, wp_count_posts( 'page' )->publish );
	}
}
