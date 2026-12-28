<?php
/**
 * The field names the plugin captures, and the length cap for their values (SPEC §7, §9).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource;

/**
 * Shared by every PHP component and the script's configuration, so they agree on names and the cap.
 * Static only: no state, the filters are read on each call so tests can change them.
 */
final class Field_Names {

	/**
	 * The eight names the plugin always captures. Form field names and address parameters, so lower-case
	 * letters, digits and underscores only. gclid is opt-in like the rest: filled only where the owner
	 * added a field with that name.
	 */
	public const BASE = array(
		'utm_source',
		'utm_medium',
		'utm_campaign',
		'utm_term',
		'utm_content',
		'gclid',
		'perflead_referrer',
		'perflead_first_page',
	);

	/**
	 * The names read from the arrival address. The perflead_* names are not address parameters.
	 */
	private const NOT_TAGS = array( 'perflead_referrer', 'perflead_first_page' );

	/**
	 * Matches a name a filter may add: the same shape as the base names, at most 64 characters.
	 */
	private const NAME_PATTERN = '/^[a-z0-9_]{1,64}$/';

	/**
	 * The default and the largest value cap, in characters.
	 */
	private const MAX_LENGTH = 200;

	/**
	 * Every name the plugin captures: the base names first, then the valid names a filter adds.
	 *
	 * @return string[]
	 */
	public static function names(): array {
		$names = self::BASE;

		/**
		 * Adds field names to capture. Entries that are not lower-case letters, digits and underscores
		 * (1 to 64 characters) are ignored. Base names cannot be removed.
		 *
		 * @param string[] $names The names to capture.
		 */
		/**
		 * Third-party code may return anything.
		 *
		 * @var mixed $added
		 */
		$added = apply_filters( 'perflead_field_names', self::BASE );
		if ( ! is_array( $added ) ) {
			return $names;
		}

		foreach ( $added as $name ) {
			if ( is_string( $name ) && 1 === preg_match( self::NAME_PATTERN, $name ) && ! in_array( $name, $names, true ) ) {
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * The names read from the arrival address: names() without the perflead_* names.
	 *
	 * @return string[]
	 */
	public static function tag_names(): array {
		return array_values( array_diff( self::names(), self::NOT_TAGS ) );
	}

	/**
	 * The longest value kept, in characters. A filter can only lower it, to 1 to 200.
	 *
	 * @return int
	 */
	public static function max_length(): int {
		/**
		 * Lowers the maximum length of a captured value. Values above 200 or below 1 are ignored.
		 *
		 * @param int $max_length The maximum length in characters.
		 */
		/**
		 * Third-party code may return anything.
		 *
		 * @var mixed $max
		 */
		$max = apply_filters( 'perflead_max_length', self::MAX_LENGTH );

		if ( is_int( $max ) && $max >= 1 && $max <= self::MAX_LENGTH ) {
			return $max;
		}

		return self::MAX_LENGTH;
	}

	/**
	 * Whether the plugin captures this name.
	 *
	 * @param string $name The field or parameter name.
	 * @return bool
	 */
	public static function is_ours( string $name ): bool {
		return in_array( $name, self::names(), true );
	}
}
