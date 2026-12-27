<?php
/**
 * The lab forms fixture: Contact Form 7, Fluent Forms and WPForms forms and pages for later tests.
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use FluentForm\App\Models\Form as Fluent_Form;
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

	/**
	 * The hidden fields' names of a Fluent Forms form, from its stored field definitions, in form order.
	 *
	 * @param int $form_id Fluent Forms form id.
	 */
	private function fluent_hidden_names( $form_id ) {
		$fields = json_decode( Fluent_Form::find( $form_id )->form_fields, true );
		$names  = array();
		foreach ( $fields['fields'] as $field ) {
			if ( 'input_hidden' === $field['element'] ) {
				$names[] = $field['attributes']['name'];
			}
		}
		return $names;
	}

	/**
	 * The "CSS Classes" of a WPForms form's fields, in field-id order.
	 *
	 * @param int $form_id WPForms form id.
	 */
	private function wpforms_css( $form_id ) {
		$fields = wpforms()->obj( 'form' )->get( $form_id, array( 'content_only' => true ) )['fields'];
		ksort( $fields );
		return array_values( wp_list_pluck( $fields, 'css' ) );
	}

	/** WPForms defines WPFORMS_VERSION in wpforms.php. */
	private function needs_wpforms() {
		if ( ! defined( 'WPFORMS_VERSION' ) ) {
			$this->markTestSkipped( 'WPForms is not installed' );
		}
	}

	private function needs_cf7() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
	}

	/** Fluent Forms defines FLUENTFORM_VERSION in fluentform.php. */
	private function needs_fluent_forms() {
		if ( ! defined( 'FLUENTFORM_VERSION' ) ) {
			$this->markTestSkipped( 'Fluent Forms is not installed' );
		}
	}

	public function test_the_fixture_returns_the_forms_and_pages() {
		$this->needs_cf7();
		$lab = $this->run_fixture();
		$this->assertGreaterThan( 0, $lab['all'] );
		$this->assertGreaterThan( 0, $lab['none'] );
		$this->assertSame( array( 'lab-form', 'lab-form-2', 'lab-no-fields', 'lab-plain' ), array_slice( array_keys( $lab['pages'] ), 0, 4 ) );
		foreach ( $lab['pages'] as $id ) {
			$this->assertGreaterThan( 0, $id );
		}
	}

	public function test_the_forms_carry_the_expected_hidden_fields() {
		$this->needs_cf7();
		$lab = $this->run_fixture();
		$this->assertSame(
			array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'perflead_referrer', 'perflead_first_page' ),
			$this->hidden_names( $lab['all'] )
		);
		$this->assertSame( array( 'other_field' ), $this->hidden_names( $lab['none'] ) );
	}

	public function test_a_second_run_creates_nothing() {
		$this->needs_cf7();
		$first  = $this->run_fixture();
		$forms  = wp_count_posts( 'wpcf7_contact_form' )->publish;
		$pages  = wp_count_posts( 'page' )->publish;
		$second = $this->run_fixture();
		$this->assertSame( $first, $second );
		$this->assertEquals( $forms, wp_count_posts( 'wpcf7_contact_form' )->publish );
		$this->assertEquals( $pages, wp_count_posts( 'page' )->publish );
	}

	public function test_fluent_forms_is_loaded() {
		$this->needs_fluent_forms();
		$this->assertTrue( class_exists( Fluent_Form::class ) );
		$this->assertTrue( shortcode_exists( 'fluentform' ) );
	}

	public function test_the_fixture_returns_the_fluent_forms_and_pages() {
		$this->needs_fluent_forms();
		$lab = $this->run_fixture();
		$this->assertGreaterThan( 0, $lab['fluent_all'] );
		$this->assertGreaterThan( 0, $lab['fluent_none'] );
		$this->assertGreaterThan( 0, $lab['pages']['lab-fluent'] );
		$this->assertGreaterThan( 0, $lab['pages']['lab-fluent-no-fields'] );
		$this->assertStringContainsString( '[fluentform id="' . $lab['fluent_all'] . '"]', get_post( $lab['pages']['lab-fluent'] )->post_content );
		$this->assertStringContainsString( '[fluentform id="' . $lab['fluent_none'] . '"]', get_post( $lab['pages']['lab-fluent-no-fields'] )->post_content );
	}

	public function test_the_fluent_forms_carry_the_expected_hidden_fields() {
		$this->needs_fluent_forms();
		$lab = $this->run_fixture();
		$this->assertSame(
			array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'perflead_referrer', 'perflead_first_page' ),
			$this->fluent_hidden_names( $lab['fluent_all'] )
		);
		$this->assertSame( array( 'other_field' ), $this->fluent_hidden_names( $lab['fluent_none'] ) );
	}

	public function test_the_fluent_all_fields_form_notifies_the_admin() {
		$this->needs_fluent_forms();
		$lab          = $this->run_fixture();
		$notification = Fluent_Form::getFormMeta( 'notifications', $lab['fluent_all'] );
		$this->assertTrue( $notification['enabled'] );
		$this->assertSame( get_option( 'admin_email' ), $notification['sendTo']['email'] );
		$this->assertSame( '{all_data}', $notification['message'] );
	}

	public function test_a_second_fluent_run_creates_nothing() {
		$this->needs_fluent_forms();
		$first  = $this->run_fixture();
		$forms  = Fluent_Form::count();
		$pages  = wp_count_posts( 'page' )->publish;
		$second = $this->run_fixture();
		$this->assertSame( $first, $second );
		$this->assertSame( $forms, Fluent_Form::count() );
		$this->assertEquals( $pages, wp_count_posts( 'page' )->publish );
	}

	public function test_wpforms_is_loaded() {
		$this->needs_wpforms();
		$this->assertTrue( function_exists( 'wpforms' ) );
		$this->assertTrue( shortcode_exists( 'wpforms' ) );
	}

	public function test_the_fixture_returns_the_wpforms_forms_and_pages() {
		$this->needs_wpforms();
		$lab = $this->run_fixture();
		$this->assertGreaterThan( 0, $lab['wpforms_all'] );
		$this->assertGreaterThan( 0, $lab['wpforms_none'] );
		$this->assertGreaterThan( 0, $lab['pages']['lab-wpforms'] );
		$this->assertGreaterThan( 0, $lab['pages']['lab-wpforms-no-fields'] );
		$this->assertStringContainsString( '[wpforms id="' . $lab['wpforms_all'] . '"]', get_post( $lab['pages']['lab-wpforms'] )->post_content );
		$this->assertStringContainsString( '[wpforms id="' . $lab['wpforms_none'] . '"]', get_post( $lab['pages']['lab-wpforms-no-fields'] )->post_content );
	}

	public function test_the_wpforms_forms_carry_the_expected_classes() {
		$this->needs_wpforms();
		$lab = $this->run_fixture();
		$this->assertSame(
			array( '', '', '', 'perflead-utm_source', 'perflead-utm_medium', 'perflead-utm_campaign', 'perflead-utm_term', 'perflead-utm_content', 'perflead-perflead_referrer', 'perflead-perflead_first_page', 'perflead-utm_term', 'perflead-foo' ),
			$this->wpforms_css( $lab['wpforms_all'] )
		);
		$this->assertSame( array( '', '', 'other-class' ), $this->wpforms_css( $lab['wpforms_none'] ) );
		$fields = wpforms()->obj( 'form' )->get( $lab['wpforms_all'], array( 'content_only' => true ) )['fields'];
		$this->assertSame( array( 'name', 'email', 'textarea', 'text', 'text', 'text', 'text', 'text', 'text', 'text', 'checkbox', 'text' ), array_values( wp_list_pluck( $fields, 'type' ) ) );
	}

	public function test_the_wpforms_all_fields_form_notifies_the_admin() {
		$this->needs_wpforms();
		$lab      = $this->run_fixture();
		$settings = wpforms()->obj( 'form' )->get( $lab['wpforms_all'], array( 'content_only' => true ) )['settings'];
		$this->assertSame( '1', $settings['notification_enable'] );
		$this->assertSame( '{admin_email}', $settings['notifications'][1]['email'] );
		$this->assertSame( '{all_fields}', $settings['notifications'][1]['message'] );
	}

	public function test_a_second_wpforms_run_creates_nothing() {
		$this->needs_wpforms();
		$first  = $this->run_fixture();
		$forms  = wp_count_posts( 'wpforms' )->publish;
		$pages  = wp_count_posts( 'page' )->publish;
		$second = $this->run_fixture();
		$this->assertSame( $first, $second );
		$this->assertEquals( $forms, wp_count_posts( 'wpforms' )->publish );
		$this->assertEquals( $pages, wp_count_posts( 'page' )->publish );
	}
}
