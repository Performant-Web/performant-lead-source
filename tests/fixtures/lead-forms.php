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

	/**
	 * One Fluent Forms field definition, in the shape its form builder saves.
	 *
	 * @param string $element  Fluent Forms element, e.g. 'input_text'.
	 * @param string $name     The field's name attribute.
	 * @param string $label    The field's label ('' for hidden fields).
	 * @param string $template The editor template Fluent Forms pairs with the element.
	 * @param string $type     The input type attribute, or '' for none.
	 */
	function perflead_lab_fluent_field( $element, $name, $label, $template, $type = '' ) {
		$attributes = array(
			'name'  => $name,
			'value' => '',
			'class' => '',
		);
		if ( $type ) {
			$attributes['type'] = $type;
		}
		return array(
			'element'        => $element,
			'attributes'     => $attributes,
			'settings'       => array(
				'container_class'   => '',
				'label'             => $label,
				'admin_field_label' => $label,
				'label_placement'   => '',
				'help_message'      => '',
				'validation_rules'  => array(),
				'conditional_logics' => array(),
			),
			'editor_options' => array( 'template' => $template ),
			'uniqElKey'      => 'el_' . $name,
		);
	}

	/**
	 * A Fluent Forms form by title, created if missing, with one admin email notification.
	 *
	 * @param string $title  Form title.
	 * @param array  $fields Field definitions from perflead_lab_fluent_field().
	 */
	function perflead_lab_fluent_form( $title, $fields ) {
		$id = (int) FluentForm\App\Models\Form::where( 'title', $title )->value( 'id' );
		if ( $id ) {
			return $id;
		}
		$submit = array(
			'uniqElKey'      => 'el_submit',
			'element'        => 'button',
			'attributes'     => array(
				'type'  => 'submit',
				'class' => '',
			),
			'settings'       => array(
				'align'           => 'left',
				'button_style'    => 'default',
				'container_class' => '',
				'help_message'    => '',
				'button_size'     => 'md',
				'button_ui'       => array(
					'type'    => 'default',
					'text'    => 'Send',
					'img_url' => '',
				),
			),
			'editor_options' => array( 'title' => 'Submit Button' ),
		);
		$form   = FluentForm\App\Models\Form::create(
			FluentForm\App\Models\Form::prepare(
				array(
					'title'       => $title,
					'form_fields' => wp_json_encode(
						array(
							'fields'       => $fields,
							'submitButton' => $submit,
						)
					),
				)
			)
		);
		FluentForm\App\Models\FormMeta::store(
			$form,
			array(
				array(
					'meta_key' => 'formSettings', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Fluent Forms' own meta table.
					'value'    => FluentForm\App\Models\Form::getFormsDefaultSettings(),
				),
				array(
					'meta_key' => 'template_name', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'value'    => 'blank_form',
				),
				array(
					'meta_key' => 'notifications', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'value'    => array(
						'name'         => 'Admin Notification Email',
						'sendTo'       => array(
							'type'  => 'email',
							'email' => get_option( 'admin_email' ),
						),
						'fromName'     => '',
						'fromEmail'    => '',
						'replyTo'      => '',
						'bcc'          => '',
						'subject'      => 'New lab form submission',
						'message'      => '{all_data}',
						'conditionals' => array(
							'status'     => false,
							'type'       => 'all',
							'conditions' => array(),
						),
						'enabled'      => true,
					),
				),
			)
		);
		return (int) $form->id;
	}

	/**
	 * One WPForms field, in the shape its form builder saves.
	 *
	 * @param string $type  WPForms field type, e.g. 'text'.
	 * @param string $label The field's label.
	 * @param string $css   The field's "CSS Classes" setting.
	 */
	function perflead_lab_wpforms_field( $type, $label, $css = '' ) {
		$field = array(
			'type'  => $type,
			'label' => $label,
			'css'   => $css,
			'size'  => 'medium',
		);
		if ( 'name' === $type ) {
			$field['format'] = 'simple';
		}
		if ( 'checkbox' === $type ) {
			$field['choices'] = array(
				1 => array(
					'label' => 'Newsletter',
					'value' => '',
				),
			);
		}
		return $field;
	}

	/**
	 * A WPForms form by title, created if missing through WPForms' own form handler,
	 * with its default admin notification ({admin_email}, {all_fields}).
	 *
	 * @param string $title  Form title.
	 * @param array  $fields Fields from perflead_lab_wpforms_field(), in form order.
	 */
	function perflead_lab_wpforms_form( $title, $fields ) {
		$id = perflead_lab_find_post( 'wpforms', 'post_title', $title );
		if ( $id ) {
			return $id;
		}
		// WPForms creates forms only for a user who may (wp eval-file and PHPUnit run as nobody).
		$user   = get_current_user_id();
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		if ( ! wpforms_current_user_can( 'create_forms' ) && $admins ) {
			wp_set_current_user( (int) $admins[0] );
		}
		$handler = wpforms()->obj( 'form' );
		$id      = (int) $handler->add( $title, array(), array( 'builder' => false ) );
		if ( $id ) {
			$data             = wpforms_decode( get_post( $id )->post_content );
			$data['fields']   = array();
			$data['field_id'] = count( $fields );
			foreach ( array_values( $fields ) as $field_id => $field ) {
				$data['fields'][ $field_id ] = array( 'id' => (string) $field_id ) + $field;
			}
			$handler->update( $id, $data, array( 'cap' => 'create_forms' ) );
		}
		wp_set_current_user( $user );
		return $id;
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

$perflead_lab_fluent_all  = 0;
$perflead_lab_fluent_none = 0;

if ( defined( 'FLUENTFORM_VERSION' ) && class_exists( 'FluentForm\\App\\Models\\Form' ) ) {
	$perflead_lab_hidden = array();
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'perflead_referrer', 'perflead_first_page' ) as $perflead_lab_name ) {
		$perflead_lab_hidden[] = perflead_lab_fluent_field( 'input_hidden', $perflead_lab_name, '', 'inputHidden', 'hidden' );
	}
	$perflead_lab_fluent_all  = perflead_lab_fluent_form(
		'Lab Fluent form (all fields)',
		array_merge(
			array(
				perflead_lab_fluent_field( 'input_text', 'name', 'Name', 'inputText', 'text' ),
				perflead_lab_fluent_field( 'input_email', 'email', 'Email', 'inputText', 'email' ),
				perflead_lab_fluent_field( 'textarea', 'message', 'Message', 'inputTextarea' ),
			),
			$perflead_lab_hidden
		)
	);
	$perflead_lab_fluent_none = perflead_lab_fluent_form(
		'Lab Fluent form (none of ours)',
		array(
			perflead_lab_fluent_field( 'input_text', 'name', 'Name', 'inputText', 'text' ),
			perflead_lab_fluent_field( 'input_email', 'email', 'Email', 'inputText', 'email' ),
			perflead_lab_fluent_field( 'input_hidden', 'other_field', '', 'inputHidden', 'hidden' ),
		)
	);
}

