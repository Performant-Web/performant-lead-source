<?php
/**
 * Covers Privacy_Text: the suggested privacy-policy wording (SPEC §7, §9 component 12, §13).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Tests;

use Performant\LeadSource\Adapters\Contact_Form_7_Adapter;
use Performant\LeadSource\Adapters\Fluent_Forms_Adapter;
use Performant\LeadSource\Adapters\WPForms_Adapter;
use Performant\LeadSource\Field_Names;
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
		$text = self::suggested();
		$this->assertStringContainsString( 'utm_campaign', $text );
		$this->assertStringContainsString( 'No cookie', $text );
		$this->assertStringNotContainsString( '<script', $text );
	}

	/**
	 * Every tag read from the arrival address is named in the text, so adding or renaming one fails here until the wording follows.
	 * The two perflead_* names are not address tags; the text describes them by what they hold (next test).
	 */
	public function test_the_text_names_every_tag_the_plugin_reads_from_the_address() {
		$text = self::suggested();
		foreach ( Field_Names::tag_names() as $name ) {
			$this->assertStringContainsString( $name, $text, "The privacy text does not name {$name}." );
		}
	}

	/**
	 * The referrer is recorded as an address without its page, and the first page as a path (SPEC §7).
	 */
	public function test_the_text_says_the_referrer_is_an_address_only_and_the_first_page_is_a_path() {
		$text = self::suggested();
		$this->assertStringContainsString( 'the name of the website that linked to this site (its address only, without the page)', $text );
		$this->assertStringContainsString( 'the path of the first page they opened here', $text );
	}

	/**
	 * SPEC §7: the values stay on this site and no cookie is set; consent keeps the tags only for the tab's session.
	 */
	public function test_the_text_says_no_cookie_and_no_outside_sending_and_session_only_with_consent() {
		$text = self::suggested();
		$this->assertStringContainsString( 'No cookie is set, and these values are not sent to any other website.', $text );
		$this->assertStringContainsString( 'the campaign tags are also kept in their browser for the browser tab\'s session', $text );
	}

	/**
	 * SPEC §15 item 8: no supported form plugin registers an exporter or eraser, so the text must not say the values are exported and erased.
	 */
	public function test_the_text_does_not_say_the_form_plugin_exports_and_erases_the_values() {
		$text = self::suggested();
		$this->assertStringNotContainsString( 'exported and erased', $text );
		$this->assertStringContainsString( 'These values are added to the form entry when the visitor sends the form, and can appear in the notification email.', $text );
	}

	/**
	 * SPEC §15 item 8: Contact Form 7 keeps no entries.
	 */
	public function test_with_contact_form_7_the_text_says_it_keeps_no_entries() {
		if ( ! Contact_Form_7_Adapter::is_supported() ) {
			$this->markTestSkipped( 'Contact Form 7 is not installed' );
		}
		$this->assertStringContainsString( 'Contact Form 7 does not keep entries on this site, so the values are only in the notification email (an add-on that saves its messages keeps them under its own rules).', self::suggested() );
	}

	/**
	 * SPEC §15 item 8: Fluent Forms keeps entries, and WordPress's privacy tools do not reach them.
	 */
	public function test_with_fluent_forms_the_text_says_it_keeps_entries_outside_the_privacy_tools() {
		if ( ! Fluent_Forms_Adapter::is_supported() ) {
			$this->markTestSkipped( 'Fluent Forms is not installed' );
		}
		$text = self::suggested();
		$this->assertStringContainsString( 'Fluent Forms keeps each entry on this site, with the values, until it is deleted in Fluent Forms.', $text );
		$this->assertStringContainsString( 'The Export Personal Data and Erase Personal Data tools under Tools do not include Fluent Forms entries.', $text );
	}

	/**
	 * SPEC §15 item 8: WPForms Lite keeps no entries; Pro is not read, so nothing is said for it.
	 */
	public function test_with_wpforms_lite_the_text_says_it_keeps_no_entries() {
		if ( ! WPForms_Adapter::is_supported() || wpforms()->is_pro() ) {
			$this->markTestSkipped( 'WPForms Lite is not installed' );
		}
		$this->assertStringContainsString( 'WPForms Lite does not keep entries on this site, so the values are only in the notification email.', self::suggested() );
	}

	/**
	 * Our suggested text, as core's Privacy Policy Guide gets it on admin_init.
	 */
	private static function suggested(): string {
		set_current_screen( 'dashboard' );
		remove_all_actions( 'admin_init' );
		Plugin::boot();
		do_action( 'admin_init' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's hook, fired as admin would.

		$suggested = WP_Privacy_Policy_Content::get_suggested_policy_text();
		$ours      = array_values( wp_list_filter( $suggested, array( 'plugin_name' => 'Performant Lead Source' ) ) );
		return isset( $ours[0] ) ? $ours[0]['policy_text'] : '';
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
