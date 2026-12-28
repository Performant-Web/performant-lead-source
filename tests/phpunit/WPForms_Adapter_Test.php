<?php
/**
 * The WPForms adapter, on the lab forms (SPEC §8 F6).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\WPForms_Adapter;
use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Plugin;
use WP_UnitTestCase;

/**
 * Covers src/Adapters/WPForms_Adapter.php.
 */
class WPForms_Adapter_Test extends WP_UnitTestCase {

	use Privacy_Tools;

	/**
	 * The lab form ids.
	 *
	 * @var array
	 */
	private $lab;

	public function set_up() {
		parent::set_up();
		if ( ! defined( 'WPFORMS_VERSION' ) ) {
			$this->markTestSkipped( 'WPForms is not installed' );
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
		return do_shortcode( '[wpforms id="' . $id . '"]' );
	}

	/**
	 * A text field with the given class, in the shape WPForms renders from.
	 *
	 * @param string $type The field type.
	 * @param string $css  The field's css setting.
	 * @return array
	 */
	private function form_data( $type, $css ) {
		return array(
			'id'     => 1,
			'fields' => array(
				array(
					'id'   => '0',
					'type' => $type,
					'css'  => $css,
				),
			),
		);
	}

	public function test_the_all_fields_form_is_detected_and_its_html_is_unchanged() {
		$this->assertNotFalse( has_filter( 'wpforms_frontend_form_data', array( WPForms_Adapter::class, 'on_form_data' ) ), 'Plugin::boot() did not add the WPForms filter' );

		$with = $this->render( $this->lab['wpforms_all'] );
		$this->assertTrue( Form_Detector::found() );

		remove_filter( 'wpforms_frontend_form_data', array( WPForms_Adapter::class, 'on_form_data' ) );
		$without = $this->render( $this->lab['wpforms_all'] );
		// Same callback as register(); not register() itself, so PluginLoadsTest still proves boot wires it.
		add_filter( 'wpforms_frontend_form_data', array( WPForms_Adapter::class, 'on_form_data' ) );

		$this->assertStringContainsString( 'perflead-utm_source', $with );
		$this->assertSame( $without, $with );
	}

	public function test_the_none_of_ours_form_is_not_detected() {
		$this->assertNotSame( '', $this->render( $this->lab['wpforms_none'] ) );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_our_class_on_a_checkbox_is_not_detected() {
		$data = $this->form_data( 'checkbox', 'perflead-utm_term' );
		$this->assertSame( $data, WPForms_Adapter::on_form_data( $data ) );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_a_class_that_names_no_field_of_ours_is_not_detected() {
		WPForms_Adapter::on_form_data( $this->form_data( 'text', 'perflead-foo' ) );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_our_class_among_others_on_a_text_field_is_detected() {
		$data = $this->form_data( 'text', "  wpforms-one-half\tperflead-utm_medium  " );
		$this->assertSame( $data, WPForms_Adapter::on_form_data( $data ) );
		$this->assertTrue( Form_Detector::found() );
	}

	public function test_form_data_without_a_field_list_comes_back_as_it_came() {
		$this->assertSame( array( 'fields' => 'x' ), WPForms_Adapter::on_form_data( array( 'fields' => 'x' ) ) );
		$this->assertSame( array( 'id' => 1 ), WPForms_Adapter::on_form_data( array( 'id' => 1 ) ) );
		$this->assertSame( 'x', WPForms_Adapter::on_form_data( 'x' ) );
		$this->assertNull( WPForms_Adapter::on_form_data( null ) );
		$this->assertFalse( Form_Detector::found() );
	}

	public function test_a_malformed_field_list_on_submit_comes_back_as_it_came() {
		$log    = WP_CONTENT_DIR . '/debug.log';
		$before = file_exists( $log ) ? filesize( $log ) : 0;
		$ours   = $this->form_data( 'text', 'perflead-utm_source' );
		$long   = array(
			'0' => array(
				'id'    => '0',
				'type'  => 'text',
				'value' => str_repeat( 'a', 300 ),
			),
		);

		$this->assertSame( 'x', WPForms_Adapter::on_process( 'x', array(), $ours ) );
		$this->assertSame( $long, WPForms_Adapter::on_process( $long, array(), array( 'id' => 1 ) ) );
		$this->assertSame( $long, WPForms_Adapter::on_process( $long, array(), array( 'fields' => 'x' ) ) );
		$this->assertSame( $long, WPForms_Adapter::on_process( $long, array(), null ) );
		$this->assertSame( array( '0' => 'x' ), WPForms_Adapter::on_process( array( '0' => 'x' ), array(), $ours ) );

		clearstatcache();
		$this->assertSame( $before, file_exists( $log ) ? filesize( $log ) : 0, 'on_process() wrote to debug.log' );
	}

	public function test_our_text_field_is_cleaned_on_submit_and_a_checkbox_is_not() {
		$value = '<b>' . str_repeat( 'a', 300 ) . '</b>';
		$field = array(
			'0' => array(
				'id'    => '0',
				'type'  => 'text',
				'value' => $value,
			),
		);

		$cleaned = WPForms_Adapter::on_process( $field, array(), $this->form_data( 'text', 'wpforms-one-half perflead-utm_source' ) );
		$this->assertSame( str_repeat( 'a', 200 ), $cleaned['0']['value'] );
		$this->assertSame( array( 'id', 'type', 'value' ), array_keys( $cleaned['0'] ) );

		$this->assertSame( $field, WPForms_Adapter::on_process( $field, array(), $this->form_data( 'checkbox', 'perflead-utm_source' ) ) );
		$this->assertSame( $field, WPForms_Adapter::on_process( $field, array(), $this->form_data( 'text', 'perflead-foo' ) ) );
	}

	/**
	 * SPEC §15 item 8: WPForms Lite registers no exporter or eraser (and keeps no entry: the source citation there).
	 */
	public function test_wpforms_registers_no_privacy_exporter_or_eraser() {
		$this->assertFalse( self::plugin_has_privacy_tools( 'wpforms-lite' ) );
	}

	/**
	 * The helper above finds a tool whose callback is in the plugin's folder, so its "no" means no.
	 */
	public function test_the_privacy_tools_helper_finds_a_tool_from_the_plugin() {
		$add = static function ( $exporters ) {
			$exporters['perflead-control'] = array(
				'exporter_friendly_name' => 'Control',
				'callback'               => 'wpforms',
			);
			return $exporters;
		};
		add_filter( 'wp_privacy_personal_data_exporters', $add ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.
		$this->assertTrue( self::plugin_has_privacy_tools( 'wpforms-lite' ) );
		remove_filter( 'wp_privacy_personal_data_exporters', $add ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.
	}
}
