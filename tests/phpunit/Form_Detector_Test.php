<?php
/**
 * Covers Form_Detector: our field in a form, yes or no (SPEC §8 F2, §9).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\WPForms_Adapter;
use Performant\LeadSource\Form_Detector;
use WP_UnitTestCase;

/**
 * Form_Detector::check(), found() and reset().
 */
class Form_Detector_Test extends WP_UnitTestCase {

	/**
	 * Start each test with nothing recorded.
	 */
	public function set_up() {
		parent::set_up();
		Form_Detector::reset();
	}

	/**
	 * Remove the filter and the record.
	 */
	public function tear_down() {
		remove_all_filters( 'perflead_field_names' );
		Form_Detector::reset();
		parent::tear_down();
	}

	public function test_a_field_of_ours_is_found_and_recorded() {
		$this->assertTrue( Form_Detector::check( array( 'your-name', 'utm_source' ) ) );
		$this->assertTrue( Form_Detector::found() );
	}

	public function test_no_field_of_ours_is_not_found() {
		$this->assertFalse( Form_Detector::check( array( 'your-name', 'other_field' ) ) );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_reset_clears_the_record() {
		Form_Detector::check( array( 'utm_source' ) );
		Form_Detector::reset();
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_container_class_is_found() {
		$this->assertTrue( Form_Detector::check( array(), array( 'wpforms-field', 'perflead-utm_campaign' ) ) );
	}

	/**
	 * Opt-in (#97): a hidden field named gclid is the owner naming the field.
	 */
	public function test_a_form_whose_only_field_of_ours_is_gclid_is_found() {
		$this->assertTrue( Form_Detector::check( array( 'your-name', 'your-email', 'gclid' ) ) );
		$this->assertTrue( Form_Detector::found() );
	}

	public function test_a_gclid_container_class_is_found() {
		$this->assertTrue( Form_Detector::check( array(), array( 'wpforms-field', 'perflead-gclid' ) ) );
	}

	public function test_a_wpforms_css_string_split_as_the_adapter_does_is_found() {
		$this->assertTrue( Form_Detector::check( array(), WPForms_Adapter::split_classes( 'a perflead-utm_source b' ) ) );
	}

	public function test_names_are_case_sensitive_and_classes_must_be_ours() {
		$this->assertFalse( Form_Detector::check( array( 'UTM_SOURCE' ) ) );
		$this->assertFalse( Form_Detector::check( array(), array( 'perflead-foo' ) ) );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_a_name_added_by_the_filter_is_found() {
		add_filter(
			'perflead_field_names',
			static function ( $names ) {
				return array_merge( $names, array( 'utm_id' ) );
			}
		);
		$this->assertTrue( Form_Detector::check( array( 'utm_id' ) ) );
	}

	public function test_non_strings_are_ignored() {
		$this->assertFalse( Form_Detector::check( array( 42, null ) ) );
		$this->assertFalse( Form_Detector::check( array(), array( 42, null ) ) );
	}

	public function test_check_runs_no_query() {
		global $wpdb;
		Form_Detector::check( array( 'utm_source' ) );
		$before = $wpdb->num_queries;
		Form_Detector::check( array( 'utm_source', 'x' ), array( 'perflead-utm_term' ) );
		$this->assertSame( $before, $wpdb->num_queries );
	}
}
