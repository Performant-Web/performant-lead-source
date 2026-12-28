<?php
/**
 * The Contact Form 7 adapter, on the lab forms (SPEC §8 F2, F3).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\Contact_Form_7_Adapter;
use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Plugin;
use WP_REST_Request;
use WP_UnitTestCase;
use WPCF7_ContactForm;
use WPCF7_Submission;

/**
 * Covers src/Adapters/Contact_Form_7_Adapter.php.
 */
class Contact_Form_7_Adapter_Test extends WP_UnitTestCase {

	use Privacy_Tools;

	/**
	 * The lab form ids.
	 *
	 * @var array
	 */
	private $lab;

	public function set_up() {
		parent::set_up();
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
		Plugin::boot();
		// Contact Form 7 writes uploads through WP_Filesystem; the test image's files may not be owned by the web user.
		add_filter( 'filesystem_method', static fn() => 'direct' );
		$this->lab = require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
		Form_Detector::reset();
	}

	public function tear_down() {
		$_POST = array();
		Form_Detector::reset();
		parent::tear_down();
	}

	private function render( $id ) {
		return do_shortcode( '[contact-form-7 id="' . $id . '"]' );
	}

	private function unhook() {
		remove_filter( 'wpcf7_form_elements', array( Contact_Form_7_Adapter::class, 'on_render' ) );
		remove_filter( 'wpcf7_posted_data', array( Contact_Form_7_Adapter::class, 'on_posted_data' ) );
	}

	/**
	 * Puts the adapter's filters back after unhook(), with the same callbacks Contact_Form_7_Adapter::register() adds.
	 * Not register() itself: the boot test checks that Plugin::boot() wires them, so the tests must not do it for it.
	 */
	private function rehook() {
		add_filter( 'wpcf7_form_elements', array( Contact_Form_7_Adapter::class, 'on_render' ) );
		add_filter( 'wpcf7_posted_data', array( Contact_Form_7_Adapter::class, 'on_posted_data' ) );
	}

	public function test_the_all_fields_form_is_detected_and_its_html_is_unchanged() {
		$with = $this->render( $this->lab['all'] );
		$this->assertTrue( Form_Detector::found() );

		$this->unhook();
		$without = $this->render( $this->lab['all'] );
		$this->rehook();

		$this->assertSame( $this->strip_unit( $without ), $this->strip_unit( $with ) );
	}

	private function strip_unit( $html ) {
		return preg_replace( '/wpcf7-f\d+-[a-z]\d+(-o\d+)?/', 'UNIT', $html );
	}

	public function test_the_none_of_ours_form_is_not_detected() {
		$this->render( $this->lab['none'] );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_a_text_field_named_like_ours_is_not_detected() {
		$id = perflead_lab_form( 'Lab form (text utm_source)', "[text utm_source]\n[submit \"Send\"]" );
		$this->render( $id );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_posted_data_that_is_not_an_array_comes_back_as_it_came() {
		$this->assertSame( 'x', Contact_Form_7_Adapter::on_posted_data( 'x' ) );
		$this->assertNull( Contact_Form_7_Adapter::on_posted_data( null ) );
	}

	private function submit() {
		$request = new WP_REST_Request( 'POST', '/contact-form-7/v1/contact-forms/' . $this->lab['all'] . '/feedback' );
		$request->set_header( 'Content-Type', 'multipart/form-data; boundary=x' );
		$body  = array(
			'_wpcf7_unit_tag' => 'wpcf7-f' . $this->lab['all'] . '-p1-o1',
			'your-name'       => 'A',
			'your-email'      => 'a@example.com',
			'your-message'    => '<b>hello</b>',
			'utm_source'      => str_repeat( 'a', 5000 ) . '<b>x</b>',
		);
		$_POST = $body; // phpcs:ignore WordPress.Security.NonceVerification -- Contact Form 7 reads the superglobal.
		$request->set_body_params( $body );

		// Contact Form 7 keeps one submission per request; start each one fresh.
		$instance = new \ReflectionProperty( WPCF7_Submission::class, 'instance' );
		$instance->setAccessible( true );
		$instance->setValue( null, null );
		$queries = get_num_queries();
		rest_do_request( $request );
		$posted = WPCF7_Submission::get_instance()->get_posted_data();
		return array( $posted, get_num_queries() - $queries );
	}

	public function test_a_forged_submission_is_capped_and_other_fields_are_untouched() {
		list( $posted ) = $this->submit();
		$this->assertLessThanOrEqual( 200, mb_strlen( $posted['utm_source'] ) );
		$this->assertStringNotContainsString( '<', $posted['utm_source'] );
		$this->assertSame( '<b>hello</b>', $posted['your-message'] );
	}

	public function test_the_submission_adds_no_query_of_ours() {
		$this->submit(); // Warm the caches, so the first run is not charged for them.
		list( , $on ) = $this->submit();
		$this->unhook();
		list( , $off ) = $this->submit();
		$this->rehook();
		$this->assertSame( $off, $on );
	}

	/**
	 * SPEC §15 item 8: Contact Form 7 keeps no entry and registers no exporter or eraser,
	 * so our values are in nothing the site stores and nothing WordPress's privacy tools export.
	 */
	public function test_no_entry_is_kept_and_the_privacy_tools_do_not_reach_our_values() {
		global $wpdb;
		$this->assertFalse( self::plugin_has_privacy_tools( 'contact-form-7' ) );

		list( $posted ) = $this->submit();
		$ours           = $posted['utm_source'];
		$this->assertNotSame( '', $ours );
		$this->assertStringNotContainsString( $ours, self::exported( 'a@example.com' ) );

		$like = '%' . $wpdb->esc_like( $ours ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A test looking for the value anywhere the site could keep it.
		$kept = (int) $wpdb->get_var( $wpdb->prepare( "SELECT (SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE %s) + (SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value LIKE %s) + (SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s)", $like, $like, $like ) );
		$this->assertSame( 0, $kept );
	}
}
