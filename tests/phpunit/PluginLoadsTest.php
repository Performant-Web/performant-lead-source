<?php
/**
 * Smoke test: the plugin bootstraps inside WordPress.
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\Contact_Form_7_Adapter;
use Performant\LeadSource\Adapters\Fluent_Forms_Adapter;
use Performant\LeadSource\Adapters\WPForms_Adapter;
use Performant\LeadSource\Plugin;
use WP_REST_Request;
use WP_UnitTestCase;
use WPCF7_Submission;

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

	/**
	 * The bootstrap's plugins_loaded already ran Plugin::boot(); this must not call it again.
	 */
	public function test_contact_form_7_filters_are_ours_after_boot() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
		$this->assertNotFalse( has_filter( 'wpcf7_form_elements', array( Contact_Form_7_Adapter::class, 'on_render' ) ) );
		$this->assertNotFalse( has_filter( 'wpcf7_posted_data', array( Contact_Form_7_Adapter::class, 'on_posted_data' ) ) );
	}

	public function test_fluent_forms_hooks_are_ours_after_boot() {
		if ( ! defined( 'FLUENTFORM_VERSION' ) ) {
			$this->markTestSkipped( 'Fluent Forms is not installed' );
		}
		$this->assertNotFalse( has_action( 'fluentform/before_form_render', array( Fluent_Forms_Adapter::class, 'on_render' ) ) );
		$this->assertNotFalse( has_filter( 'fluentform/insert_response_data', array( Fluent_Forms_Adapter::class, 'on_posted_data' ) ) );
	}

	public function test_wpforms_filter_is_ours_after_boot() {
		if ( ! defined( 'WPFORMS_VERSION' ) ) {
			$this->markTestSkipped( 'WPForms is not installed' );
		}
		$this->assertNotFalse( has_filter( 'wpforms_frontend_form_data', array( WPForms_Adapter::class, 'on_form_data' ) ) );
	}

	/**
	 * Without WPForms loaded the adapter is not supported, so boot adds no filter. With it loaded,
	 * the inverse is checked: is_supported() is what boot gates on.
	 */
	public function test_wpforms_support_follows_its_constant() {
		$this->assertSame( defined( 'WPFORMS_VERSION' ) && function_exists( 'wpforms' ), WPForms_Adapter::is_supported() );
		if ( ! defined( 'WPFORMS_VERSION' ) ) {
			$this->assertFalse( has_filter( 'wpforms_frontend_form_data', array( WPForms_Adapter::class, 'on_form_data' ) ) );
		}
	}

	public function test_the_fluent_form_is_unchanged_after_render_and_submit() {
		if ( ! defined( 'FLUENTFORM_VERSION' ) ) {
			$this->markTestSkipped( 'Fluent Forms is not installed' );
		}
		$lab    = require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
		$before = \FluentForm\App\Models\Form::find( $lab['fluent_all'] )->form_fields;

		do_shortcode( '[fluentform id="' . $lab['fluent_all'] . '"]' );
		( new \FluentForm\App\Services\Form\SubmissionHandlerService() )->handleSubmission(
			array(
				'name'       => 'A',
				'email'      => 'a@example.com',
				'utm_source' => 'news',
			),
			$lab['fluent_all']
		);

		$this->assertSame( $before, \FluentForm\App\Models\Form::find( $lab['fluent_all'] )->form_fields );
	}

	public function test_the_stored_form_is_unchanged_after_render_and_submit() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
		add_filter( 'filesystem_method', static fn() => 'direct' );
		$lab    = require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
		$before = array( get_post( $lab['all'] )->post_content, get_post_meta( $lab['all'], '_form', true ) );

		do_shortcode( '[contact-form-7 id="' . $lab['all'] . '"]' );
		$response = $this->submit_all_fields( $lab['all'] );

		$this->assertContains( $response->get_data()['status'], array( 'mail_sent', 'mail_failed' ) );
		$this->assertSame( $before, array( get_post( $lab['all'] )->post_content, get_post_meta( $lab['all'], '_form', true ) ) );
	}

	/**
	 * Submits the lab form through Contact Form 7's feedback route, as a visitor would.
	 *
	 * @param int $id The form id.
	 * @return \WP_REST_Response
	 */
	private function submit_all_fields( $id ) {
		$request = new WP_REST_Request( 'POST', '/contact-form-7/v1/contact-forms/' . $id . '/feedback' );
		$request->set_header( 'Content-Type', 'multipart/form-data; boundary=x' );
		$body  = array(
			'_wpcf7_unit_tag' => 'wpcf7-f' . $id . '-p1-o1',
			'your-name'       => 'A',
			'your-email'      => 'a@example.com',
			'utm_source'      => 'news',
		);
		$_POST = $body; // phpcs:ignore WordPress.Security.NonceVerification -- Contact Form 7 reads the superglobal.
		$request->set_body_params( $body );

		// Contact Form 7 marks a submission without a User-Agent as spam; a browser always sends one.
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (PHPUnit)';

		// Contact Form 7 keeps one submission per request; start each one fresh.
		$instance = new \ReflectionProperty( WPCF7_Submission::class, 'instance' );
		$instance->setAccessible( true );
		$instance->setValue( null, null );
		$response = rest_do_request( $request );

		unset( $_SERVER['HTTP_USER_AGENT'] );
		$_POST = array();
		return $response;
	}
}
