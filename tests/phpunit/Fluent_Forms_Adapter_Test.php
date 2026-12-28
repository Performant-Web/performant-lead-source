<?php
/**
 * The Fluent Forms adapter, on the lab forms (SPEC §8 F2, F3).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use FluentForm\App\Models\Submission;
use FluentForm\App\Services\Form\SubmissionHandlerService;
use Performant\LeadSource\Adapters\Fluent_Forms_Adapter;
use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Plugin;
use WP_UnitTestCase;

/**
 * Covers src/Adapters/Fluent_Forms_Adapter.php.
 */
class Fluent_Forms_Adapter_Test extends WP_UnitTestCase {

	use Privacy_Tools;

	/**
	 * The lab form ids.
	 *
	 * @var array
	 */
	private $lab;

	public function set_up() {
		parent::set_up();
		if ( ! defined( 'FLUENTFORM_VERSION' ) ) {
			$this->markTestSkipped( 'Fluent Forms is not installed' );
		}
		Plugin::boot();
		$this->lab = require dirname( __DIR__ ) . '/fixtures/lead-forms.php';
		Form_Detector::reset();
	}

	public function tear_down() {
		Form_Detector::reset();
		parent::tear_down();
	}

	private function render( $id ) {
		return do_shortcode( '[fluentform id="' . $id . '"]' );
	}

	private function unhook() {
		remove_action( 'fluentform/before_form_render', array( Fluent_Forms_Adapter::class, 'on_render' ) );
		remove_filter( 'fluentform/insert_response_data', array( Fluent_Forms_Adapter::class, 'on_posted_data' ) );
	}

	/**
	 * Same callbacks as Fluent_Forms_Adapter::register(); not register() itself, so PluginLoadsTest still proves boot wires them.
	 */
	private function rehook() {
		add_action( 'fluentform/before_form_render', array( Fluent_Forms_Adapter::class, 'on_render' ) );
		add_filter( 'fluentform/insert_response_data', array( Fluent_Forms_Adapter::class, 'on_posted_data' ) );
	}

	/**
	 * Fluent Forms gives each render a fresh instance id; take it out to compare two renders.
	 *
	 * @param string $html The rendered form.
	 * @return string
	 */
	private function strip_unit( $html ) {
		return preg_replace( '/(ff_form_instance_|ff_)(\d+)_\d+/', '$1$2_N', $html );
	}

	public function test_the_all_fields_form_is_detected_and_its_html_is_unchanged() {
		$this->render( $this->lab['fluent_all'] ); // Fluent Forms numbers its instances from the second render on.
		Form_Detector::reset();
		$with = $this->render( $this->lab['fluent_all'] );
		$this->assertTrue( Form_Detector::found() );

		$this->unhook();
		$without = $this->render( $this->lab['fluent_all'] );
		$this->rehook();

		$this->assertNotSame( '', $with );
		$this->assertSame( $this->strip_unit( $without ), $this->strip_unit( $with ) );
	}

	public function test_the_none_of_ours_form_is_not_detected() {
		$this->render( $this->lab['fluent_none'] );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_a_text_field_named_like_ours_is_not_detected() {
		$id = perflead_lab_fluent_form(
			'Lab Fluent form (text utm_source)',
			array( perflead_lab_fluent_field( 'input_text', 'utm_source', 'Source', 'inputText', 'text' ) )
		);
		$this->render( $id );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_posted_data_that_is_not_an_array_comes_back_as_it_came() {
		$this->assertSame( 'x', Fluent_Forms_Adapter::on_posted_data( 'x' ) );
		$this->assertNull( Fluent_Forms_Adapter::on_posted_data( null ) );
	}

	/**
	 * Submits the all-fields form through Fluent Forms' own handler.
	 *
	 * @return array The newest entry's response, and the queries the submission ran.
	 */
	private function submit() {
		$queries = get_num_queries();
		( new SubmissionHandlerService() )->handleSubmission(
			array(
				'name'       => 'A',
				'email'      => 'a@example.com',
				'message'    => '<b>hello</b>',
				'utm_source' => str_repeat( 'a', 5000 ) . '<b>x</b>',
			),
			$this->lab['fluent_all']
		);
		$used  = get_num_queries() - $queries;
		$entry = Submission::where( 'form_id', $this->lab['fluent_all'] )->orderBy( 'id', 'DESC' )->first();
		return array( json_decode( $entry->response, true ), $used );
	}

	public function test_a_forged_submission_is_capped_and_other_fields_are_untouched() {
		list( $saved ) = $this->submit();
		$this->assertLessThanOrEqual( 200, mb_strlen( $saved['utm_source'] ) );
		$this->assertStringNotContainsString( '<', $saved['utm_source'] );

		// Fluent Forms sanitizes the message itself; ours must leave it exactly as it comes out without our hooks.
		$this->unhook();
		list( $plain ) = $this->submit();
		$this->rehook();
		$this->assertSame( $plain['message'], $saved['message'] );
	}

	public function test_the_submission_adds_no_query_of_ours() {
		$this->submit(); // Warm the caches.
		list( , $on ) = $this->submit();
		$this->unhook();
		list( , $off ) = $this->submit();
		$this->rehook();
		$this->assertSame( $off, $on );
	}

	/**
	 * SPEC §15 item 8: Fluent Forms keeps the entry, with our values, but registers no exporter or eraser,
	 * so WordPress's Export and Erase Personal Data tools neither include nor remove them.
	 */
	public function test_the_entry_keeps_our_values_and_the_privacy_tools_do_not_reach_them() {
		$this->assertFalse( self::plugin_has_privacy_tools( 'fluentform' ) );

		list( $saved ) = $this->submit();
		$ours          = $saved['utm_source'];
		$this->assertNotSame( '', $ours );
		$this->assertStringNotContainsString( $ours, self::exported( 'a@example.com' ) );

		self::erase( 'a@example.com' );
		$entry = Submission::where( 'form_id', $this->lab['fluent_all'] )->orderBy( 'id', 'DESC' )->first();
		$this->assertSame( $ours, json_decode( $entry->response, true )['utm_source'] );
	}
}
