<?php
/**
 * Covers Script_Loader: capture.js only on pages with a form of ours (SPEC §8 F2, §9).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Field_Names;
use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Script_Loader;
use WP_UnitTestCase;

/**
 * Script_Loader::register() and maybe_enqueue().
 */
class Script_Loader_Test extends WP_UnitTestCase {

	/**
	 * Start with nothing recorded or enqueued.
	 */
	public function set_up() {
		parent::set_up();
		Form_Detector::reset();
		wp_dequeue_script( 'perflead-capture' );
		wp_deregister_script( 'perflead-capture' );
	}

	/**
	 * Clean up.
	 */
	public function tear_down() {
		Form_Detector::reset();
		wp_dequeue_script( 'perflead-capture' );
		wp_deregister_script( 'perflead-capture' );
		wp_deregister_script( 'wp-consent-api' );
		parent::tear_down();
	}

	public function test_no_form_of_ours_enqueues_nothing() {
		Script_Loader::maybe_enqueue();
		$this->assertFalse( wp_script_is( 'perflead-capture', 'enqueued' ) );
	}

	public function test_a_form_of_ours_enqueues_once_in_the_footer_without_dependencies() {
		Form_Detector::check( array( 'utm_source' ) );
		Script_Loader::maybe_enqueue();
		Script_Loader::maybe_enqueue();

		$script = wp_scripts()->registered['perflead-capture'];
		$this->assertTrue( wp_script_is( 'perflead-capture', 'enqueued' ) );
		$this->assertSame( 1, $script->extra['group'] );
		$this->assertSame( array(), $script->deps );
		// WordPress 6.8 keeps a `false` placeholder ahead of the first inline script; later versions do not. Count ours only.
		$inline = array_filter( $script->extra['before'] );
		$this->assertCount( 1, $inline );
		$this->assertStringStartsWith( 'window.perflead=', reset( $inline ) );
	}

	public function test_the_consent_dependency_is_added_when_the_consent_api_is_loaded() {
		if ( ! function_exists( 'wp_has_consent' ) ) {
			// phpcs:ignore Generic.PHP.ForbiddenFunctions.Found, Squiz.PHP.Eval.Discouraged -- Test double for a function another plugin defines.
			eval( 'function wp_has_consent() { return true; }' );
		}
		wp_register_script( 'wp-consent-api', 'https://example.test/c.js', array(), '1', true );

		Form_Detector::check( array( 'utm_source' ) );
		Script_Loader::maybe_enqueue();

		$this->assertSame( array( 'wp-consent-api' ), wp_scripts()->registered['perflead-capture']->deps );
	}

	public function test_the_inline_configuration_carries_the_names_tags_and_max() {
		Form_Detector::check( array( 'utm_source' ) );
		Script_Loader::maybe_enqueue();

		$inline = implode( '', wp_scripts()->registered['perflead-capture']->extra['before'] );
		$this->assertStringStartsWith( 'window.perflead=', $inline );
		$config = json_decode( substr( rtrim( $inline, ';' ), strlen( 'window.perflead=' ) ), true );
		$this->assertSame( Field_Names::names(), $config['names'] );
		$this->assertSame( Field_Names::tag_names(), $config['tags'] );
		$this->assertSame( 200, $config['max'] );
	}

	public function test_it_hooks_the_footer_on_the_front_end_only() {
		remove_all_actions( 'wp_footer' );
		set_current_screen( 'edit-post' );
		Script_Loader::register();
		$this->assertFalse( has_action( 'wp_footer', array( Script_Loader::class, 'maybe_enqueue' ) ) );

		set_current_screen( 'front' );
		Script_Loader::register();
		$this->assertSame( 1, has_action( 'wp_footer', array( Script_Loader::class, 'maybe_enqueue' ) ) );
	}
}
