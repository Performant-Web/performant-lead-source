<?php
/**
 * Test-only mail catcher (SPEC §8 F2, #30). tests/ never ships (.distignore).
 *
 * tests/e2e/fluent-forms.spec.ts copies this file into the tests site's wp-content/mu-plugins and
 * removes it, and its log, afterwards. On `pre_wp_mail` it appends one JSON line (to, subject,
 * message) to wp-content/perflead-mail.jsonl and returns true, so wp_mail() reports success and
 * nothing leaves the site.
 *
 * @package Performant\LeadSource
 */

add_filter(
	'pre_wp_mail',
	static function ( $short_circuit, $atts ) {
		$line = array(
			'to'      => $atts['to'] ?? '',
			'subject' => (string) ( $atts['subject'] ?? '' ),
			'message' => (string) ( $atts['message'] ?? '' ),
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a test-only log.
		file_put_contents( WP_CONTENT_DIR . '/perflead-mail.jsonl', wp_json_encode( $line ) . "\n", FILE_APPEND | LOCK_EX );
		return true;
	},
	PHP_INT_MAX,
	2
);
