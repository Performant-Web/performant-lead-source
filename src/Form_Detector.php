<?php
/**
 * Decides whether a rendered form has one of our fields (SPEC §7, §9).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource;

/**
 * Adapters pass a form's hidden field names and container classes. Keeps a per-request record for
 * Script_Loader. Never changes or echoes anything, and stores nothing beyond the request.
 */
final class Form_Detector {

	/**
	 * Whether a form with one of our fields was rendered during this request.
	 *
	 * @var bool
	 */
	private static $found = false;

	/**
	 * Whether the form has one of our fields; records the hit when it does.
	 *
	 * @param array<mixed> $field_names The form's hidden field names. Non-strings are ignored.
	 * @param array<mixed> $classes     The form's container classes. Non-strings are ignored.
	 * @return bool
	 */
	public static function check( array $field_names, array $classes = array() ): bool {
		$ours = Field_Names::names();
		$hit  = false;

		foreach ( $field_names as $name ) {
			if ( is_string( $name ) && in_array( $name, $ours, true ) ) {
				$hit = true;
				break;
			}
		}

		if ( ! $hit ) {
			foreach ( $ours as $name ) {
				if ( in_array( 'perflead-' . $name, $classes, true ) ) {
					$hit = true;
					break;
				}
			}
		}

		if ( $hit ) {
			self::$found = true;
		}

		return $hit;
	}

	/**
	 * Whether any check() returned true during this request.
	 *
	 * @return bool
	 */
	public static function found(): bool {
		return self::$found;
	}

	/**
	 * Clears the record. For tests.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$found = false;
	}
}
