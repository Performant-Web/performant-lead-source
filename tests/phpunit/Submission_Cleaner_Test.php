<?php
/**
 * Covers Submission_Cleaner: caps and strips our fields in posted data (SPEC §8 F3, §9, §10; Must never 7).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Submission_Cleaner;
use WP_UnitTestCase;

/**
 * Submission_Cleaner::clean() and clean_value().
 */
class Submission_Cleaner_Test extends WP_UnitTestCase {

	/**
	 * Remove the filters each test adds.
	 */
	public function tear_down() {
		remove_all_filters( 'perflead_field_names' );
		remove_all_filters( 'perflead_max_length' );
		parent::tear_down();
	}

	public function test_forged_utm_source_is_capped_and_stripped_of_markup() {
		$value = '<script>x</script><b>y</b>' . str_repeat( 'a', 5000 );

		$cleaned = Submission_Cleaner::clean( array( 'utm_source' => $value ) )['utm_source'];

		$this->assertStringNotContainsString( '<', $cleaned );
		$this->assertStringNotContainsString( '>', $cleaned );
		$this->assertLessThanOrEqual( 200, mb_strlen( $cleaned ) );
	}

	public function test_long_multibyte_value_is_cut_to_200_characters_of_valid_utf8() {
		$cleaned = Submission_Cleaner::clean_value( str_repeat( 'é', 300 ) );

		$this->assertSame( 200, mb_strlen( $cleaned ) );
		$this->assertTrue( mb_check_encoding( $cleaned, 'UTF-8' ) );
	}

	public function test_control_characters_are_removed() {
		$this->assertSame( 'newsmail', Submission_Cleaner::clean_value( "news\0\r\nmail" ) );
	}

	public function test_array_value_becomes_empty_string() {
		$this->assertSame( '', Submission_Cleaner::clean_value( array( '<b>x</b>' ) ) );
		$this->assertSame( '', Submission_Cleaner::clean( array( 'utm_medium' => array( 'a' ) ) )['utm_medium'] );
	}

	public function test_non_string_scalars_are_handled_as_specified() {
		$this->assertSame( '5', Submission_Cleaner::clean_value( 5 ) );
		$this->assertSame( '', Submission_Cleaner::clean_value( null ) );
		$this->assertSame( '', Submission_Cleaner::clean_value( (object) array( 'a' => 1 ) ) );
	}

	public function test_fields_that_are_not_ours_are_identical() {
		$markup = '<b>' . str_repeat( 'x', 5000 ) . '</b>';
		$input  = array(
			'your-message' => $markup,
			'_wpcf7'       => array( 'anything' ),
			'utm_source'   => 'news',
		);

		$cleaned = Submission_Cleaner::clean( $input );

		$this->assertSame( $markup, $cleaned['your-message'] );
		$this->assertSame( array( 'anything' ), $cleaned['_wpcf7'] );
		$this->assertSame( 'news', $cleaned['utm_source'] );
	}

	public function test_key_order_is_unchanged() {
		$input = array(
			'your-name'  => 'Ann',
			'utm_source' => 'news',
			'_wpcf7'     => '1',
			'utm_medium' => 'email',
		);

		$this->assertSame( array_keys( $input ), array_keys( Submission_Cleaner::clean( $input ) ) );
	}

	public function test_max_length_filter_lowers_the_cap() {
		add_filter(
			'perflead_max_length',
			static function () {
				return 50;
			}
		);

		$cleaned = Submission_Cleaner::clean_value( str_repeat( 'a', 300 ) );

		$this->assertSame( 50, mb_strlen( $cleaned ) );
	}

	public function test_added_field_name_is_cleaned() {
		add_filter(
			'perflead_field_names',
			static function ( $names ) {
				return array_merge( $names, array( 'utm_id' ) );
			}
		);

		$cleaned = Submission_Cleaner::clean( array( 'utm_id' => '<i>abc</i>' ) );

		$this->assertSame( 'abc', $cleaned['utm_id'] );
	}

	public function test_cleaning_all_seven_fields_runs_no_query_and_is_under_1ms() {
		global $wpdb;

		$fields = array();
		foreach ( \Performant\LeadSource\Field_Names::BASE as $name ) {
			$fields[ $name ] = str_repeat( 'a', 5000 );
		}

		$queries_before = $wpdb->num_queries;
		Submission_Cleaner::clean( $fields );
		$this->assertSame( $queries_before, $wpdb->num_queries );

		$fastest = PHP_INT_MAX;
		for ( $i = 0; $i < 5; $i++ ) {
			$start = hrtime( true );
			Submission_Cleaner::clean( $fields );
			$fastest = min( $fastest, hrtime( true ) - $start );
		}

		$this->assertLessThan( 1000000, $fastest, 'Cleaning seven 5,000-character fields took 1 ms or more.' );
	}
}
