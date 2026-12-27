import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { type CaughtMail, caughtMails, mailCatcher, mailCatcherLeftovers, testsCli, wpCli } from './utils/debug-log';
import { setPluginStatus } from './utils/main-flow';

// F2 on Fluent Forms (SPEC §8, §12): the lab form's Hidden fields fill from the address, the saved
// entry and its notification email hold the campaign, and a Fluent Forms page without our fields
// loads no capture.js (Must never 5).
const hidden = ( page: Page, name: string ) => page.locator( `form.frm-fluent-form input[type="hidden"][name="${ name }"]` );

test.describe( 'Fluent Forms (F2)', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	let formId = 0;

	test.beforeAll( async ( { requestUtils } ) => {
		const active = testsCli( 'wp plugin is-active fluentform && echo active || true' ).trim() === 'active';
		test.skip( ! active, 'Fluent Forms is not active' );
		await setPluginStatus( requestUtils, 'active' );
		const lab = wpCli( 'eval-file wp-content/plugins/performant-lead-source/tests/fixtures/lead-forms.php' );
		formId = Number( JSON.parse( lab.trim().split( '\n' ).pop() ?? '{}' ).fluent_all ) || 0;
		mailCatcher( 'on' );
	} );

	test.afterAll( () => {
		mailCatcher( 'off' );
		expect( mailCatcherLeftovers() ).toBe( '' );
	} );

	test( 'fills the Hidden fields from the address', async ( { page } ) => {
		await page.goto( '/lab-fluent/?utm_source=news&utm_medium=email&utm_campaign=spring' );
		await expect( hidden( page, 'utm_campaign' ) ).toHaveValue( 'spring' );
		await expect( hidden( page, 'utm_source' ) ).toHaveValue( 'news' );
		await expect( hidden( page, 'utm_term' ) ).toHaveValue( '' );
		await expect( hidden( page, 'perflead_first_page' ) ).toHaveValue( '/lab-fluent/' );
	} );

	test( 'the saved entry and its notification email hold the campaign', async ( { page } ) => {
		expect( formId, 'the lab fixture created the fluent_all form' ).toBeGreaterThan( 0 );
		await page.goto( '/lab-fluent/?utm_source=news&utm_medium=email&utm_campaign=spring' );
		await expect( hidden( page, 'utm_campaign' ) ).toHaveValue( 'spring' );

		const form = page.locator( 'form.frm-fluent-form' );
		await form.locator( 'input[name="name"]' ).fill( 'Lab Visitor' );
		await form.locator( 'input[name="email"]' ).fill( 'visitor@example.com' );
		await form.locator( 'textarea[name="message"]' ).fill( 'Hello from the lab.' );

		// Fluent Forms 7.0.1 posts to admin-ajax.php with action=fluentform_submit (app/Hooks/Ajax.php,
		// wp_ajax_nopriv_fluentform_submit). SubmissionHandler::submit() answers with
		// wp_send_json_success( { insert_id, result, error } ) (app/Services/Form/SubmissionHandlerService.php),
		// so success is `success: true` with the new submission's `data.insert_id`.
		const [ response ] = await Promise.all( [
			page.waitForResponse(
				( r ) => r.url().includes( 'admin-ajax.php' ) && ( r.request().postData() ?? '' ).includes( 'action=fluentform_submit' )
			),
			form.locator( 'button[type="submit"]' ).click(),
		] );
		const body = ( await response.json() ) as { success?: boolean; data?: { insert_id?: number } };
		expect( body.success ).toBe( true );
		const insertId = Number( body.data?.insert_id ) || 0;
		expect( insertId ).toBeGreaterThan( 0 );

		// The newest entry of the lab form, by submission id, through Fluent Forms' own Submission model.
		const entry = JSON.parse(
			wpCli(
				`eval 'echo FluentForm\\App\\Models\\Submission::where( "form_id", ${ formId } )->orderBy( "id", "desc" )->value( "response" );'`
			).trim() || '{}'
		) as Record< string, unknown >;
		expect( entry.utm_campaign ).toBe( 'spring' );
		expect( entry.utm_source ).toBe( 'news' );

		// Fluent Forms sends notifications asynchronously by default: it queues them in its
		// ff_scheduled_actions table and fires a non-blocking loopback to admin-ajax.php
		// (GlobalNotificationManager, FluentFormAsyncRequest::dispatchAjax()). Where that loopback
		// can't reach the site, run the same queue for this submission with its own processActions().
		const admin = wpCli( 'option get admin_email' ).trim();
		const recipients = ( mail?: CaughtMail ) => ( [] as string[] ).concat( mail?.to ?? [] ).join( ', ' );
		const notified = () => caughtMails().some( ( mail ) => recipients( mail ).includes( admin ) );
		await expect.poll( notified, { timeout: 5000 } ).toBe( true ).catch( () => {
			wpCli( `eval 'wpFluentForm( "fluentFormAsyncRequest" )->processActions( ${ insertId } );'` );
		} );

		const newest = caughtMails().pop();
		expect( newest, 'a mail was caught' ).toBeDefined();
		expect( recipients( newest ) ).toContain( admin );
		expect( newest?.message ).toContain( 'spring' );
	} );

	test( 'a Fluent Forms page without our fields loads no capture.js', async ( { page } ) => {
		const requests: string[] = [];
		page.on( 'request', ( request ) => requests.push( request.url() ) );
		await page.goto( '/lab-fluent-no-fields/' );
		await expect( page.locator( 'form.frm-fluent-form' ) ).toBeAttached();

		expect( requests.filter( ( url ) => url.includes( 'capture.js' ) ) ).toEqual( [] );
		expect( await page.locator( 'script[src*="capture.js"]' ).count() ).toBe( 0 );
	} );
} );
