<?php
/**
 * Covers Privacy_Text: the suggested privacy-policy wording (SPEC §7, §9 component 12, §13).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Plugin;
use Performant\LeadSource\Privacy_Text;
use ReflectionProperty;
use WP_Privacy_Policy_Content;
use WP_UnitTestCase;

/**
 * Privacy_Text::register() and add(), and their wiring in Plugin::boot().
 */
class Privacy_Text_Test extends WP_UnitTestCase {

	/**
	 * Whether boot() had run before this test, restored afterwards so other tests see the same state.
	 *
	 * @var bool
	 */
	private bool $was_booted = false;

	/**
	 * Start each test from a front-end request with boot() not yet run.
	 */
	public function set_up() {
		parent::set_up();
		$this->was_booted = (bool) self::booted()->getValue();
		self::booted()->setValue( null, false );
	}

	/**
	 * Leave no admin screen or boot state behind.
	 */
	public function tear_down() {
		unset( $GLOBALS['current_screen'] );
		self::booted()->setValue( null, $this->was_booted );
		parent::tear_down();
	}

	public function test_boot_in_an_admin_request_hooks_add_on_admin_init() {
		set_current_screen( 'dashboard' );
		Plugin::boot();
		$this->assertNotFalse( has_action( 'admin_init', array( Privacy_Text::class, 'add' ) ) );
	}

	public function test_boot_in_a_front_end_request_adds_no_hook() {
		Plugin::boot();
		$this->assertFalse( has_action( 'admin_init', array( Privacy_Text::class, 'add' ) ) );
	}

	public function test_the_text_is_suggested_without_markup_beyond_paragraphs() {
		set_current_screen( 'dashboard' );
		remove_all_actions( 'admin_init' );
		Plugin::boot();
		do_action( 'admin_init' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's hook, fired as admin would.

		$suggested = WP_Privacy_Policy_Content::get_suggested_policy_text();
		$this->assertContains( 'Performant Lead Source', wp_list_pluck( $suggested, 'plugin_name' ) );

		$ours = array_values( wp_list_filter( $suggested, array( 'plugin_name' => 'Performant Lead Source' ) ) );
		$text = $ours[0]['policy_text'];
		$this->assertStringContainsString( 'utm_campaign', $text );
		$this->assertStringContainsString( 'No cookie', $text );
		$this->assertStringNotContainsString( '<script', $text );
	}

	/**
	 * Plugin::$booted, so boot() can run again in a test.
	 */
	private static function booted(): ReflectionProperty {
		$booted = new ReflectionProperty( Plugin::class, 'booted' );
		$booted->setAccessible( true );
		return $booted;
	}
}
