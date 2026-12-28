<?php
/**
 * The suggested privacy-policy wording (SPEC §7, §9 component 12, §13).
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource;

/**
 * Adds our paragraphs to core's Privacy Policy Guide. No option, no table: nothing to uninstall.
 * The wording states what is captured and where it goes, and makes no compliance claim.
 */
final class Privacy_Text {

	/**
	 * Hooks add() where core expects suggested text to be added.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'add' ) );
	}

	/**
	 * Gives core the suggested text; does nothing when core's privacy functions are absent.
	 */
	public static function add(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content( 'Performant Lead Source', wp_kses_post( wpautop( self::text(), false ) ) );
	}

	/**
	 * The three paragraphs, each translatable.
	 */
	private static function text(): string {
		return implode(
			"\n\n",
			array(
				__( 'When a visitor sends a form on this site, the entry can include how they arrived: the campaign tags in the address they first opened (utm_source, utm_medium, utm_campaign, utm_term and utm_content) and, when the form has a field for it, the Google Ads click id in that address (gclid), the name of the website that linked to this site (its address only, without the page), and the path of the first page they opened here.', 'performant-lead-source' ),
				implode( ' ', self::where_the_values_go() ),
				__( 'No cookie is set, and these values are not sent to any other website. If the visitor has given consent to statistics through the site\'s consent tool, the campaign tags are also kept in their browser for the browser tab\'s session.', 'performant-lead-source' ),
			)
		);
	}

	/**
	 * The second paragraph: one sentence for each active form plugin, read from its source (SPEC §15 item 8).
	 * None registers an exporter or eraser, so the text promises no export or erasure.
	 *
	 * @return string[]
	 */
	private static function where_the_values_go(): array {
		$sentences = array( __( 'These values are added to the form entry when the visitor sends the form, and can appear in the notification email.', 'performant-lead-source' ) );

		if ( Adapters\Contact_Form_7_Adapter::is_supported() ) {
			$sentences[] = __( 'Contact Form 7 does not keep entries on this site, so the values are only in the notification email (an add-on that saves its messages keeps them under its own rules).', 'performant-lead-source' );
		}
		if ( Adapters\Fluent_Forms_Adapter::is_supported() ) {
			$sentences[] = __( 'Fluent Forms keeps each entry on this site, with the values, until it is deleted in Fluent Forms.', 'performant-lead-source' );
			$sentences[] = __( 'The Export Personal Data and Erase Personal Data tools under Tools do not include Fluent Forms entries.', 'performant-lead-source' );
		}
		if ( self::is_wpforms_lite() ) {
			$sentences[] = __( 'WPForms Lite does not keep entries on this site, so the values are only in the notification email.', 'performant-lead-source' );
		}

		return $sentences;
	}

	/**
	 * WPForms without Pro: only Lite's storage has been read, so Pro gets no sentence.
	 */
	private static function is_wpforms_lite(): bool {
		if ( ! Adapters\WPForms_Adapter::is_supported() || ! function_exists( 'wpforms' ) ) {
			return false;
		}
		$wpforms = wpforms();
		return is_object( $wpforms ) && method_exists( $wpforms, 'is_pro' ) && ! $wpforms->is_pro();
	}
}
