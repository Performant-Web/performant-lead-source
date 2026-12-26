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
				__( 'When a visitor sends a form on this site, the entry can include how they arrived: the campaign tags in the address they first opened (utm_source, utm_medium, utm_campaign, utm_term and utm_content), the name of the website that linked to this site (its address only, without the page), and the path of the first page they opened here.', 'performant-lead-source' ),
				__( 'These values are saved with the form entry and can appear in the notification email. They are kept, exported and erased with the rest of the entry, by the form plugin.', 'performant-lead-source' ),
				__( 'No cookie is set, and these values are not sent to any other website. If the visitor has given consent to statistics through the site\'s consent tool, the campaign tags are also kept in their browser for the browser tab\'s session.', 'performant-lead-source' ),
			)
		);
	}
}
