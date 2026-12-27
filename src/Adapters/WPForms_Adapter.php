<?php
/**
 * WPForms: detects a text field with one of our classes at render (SPEC §8 F6; §9 component 13; §15 item 1).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource\Adapters;

use Performant\LeadSource\Form_Detector;

/**
 * Adds one filter, and writes nothing. The filter hands back the form data it was given, always.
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
	 * Adds the render filter.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'wpforms_frontend_form_data', array( self::class, 'on_form_data' ) );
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
