<?php
/**
 * Covers Field_Names: the eight base names, the perflead_field_names filter and the 200-character cap (SPEC §9).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Field_Names;
use WP_UnitTestCase;

/**
 * Field_Names::names(), tag_names(), max_length() and is_ours().
 */
class Field_Names_Test extends WP_UnitTestCase {

	/**
	 * Remove the filters each test adds.
	 */
	public function tear_down() {
		remove_all_filters( 'perflead_field_names' );
		remove_all_filters( 'perflead_max_length' );
		parent::tear_down();
	}

	public function test_base_names_are_the_eight_in_order() {
		$this->assertSame(
			array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'perflead_referrer', 'perflead_first_page' ),
			Field_Names::BASE
		);
		$this->assertSame( Field_Names::BASE, Field_Names::names() );
	}

	public function test_filter_can_add_a_name_which_comes_last() {
		add_filter(
			'perflead_field_names',
			static function ( $names ) {
				return array_merge( $names, array( 'utm_id' ) );
			}
		);
		$names = Field_Names::names();
		$this->assertCount( 9, $names );
		$this->assertSame( 'utm_id', end( $names ) );
	}

	public function test_tag_names_include_added_names_and_not_the_perflead_names() {
		add_filter(
			'perflead_field_names',
			static function ( $names ) {
				return array_merge( $names, array( 'utm_id' ) );
			}
		);
		$tags = Field_Names::tag_names();
		$this->assertContains( 'utm_id', $tags );
		$this->assertNotContains( 'perflead_referrer', $tags );
		$this->assertNotContains( 'perflead_first_page', $tags );
		$this->assertContains( 'utm_source', $tags );
	}

	/**
	 * Google Ads click id (#97): read from the address like the utm_* tags.
	 */
	public function test_tag_names_include_gclid_and_not_the_perflead_names() {
		$tags = Field_Names::tag_names();
		$this->assertContains( 'gclid', $tags );
		$this->assertNotContains( 'perflead_referrer', $tags );
		$this->assertNotContains( 'perflead_first_page', $tags );
		$this->assertTrue( Field_Names::is_ours( 'gclid' ) );
	}

	public function test_filter_cannot_drop_base_names() {
		add_filter(
			'perflead_field_names',
			static function () {
				return array( 'utm_id' );
			}
		);
		$names = Field_Names::names();
		$this->assertSame( array_merge( Field_Names::BASE, array( 'utm_id' ) ), $names );
	}

	public function test_invalid_added_entries_are_ignored() {
		add_filter(
			'perflead_field_names',
			static function ( $names ) {
				return array_merge(
					$names,
					array( 'UTM-X', '', 42, array( 'utm_id' ), str_repeat( 'a', 65 ), 'utm_ok' )
				);
			}
		);
		$this->assertSame( array_merge( Field_Names::BASE, array( 'utm_ok' ) ), Field_Names::names() );
	}

	public function test_duplicate_added_names_are_listed_once() {
		add_filter(
			'perflead_field_names',
			static function ( $names ) {
				return array_merge( $names, array( 'utm_id', 'utm_id', 'utm_source' ) );
			}
		);
		$names = Field_Names::names();
		$this->assertSame( 1, array_count_values( $names )['utm_id'] );
		$this->assertSame( 1, array_count_values( $names )['utm_source'] );
	}

	public function test_non_array_filter_result_gives_the_base_names() {
		add_filter(
			'perflead_field_names',
			static function () {
				return 'nonsense';
			}
		);
		$this->assertSame( Field_Names::BASE, Field_Names::names() );
	}

	public function test_max_length_defaults_to_200() {
		$this->assertSame( 200, Field_Names::max_length() );
	}

	public function test_max_length_can_be_lowered() {
		add_filter(
			'perflead_max_length',
			static function () {
				return 100;
			}
		);
		$this->assertSame( 100, Field_Names::max_length() );
	}

	public function test_max_length_ignores_values_above_200_or_not_positive_or_not_int() {
		$values = array( 500, 0, -5, 'abc' );
		foreach ( $values as $index => $value ) {
			remove_all_filters( 'perflead_max_length' );
			add_filter(
				'perflead_max_length',
				static function () use ( $value ) {
					return $value;
				}
			);
			$this->assertSame( 200, Field_Names::max_length(), 'rejected value at index ' . $index );
		}
	}

	public function test_is_ours_matches_the_names() {
		$this->assertTrue( Field_Names::is_ours( 'utm_source' ) );
		$this->assertFalse( Field_Names::is_ours( 'foo' ) );
	}
}
