<?php
/**
 * Covers Submission_Cleaner: caps and strips our fields in posted data (SPEC §8 F3, §9, §10; Must never 7).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\WPForms_Adapter;
use Performant\LeadSource\Plugin;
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

	public function test_forged_gclid_is_capped_and_stripped_of_markup() {
		$value = '<script>x</script><b>y</b>' . str_repeat( 'a', 5000 );

		$cleaned = Submission_Cleaner::clean( array( 'gclid' => $value ) )['gclid'];

		$this->assertStringNotContainsString( '<', $cleaned );
		$this->assertStringNotContainsString( '>', $cleaned );
		$this->assertSame( 200, mb_strlen( $cleaned ) );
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

	public function test_cleaning_all_base_fields_runs_no_query_and_is_under_1ms() {
		global $wpdb;

		$this->assertContains( 'gclid', \Performant\LeadSource\Field_Names::BASE );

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

		$this->assertLessThan( 1000000, $fastest, 'Cleaning every base field at 5,000 characters took 1 ms or more.' );
	}

	/**
	 * Submits the WPForms all-fields lab form through WPForms' own processing.
	 *
	 * Lite stores no entries: what it would save is read from `wpforms_process_entry_save`, and what the
	 * notification is built from from `wpforms_entry_email_data`; both get the fields after `wpforms_process_filter`.
	 *
	 * @param int $form_id The lab form id.
	 * @return array The saved fields, the emailed fields, and the queries the submission ran.
	 */
	private function wpforms_submit( $form_id ) {
		$saved   = null;
		$emailed = null;
		$save    = static function ( $fields ) use ( &$saved ) {
			$saved = $fields;
		};
		$email   = static function ( $fields ) use ( &$emailed ) {
			$emailed = $fields;
			return $fields;
		};
		// A test has no AJAX request or browser token: take WPForms' anti-spam out of the way, nothing else.
		$no_ajax = static function ( $form_data ) {
			$form_data['settings']['ajax_submit'] = '0';
			unset( $form_data['settings']['antispam'], $form_data['settings']['antispam_v3'] );
			return $form_data;
		};
		add_action( 'wpforms_process_entry_save', $save, PHP_INT_MAX );
		add_filter( 'wpforms_entry_email_data', $email, PHP_INT_MAX );
		add_filter( 'wpforms_process_before_form_data', $no_ajax );
		add_filter( 'wpforms_process_bypass_captcha', '__return_true' );
		add_filter( 'wpforms_process_anti_spam_honeypot_bypass', '__return_true' );

		$values = array(
			0  => 'Ann',
			1  => 'ann@example.com',
			2  => '<b>hello</b>',
			3  => str_repeat( 'a', 5000 ) . '<b>x</b>',
			11 => '<b>' . str_repeat( 'f', 300 ) . '</b>',
		);

		$queries = get_num_queries();
		$process = wpforms()->obj( 'process' );
		$process->process(
			array(
				'id'     => $form_id,
				'fields' => $values,
			)
		);
		$used = get_num_queries() - $queries;

		remove_action( 'wpforms_process_entry_save', $save, PHP_INT_MAX );
		remove_filter( 'wpforms_entry_email_data', $email, PHP_INT_MAX );
		remove_filter( 'wpforms_process_before_form_data', $no_ajax );
		remove_filter( 'wpforms_process_bypass_captcha', '__return_true' );
		remove_filter( 'wpforms_process_anti_spam_honeypot_bypass', '__return_true' );

		$this->assertSame( array(), $process->errors, 'WPForms rejected the submission' );
		return array( $saved, $emailed, $used );
	}

	/**
	 * Boots the plugin and returns the WPForms all-fields lab form id, or skips without WPForms.
	 *
	 * @return int
	 */
	private function wpforms_form() {
		if ( ! defined( 'WPFORMS_VERSION' ) ) {
			$this->markTestSkipped( 'WPForms is not installed' );
		}
		Plugin::boot();
		$lab = require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
		return $lab['wpforms_all'];
	}

	public function test_a_forged_wpforms_submission_is_capped_in_the_entry_and_the_email() {
		$form_id = $this->wpforms_form();

		list( $saved, $emailed ) = $this->wpforms_submit( $form_id );

		remove_filter( 'wpforms_process_filter', array( WPForms_Adapter::class, 'on_process' ), 10 );
		list( $plain ) = $this->wpforms_submit( $form_id );
		add_filter( 'wpforms_process_filter', array( WPForms_Adapter::class, 'on_process' ), 10, 3 );

		$places = array(
			'entry' => $saved,
			'email' => $emailed,
		);
		foreach ( $places as $where => $fields ) {
			$this->assertIsArray( $fields, "WPForms did not reach the $where" );
			$this->assertLessThanOrEqual( 200, mb_strlen( $fields[3]['value'] ), "utm_source in the $where" );
			$this->assertStringNotContainsString( '<', $fields[3]['value'], "utm_source in the $where" );
			// WPForms formats message and perflead-foo itself; ours must leave them as they come out without our hook.
			$this->assertSame( $plain[2], $fields[2], "message in the $where" );
			$this->assertSame( $plain[11], $fields[11], "perflead-foo in the $where" );
		}

		$this->assertNotFalse( has_filter( 'wpforms_process_filter', array( WPForms_Adapter::class, 'on_process' ) ), 'Plugin::boot() did not add the WPForms process filter' );
	}

	public function test_a_wpforms_submission_adds_no_query_of_ours() {
		$form_id = $this->wpforms_form();
		$this->wpforms_submit( $form_id ); // Warm the caches.
		list( , , $on ) = $this->wpforms_submit( $form_id );

		remove_filter( 'wpforms_process_filter', array( WPForms_Adapter::class, 'on_process' ), 10 );
		list( , , $off ) = $this->wpforms_submit( $form_id );
		add_filter( 'wpforms_process_filter', array( WPForms_Adapter::class, 'on_process' ), 10, 3 );

		$this->assertSame( $off, $on );
	}
}
