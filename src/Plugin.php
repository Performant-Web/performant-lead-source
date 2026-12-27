<?php
/**
 * Plugin entry point.
 *
 * @package Performant\LeadSource
 */

namespace Performant\LeadSource;

/**
 * Wires the components together on plugins_loaded. Components are added as they're built (SPEC §9, ROADMAP).
 */
final class Plugin {

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Hook everything up, once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		if ( Adapters\Contact_Form_7_Adapter::is_supported() ) {
			Adapters\Contact_Form_7_Adapter::register();
		}

		if ( Adapters\Fluent_Forms_Adapter::is_supported() ) {
			Adapters\Fluent_Forms_Adapter::register();
		}

		if ( Adapters\WPForms_Adapter::is_supported() ) {
			Adapters\WPForms_Adapter::register();
		}

		Script_Loader::register();

		// Admin only, so a front-end request adds no hook (SPEC §10).
		if ( is_admin() ) {
			Privacy_Text::register();
		}

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perflead_loaded' );
	}
}
