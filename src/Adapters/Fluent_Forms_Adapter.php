<?php
/**
 * Fluent Forms: detects our hidden fields at render, cleans them on submit (SPEC §8 F2, F3; §9; §15 item 2).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Adapters;

use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Submission_Cleaner;

/**
 * Adds one action and one filter, and writes nothing. The filter hands back what it was given, apart from our own fields' values.
 */
final class Fluent_Forms_Adapter {

	/**
	 * Whether the installed Fluent Forms has what this adapter calls.
	 *
	 * @return bool
	 */
	public static function is_supported(): bool {
		return defined( 'FLUENTFORM_VERSION' )
			&& class_exists( 'FluentForm\\App\\Services\\Form\\SubmissionHandlerService' )
			&& class_exists( 'FluentForm\\App\\Services\\FormBuilder\\FormBuilder' );
	}

	/**
	 * Adds the render action and the posted-data filter.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'fluentform/before_form_render', array( self::class, 'on_render' ) );
		add_filter( 'fluentform/insert_response_data', array( self::class, 'on_posted_data' ) );
	}

	/**
	 * Records whether the form being rendered has one of our hidden fields. Prints and changes nothing.
	 *
	 * @param mixed $form The form (a Fluent Forms model); its field definitions are a JSON string.
	 * @return void
	 */
	public static function on_render( $form ): void {
		$json = is_object( $form ) && isset( $form->form_fields ) ? $form->form_fields : '';
		$defs = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! is_array( $defs ) ) {
			return;
		}

		$names = array();
		self::collect_hidden_names( $defs, $names );
		Form_Detector::check( $names );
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

	/**
	 * Walks the field definitions, containers and columns included, for Hidden fields' name attributes.
	 *
	 * @param array<mixed>  $node  A definition or a list of them.
	 * @param array<string> $names The names found so far.
	 * @return void
	 */
	private static function collect_hidden_names( array $node, array &$names ): void {
		if ( isset( $node['element'] ) && 'input_hidden' === $node['element'] && isset( $node['attributes']['name'] ) && is_string( $node['attributes']['name'] ) ) {
			$names[] = $node['attributes']['name'];
		}
		foreach ( $node as $child ) {
			if ( is_array( $child ) ) {
				self::collect_hidden_names( $child, $names );
			}
		}
	}
}
