import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { testsCli, wpCli } from './utils/debug-log';
import { setPluginStatus } from './utils/main-flow';

// F6 on WPForms Lite (SPEC §8, §12): a Single Line Text field whose "CSS Classes" setting holds
// perflead-<name> fills from the address; other field types and unknown names are left alone; a value
// the visitor types is what WPForms receives; a WPForms page without our classes loads no capture.js.
/** The text input inside the field whose container carries our class. */
const ourInput = ( page: Page, name: string ) => page.locator( `.perflead-${ name } input[type="text"]` );

test.describe( 'WPForms Lite (F6)', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test.beforeAll( async ( { requestUtils } ) => {
		const active = testsCli( 'wp plugin is-active wpforms-lite && echo active || true' ).trim() === 'active';
		test.skip( ! active, 'WPForms is not active' );
		await setPluginStatus( requestUtils, 'active' );
		wpCli( 'eval-file wp-content/plugins/performant-lead-source/tests/fixtures/lead-forms.php' );
	} );

	test( 'fills our text fields from the address and fires perflead:filled', async ( { page } ) => {
		await page.addInitScript( () => {
			( window as unknown as { perfleadFilled: unknown[] } ).perfleadFilled = [];
			document.addEventListener( 'perflead:filled', ( event ) => {
				( window as unknown as { perfleadFilled: unknown[] } ).perfleadFilled.push( ( event as CustomEvent ).detail );
			} );
		} );
		await page.goto( '/lab-wpforms/?utm_source=news&utm_campaign=spring' );

		await expect( ourInput( page, 'utm_source' ) ).toHaveValue( 'news' );
		await expect( ourInput( page, 'utm_campaign' ) ).toHaveValue( 'spring' );
		await expect( ourInput( page, 'perflead_first_page' ) ).toHaveValue( '/lab-wpforms/' );
		await expect.poll( () => page.evaluate( () => ( window as unknown as { perfleadFilled: unknown[] } ).perfleadFilled.length ) ).toBe( 1 );
	} );

	test( 'leaves a checkbox with our class and an unknown name alone', async ( { page } ) => {
		await page.goto( '/lab-wpforms/?utm_source=news&utm_campaign=spring&utm_term=shoes&foo=bar' );
		await expect( ourInput( page, 'utm_source' ) ).toHaveValue( 'news' );

		const boxes = page.locator( '.wpforms-field-checkbox.perflead-utm_term input[type="checkbox"]' );
		await expect( boxes ).toHaveCount( 1 );
		await expect( boxes ).not.toBeChecked();
		await expect( ourInput( page, 'foo' ) ).toHaveValue( '' );
	} );

	test( 'a value the visitor typed is what WPForms receives', async ( { page } ) => {
		await page.goto( '/lab-wpforms/?utm_source=news' );
		const source = ourInput( page, 'utm_source' );
		await expect( source ).toHaveValue( 'news' );
		const field = ( await source.getAttribute( 'name' ) ) ?? '';
		await source.clear();
		await source.fill( 'mine' );

		// The lab form is not an AJAX form, so WPForms answers the POST with the page itself. On success it
		// prints the confirmation as <div … id="wpforms-confirmation-{form id}"> (WPForms Lite 2.0.6,
		// src/Frontend/Classic.php line 293, called from Frontend::confirmation()), and only then.
		const [ response ] = await Promise.all( [
			page.waitForResponse( ( r ) => r.request().method() === 'POST' && r.url().includes( '/lab-wpforms/' ) ),
			page.locator( 'form.wpforms-form button[type="submit"]' ).click(),
		] );
		expect( response.status() ).toBe( 200 );
		expect( await response.text() ).toMatch( /id="wpforms-confirmation-\d+"/ );
		await expect( page.locator( 'div[id^="wpforms-confirmation-"]' ) ).toBeVisible();

		// #30's mail catcher is not on main yet, so the check is on what the browser sent at submit time.
		// WPForms posts multipart/form-data: each part is `name="…"`, a blank line, then the value.
		const posted = response.request().postData() ?? '';
		const part = ( value: string ) => new RegExp( `name="${ field.replace( /[[\]]/g, '\\$&' ) }"\\r?\\n\\r?\\n${ value }\\r?\\n` );
		expect( posted ).toMatch( part( 'mine' ) );
		expect( posted ).not.toMatch( /\r?\n\r?\nnews\r?\n/ );
	} );

	test( 'a WPForms page without our classes loads no capture.js', async ( { page } ) => {
		const requests: string[] = [];
		page.on( 'request', ( request ) => requests.push( request.url() ) );
		await page.goto( '/lab-wpforms-no-fields/' );
		await expect( page.locator( 'form.wpforms-form' ) ).toBeAttached();

		expect( requests.filter( ( url ) => url.includes( 'capture.js' ) ) ).toEqual( [] );
		expect( await page.locator( 'script[src*="capture.js"]' ).count() ).toBe( 0 );
	} );
} );
