<?php
/**
 * PHPUnit bootstrap: loads the WordPress test suite (wp-env tests-cli sets WP_TESTS_DIR) and the plugin.
 *
 * @package Performant\LeadSource
 */

$perflead_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $perflead_tests_dir ) {
	$perflead_tests_dir = '/wordpress-phpunit';
}

if ( ! file_exists( $perflead_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "WordPress test suite not found in {$perflead_tests_dir}. Run the tests inside wp-env (see CLAUDE.md).\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// The WordPress test suite reads this exact name.
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound

require_once $perflead_tests_dir . '/includes/functions.php';
require_once __DIR__ . '/accessible.php';

// WooCommerce, when the site has it (bin/dev up with WOOCOMMERCE=on); its tests skip without it.
$perflead_woocommerce = dirname( __DIR__, 3 ) . '/woocommerce/woocommerce.php';

// Contact Form 7, when the site has it (bin/dev up with CONTACT_FORM_7=on); its tests skip without it.
$perflead_cf7 = dirname( __DIR__, 3 ) . '/contact-form-7/wp-contact-form-7.php';

// Fluent Forms, when the site has it (bin/dev up with FLUENT_FORMS=on); its tests skip without it.
$perflead_fluent_forms = dirname( __DIR__, 3 ) . '/fluentform/fluentform.php';

// WPForms Lite, when the site has it (bin/dev up with WPFORMS=on); its tests skip without it.
$perflead_wpforms = dirname( __DIR__, 3 ) . '/wpforms-lite/wpforms.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $perflead_woocommerce, $perflead_cf7, $perflead_fluent_forms, $perflead_wpforms ) {
		if ( file_exists( $perflead_cf7 ) ) {
			require $perflead_cf7;
		}
		if ( file_exists( $perflead_fluent_forms ) ) {
			require $perflead_fluent_forms;
		}
		if ( file_exists( $perflead_wpforms ) ) {
			require $perflead_wpforms;
		}
		if ( file_exists( $perflead_woocommerce ) ) {
			require $perflead_woocommerce;
		}
		require dirname( __DIR__, 2 ) . '/performant-lead-source.php';
	}
);

// WooCommerce's tables in the test database, as its own test suite creates them.
tests_add_filter(
	'setup_theme',
	static function () {
		if ( class_exists( 'WC_Install' ) ) {
			WC_Install::install();
			// Headers are already sent in a test run: no session cookie at logout.
			add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		}
		// Fluent Forms' tables, as its activation (ActivationHandler::migrate) creates them.
		if ( class_exists( 'FluentForm\\Database\\DBMigrator' ) ) {
			FluentForm\Database\DBMigrator::run();
		}
		// WPForms' tables and version options: its activation hook (WPForms_Install::install).
		if ( defined( 'WPFORMS_PLUGIN_FILE' ) ) {
			do_action( 'activate_' . plugin_basename( WPFORMS_PLUGIN_FILE ), false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core's activation hook name.
			delete_transient( 'wpforms_activation_redirect' );
			delete_transient( 'wpforms_just_activated' );
		}
	}
);

require $perflead_tests_dir . '/includes/bootstrap.php';

// The privacy-tools helper the adapter tests share (it does not end in Test.php, so PHPUnit does not load it).
require_once __DIR__ . '/Privacy_Tools.php';

// get_plugin_data() for the header tests.
require_once ABSPATH . 'wp-admin/includes/plugin.php';
