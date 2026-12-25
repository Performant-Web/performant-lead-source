<?php
/**
 * Caps and strips our fields in posted form data, on the server (SPEC §8 F3, §9; Must never 7).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource;

/**
 * Only the names Field_Names::is_ours() accepts are touched; every other key and value passes through.
 * The output is plain text: printing it is the form plugin's job, and our own output escapes it.
 */
final class Submission_Cleaner {

	/**
	 * Cleans the values of our fields in a posted array.
	 *
	 * @param array<mixed> $posted The posted data, keyed by field name.
	 * @return array<mixed> The same keys in the same order; only our fields' values changed.
	 */
	public static function clean( array $posted ): array {
		foreach ( $posted as $key => $value ) {
			if ( is_string( $key ) && Field_Names::is_ours( $key ) ) {
				$posted[ $key ] = self::clean_value( $value );
			}
		}

		return $posted;
	}

	/**
	 * Turns one posted value into a capped, plain-text string.
	 *
	 * Order matters: the UTF-8 repair runs before the tag strip so no broken bytes reach the regex,
	 * and the length cut runs last so the cap counts only the characters kept.
	 *
	 * @param mixed $value The value as posted.
	 * @return string
	 */
	public static function clean_value( mixed $value ): string {
		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = wp_check_invalid_utf8( $value, true );
		$value = wp_strip_all_tags( $value );
		$value = (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
		$value = trim( $value );

		return mb_substr( $value, 0, Field_Names::max_length() );
	}
}
