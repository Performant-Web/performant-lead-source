<?php
/**
 * Test-only stand-in for a consent tool (SPEC §8 F4, §12). tests/ never ships (.distignore).
 *
 * tests/e2e/consent.spec.ts copies this file into the tests site's wp-content/mu-plugins and removes
 * it afterwards. A consent tool tells the WP Consent API its consent type; this one says `optin`, so
 * `wp_has_consent( 'statistics' )` is true only after `wp_set_consent( 'statistics', 'allow' )`.
 * No banner, no cookie of its own.
 *
 * @package Performant\LeadSource
 */

add_filter(
	'wp_get_consent_type',
	static function () {
		return 'optin';
	}
);
