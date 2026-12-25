<?php
/**
 * Contact Form 7: detects our hidden fields at render, cleans them on submit (SPEC §8 F2, F3; §9; §15 item 2).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Adapters;

use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Submission_Cleaner;
use WPCF7_ContactForm;

/**
 * Adds two filters and nothing else. Both hand back what they were given, apart from our own fields' values.
 */
final class Contact_Form_7_Adapter {

	/**
	 * Whether the installed Contact Form 7 has what this adapter calls.
	 *
	 * @return bool
	 */
	public static function is_supported(): bool {
		return defined( 'WPCF7_VERSION' )
			&& class_exists( 'WPCF7_ContactForm' )
			&& method_exists( 'WPCF7_ContactForm', 'get_current' )
			&& method_exists( 'WPCF7_ContactForm', 'scan_form_tags' );
	}

	/**
	 * Adds the render and posted-data filters.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'wpcf7_form_elements', array( self::class, 'on_render' ) );
		add_filter( 'wpcf7_posted_data', array( self::class, 'on_posted_data' ) );
	}

	/**
	 * Records whether the form being rendered has one of our hidden fields. Returns the HTML unchanged.
	 *
	 * @param mixed $html The form's HTML.
	 * @return mixed
	 */
	public static function on_render( $html ) {
		$form = WPCF7_ContactForm::get_current();
		if ( ! $form instanceof WPCF7_ContactForm ) {
			return $html;
		}

		$names = array();
		foreach ( $form->scan_form_tags( array( 'type' => 'hidden' ) ) as $tag ) {
			if ( is_object( $tag ) && isset( $tag->name ) ) {
				$names[] = $tag->name;
			}
		}

		Form_Detector::check( $names );

		return $html;
	}

	/**
	 * Cleans our fields in the posted data. Anything but an array comes back as it came.
	 *
	 * @param mixed $posted The posted data.
	 * @return mixed
	 */
	public static function on_posted_data( $posted ) {
		return is_array( $posted ) ? Submission_Cleaner::clean( $posted ) : $posted;
	}
}
