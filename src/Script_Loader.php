<?php
/**
 * Puts the capture script on pages that rendered a form with one of our fields (SPEC §9, §7).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource;

/**
 * Enqueues assets/js/capture.js once, in the footer, only when Form_Detector found a form of ours.
 * Adds no style and no other file, and changes nothing about the page.
 */
final class Script_Loader {

	/**
	 * The script's handle.
	 */
	const HANDLE = 'perflead-capture';

	/**
	 * Hook the loader. Front end only.
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( is_admin() ) {
			return;
		}
		// Before core prints the footer scripts at priority 20.
		add_action( 'wp_footer', array( __CLASS__, 'maybe_enqueue' ), 1 );
	}

	/**
	 * Enqueue the script and its configuration when a form of ours rendered. A second call does nothing.
	 *
	 * @return void
	 */
	public static function maybe_enqueue(): void {
		if ( ! Form_Detector::found() || wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		$deps = ( function_exists( 'wp_has_consent' ) && wp_script_is( 'wp-consent-api', 'registered' ) )
			? array( 'wp-consent-api' )
			: array();

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/js/capture.js', PERFLEAD_FILE ),
			$deps,
			PERFLEAD_VERSION,
			array( 'in_footer' => true )
		);

		// The same for every visitor, so a full-page cache can keep the page.
		wp_add_inline_script(
			self::HANDLE,
			'window.perflead=' . wp_json_encode(
				array(
					'names' => Field_Names::names(),
					'tags'  => Field_Names::tag_names(),
					'max'   => Field_Names::max_length(),
				)
			) . ';',
			'before'
		);
	}
}