if ( $perflead_lab_fluent_all ) {
	$perflead_lab_pages['lab-fluent'] = perflead_lab_page( 'lab-fluent', '[fluentform id="' . $perflead_lab_fluent_all . '"]' );
}
if ( $perflead_lab_fluent_none ) {
	$perflead_lab_pages['lab-fluent-no-fields'] = perflead_lab_page( 'lab-fluent-no-fields', '[fluentform id="' . $perflead_lab_fluent_none . '"]' );
}

$perflead_lab_wpforms_all  = 0;
$perflead_lab_wpforms_none = 0;

if ( defined( 'WPFORMS_VERSION' ) && function_exists( 'wpforms' ) ) {
	$perflead_lab_wpforms_fields = array(
		perflead_lab_wpforms_field( 'name', 'Name' ),
		perflead_lab_wpforms_field( 'email', 'Email' ),
		perflead_lab_wpforms_field( 'textarea', 'message' ),
	);
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'perflead_referrer', 'perflead_first_page' ) as $perflead_lab_name ) {
		$perflead_lab_wpforms_fields[] = perflead_lab_wpforms_field( 'text', $perflead_lab_name, 'perflead-' . $perflead_lab_name );
	}
	// F6: a checkbox with our class is left alone; perflead-foo names no field of ours.
	$perflead_lab_wpforms_fields[] = perflead_lab_wpforms_field( 'checkbox', 'utm_term checkbox', 'perflead-utm_term' );
	$perflead_lab_wpforms_fields[] = perflead_lab_wpforms_field( 'text', 'foo', 'perflead-foo' );

	$perflead_lab_wpforms_all  = perflead_lab_wpforms_form( 'Lab WPForms (all fields)', $perflead_lab_wpforms_fields );
	$perflead_lab_wpforms_none = perflead_lab_wpforms_form(
		'Lab WPForms (none of ours)',
		array(
			perflead_lab_wpforms_field( 'name', 'Name' ),
			perflead_lab_wpforms_field( 'email', 'Email' ),
			perflead_lab_wpforms_field( 'text', 'other', 'other-class' ),
		)
	);
}

if ( $perflead_lab_wpforms_all ) {
	$perflead_lab_pages['lab-wpforms'] = perflead_lab_page( 'lab-wpforms', '[wpforms id="' . $perflead_lab_wpforms_all . '"]' );
}
if ( $perflead_lab_wpforms_none ) {
	$perflead_lab_pages['lab-wpforms-no-fields'] = perflead_lab_page( 'lab-wpforms-no-fields', '[wpforms id="' . $perflead_lab_wpforms_none . '"]' );
}

$perflead_lab_result = array(
	'all'          => $perflead_lab_all,
	'none'         => $perflead_lab_none,
	'pages'        => $perflead_lab_pages,
	'fluent_all'   => $perflead_lab_fluent_all,
	'fluent_none'  => $perflead_lab_fluent_none,
	'wpforms_all'  => $perflead_lab_wpforms_all,
	'wpforms_none' => $perflead_lab_wpforms_none,
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	echo wp_json_encode( $perflead_lab_result ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

return $perflead_lab_result;
