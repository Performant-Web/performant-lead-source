<?php
/**
 * The lab forms and pages later tests use (SPEC §8, §11). Idempotent.
 *
 * Required from PHPUnit (returns the ids), or run with `wp eval-file` (prints JSON).
 *
 * @package Performant\LeadSource
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- A fixture, not plugin code.

if ( ! function_exists( 'perflead_lab_find_post' ) ) {
	/**
	 * The id of a post by type and title or slug, or 0.
	 *
	 * @param string $type  Post type.
	 * @param string $field 'post_title' or 'post_name'.
	 * @param string $value The title or slug.
	 */
	function perflead_lab_find_post( $type, $field, $value ) {
		global $wpdb;
		$id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND {$field} = %s AND post_status IN ('publish','draft','private') LIMIT 1", $type, $value ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $field is one of two literals below.
		);
		return (int) $id;
	}

	/**
	 * A Contact Form 7 form by title, created if missing.
	 *
	 * @param string $title Form title.
	 * @param string $body  Form template.
	 */
	function perflead_lab_form( $title, $body ) {
		$id = perflead_lab_find_post( 'wpcf7_contact_form', 'post_title', $title );
		if ( $id ) {
			return $id;
		}
		$form = WPCF7_ContactForm::get_template( array( 'title' => $title ) );
		$form->set_properties( array( 'form' => $body ) );
		$form->save();
		return (int) $form->id();
	}

	/**
	 * A published page by slug, created if missing.
	 *
	 * @param string $slug    Page slug.
	 * @param string $content Page content.
	 */
	function perflead_lab_page( $slug, $content ) {
		$id = perflead_lab_find_post( 'page', 'post_name', $slug );
		if ( $id ) {
			return $id;
		}
		return (int) wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $slug,
				'post_content' => $content,
			)
		);
	}
}

$perflead_lab_all  = 0;
$perflead_lab_none = 0;

if ( class_exists( 'WPCF7_ContactForm' ) ) {
	$perflead_lab_all  = perflead_lab_form(
		'Lab form (all fields)',
		"[text* your-name]\n[email* your-email]\n[textarea your-message]\n"
		. "[hidden utm_source]\n[hidden utm_medium]\n[hidden utm_campaign]\n[hidden utm_term]\n[hidden utm_content]\n"
		. "[hidden perflead_referrer]\n[hidden perflead_first_page]\n[submit \"Send\"]"
	);
	$perflead_lab_none = perflead_lab_form(
		'Lab form (none of ours)',
		"[text* your-name]\n[email* your-email]\n[hidden other_field]\n[submit \"Send\"]"
	);
}

$perflead_lab_pages = array(
	'lab-form'      => $perflead_lab_all ? perflead_lab_page( 'lab-form', '[contact-form-7 id="' . $perflead_lab_all . '"]' ) : 0,
	'lab-form-2'    => $perflead_lab_all ? perflead_lab_page( 'lab-form-2', '[contact-form-7 id="' . $perflead_lab_all . '"]' ) : 0,
	'lab-no-fields' => $perflead_lab_none ? perflead_lab_page( 'lab-no-fields', '[contact-form-7 id="' . $perflead_lab_none . '"]' ) : 0,
	'lab-plain'     => perflead_lab_page( 'lab-plain', 'Text only, no form.' ),
);

$perflead_lab_result = array(
	'all'   => $perflead_lab_all,
	'none'  => $perflead_lab_none,
	'pages' => $perflead_lab_pages,
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	echo wp_json_encode( $perflead_lab_result ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

return $perflead_lab_result;
