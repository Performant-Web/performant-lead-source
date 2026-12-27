<?php
/**
 * WPForms: detects a text field with one of our classes at render, and cleans it on submit
 * (SPEC §8 F6, F7; §9 component 13; §15 item 1).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Adapters;

use Performant\LeadSource\Field_Names;
use Performant\LeadSource\Form_Detector;
use Performant\LeadSource\Submission_Cleaner;

/**
 * Adds two filters, and writes nothing. The render filter hands back the form data it was given, always;
 * the process filter changes only the value of a text field with one of our classes.
 */
final class WPForms_Adapter {

	/**
	 * Whether WPForms is loaded.
	 *
	 * @return bool
	 */
	public static function is_supported(): bool {
		return defined( 'WPFORMS_VERSION' ) && function_exists( 'wpforms' );
	}

	/**
	 * Adds the render and process filters.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'wpforms_frontend_form_data', array( self::class, 'on_form_data' ) );
		add_filter( 'wpforms_process_filter', array( self::class, 'on_process' ), 10, 3 );
	}

	/**
	 * Records whether the form being rendered has a Single Line Text field with one of our classes.
	 * Only `text` fields count, so a checkbox or dropdown with our class loads nothing (SPEC §8 F6).
	 *
	 * @param mixed $form_data The form data WPForms is about to render.
	 * @return mixed The same form data.
	 */
	public static function on_form_data( $form_data ) {
		if ( ! is_array( $form_data ) || ! isset( $form_data['fields'] ) || ! is_array( $form_data['fields'] ) ) {
			return $form_data;
		}

		$classes = array();
		foreach ( $form_data['fields'] as $field ) {
			if ( is_array( $field ) && isset( $field['type'], $field['css'] ) && 'text' === $field['type'] && is_string( $field['css'] ) ) {
				$classes = array_merge( $classes, self::split_classes( $field['css'] ) );
			}
		}

		if ( $classes ) {
			Form_Detector::check( array(), $classes );
		}

		return $form_data;
	}

	/**
	 * Caps and strips the value of each text field with one of our classes, before WPForms saves the entry
	 * and builds its notification emails from the same fields (SPEC §8 F7). WPForms keys fields by id, so
	 * the class comes from the form data. Anything malformed passes through as it came.
	 *
	 * @param mixed $fields    The validated fields, keyed by field id.
	 * @param mixed $entry     The raw submission; unused.
	 * @param mixed $form_data The form data and settings.
	 * @return mixed The same fields; only our fields' values changed.
	 */
	public static function on_process( $fields, $entry = null, $form_data = null ) {
		unset( $entry );
		if ( ! is_array( $fields ) || ! is_array( $form_data ) || ! isset( $form_data['fields'] ) || ! is_array( $form_data['fields'] ) ) {
			return $fields;
		}

		foreach ( $fields as $id => $field ) {
			if ( is_array( $field ) && array_key_exists( 'value', $field ) && isset( $form_data['fields'][ $id ] ) && self::is_our_text_field( $form_data['fields'][ $id ] ) ) {
				$fields[ $id ]['value'] = Submission_Cleaner::clean_value( $field['value'] );
			}
		}

		return $fields;
	}

	/**
	 * Whether a field's settings make it a Single Line Text field with a perflead-<name> class for one of our names.
	 *
	 * @param mixed $settings One entry of the form data's fields.
	 * @return bool
	 */
	private static function is_our_text_field( $settings ): bool {
		if ( ! is_array( $settings ) || ! isset( $settings['type'], $settings['css'] ) || 'text' !== $settings['type'] || ! is_string( $settings['css'] ) ) {
			return false;
		}

		foreach ( self::split_classes( $settings['css'] ) as $class ) {
			if ( str_starts_with( $class, 'perflead-' ) && Field_Names::is_ours( substr( $class, 9 ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Splits a "CSS Classes" setting on whitespace, as the browser reads a class attribute.
	 *
	 * @param string $css The field's css setting.
	 * @return array<string>
	 */
	public static function split_classes( string $css ): array {
		$parts = preg_split( '/\s+/', $css, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $parts ) ? $parts : array();
	}
}
