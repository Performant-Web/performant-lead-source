import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';
import { setPluginStatus } from './utils/main-flow';

// F1 and F2 on Contact Form 7 (SPEC §8): the lab form's hidden fields fill from the address and the
// referrer; pages without a form of ours load no script; nothing is stored and no other host is asked.
test.describe( 'capture.js on the lab form', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		wpCli( 'eval-file wp-content/plugins/performant-lead-source/tests/fixtures/lead-forms.php' );
	} );

	const value = ( page: import( '@playwright/test' ).Page, name: string ) =>
		page.locator( `form.wpcf7-form input[name="${ name }"]` ).inputValue();

	test( 'fills the tags from the address and leaves the others empty', async ( { page } ) => {
		await page.goto( '/lab-form/?utm_source=news&utm_medium=email&utm_campaign=spring' );
		await expect( page.locator( 'input[name="utm_source"]' ) ).toHaveValue( 'news' );
		expect( await value( page, 'utm_medium' ) ).toBe( 'email' );
		expect( await value( page, 'utm_campaign' ) ).toBe( 'spring' );
		expect( await value( page, 'utm_term' ) ).toBe( '' );
	} );

	test( 'records the referrer host and the landing page', async ( { page } ) => {
		await page.setExtraHTTPHeaders( { Referer: 'https://example.org/post?x=1' } );
		await page.goto( '/lab-form/?utm_source=news' );
		await expect( page.locator( 'input[name="perflead_referrer"]' ) ).toHaveValue( 'example.org' );
		expect( await value( page, 'perflead_first_page' ) ).toBe( '/lab-form/' );
	} );

	test( 'cuts a long value to 200 characters at most', async ( { page } ) => {
		await page.goto( '/lab-form/?utm_source=' + 'a'.repeat( 500 ) );
		await expect( page.locator( 'input[name="utm_source"]' ) ).not.toHaveValue( '' );
		expect( ( await value( page, 'utm_source' ) ).length ).toBeLessThanOrEqual( 200 );
	} );

	test( 'with no tags only the landing page is filled', async ( { page } ) => {
		await page.goto( '/lab-form/?foo=1' );
		await expect( page.locator( 'input[name="perflead_first_page"]' ) ).toHaveValue( '/lab-form/' );
		for ( const name of [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'perflead_referrer' ] ) {
			expect( await value( page, name ), name ).toBe( '' );
		}
	} );

	test( 'pages without a form of ours load no capture.js', async ( { page } ) => {
		for ( const path of [ '/lab-no-fields/', '/lab-plain/' ] ) {
			const requests: string[] = [];
			page.on( 'request', ( request ) => requests.push( request.url() ) );
			await page.goto( path + '?utm_source=news' );
			expect( requests.filter( ( url ) => url.includes( 'capture.js' ) ), path ).toEqual( [] );
			expect( await page.locator( 'script[src*="capture.js"]' ).count(), path ).toBe( 0 );
			page.removeAllListeners( 'request' );
		}
	} );

	test( 'sets no cookie, asks no other host, and leaves the links alone', async ( { page, context, baseURL, requestUtils } ) => {
		const hosts = new Set< string >();
		page.on( 'request', ( request ) => {
			const url = new URL( request.url() );
			if ( url.protocol.startsWith( 'http' ) ) {
				hosts.add( url.host );
			}
		} );
		const hrefs = () => page.locator( 'a[href]' ).evaluateAll( ( links ) => links.map( ( a ) => a.getAttribute( 'href' ) ) );

		await page.goto( '/lab-form/?utm_source=news' );
		await expect( page.locator( 'input[name="utm_source"]' ) ).toHaveValue( 'news' );
		const withPlugin = await hrefs();
		expect( ( await context.cookies() ).filter( ( c ) => /perflead|utm_/.test( c.name ) ) ).toEqual( [] );
		expect( [ ...hosts ] ).toEqual( [ new URL( baseURL as string ).host ] );

		await setPluginStatus( requestUtils, 'inactive' );
		try {
			await page.goto( '/lab-form/?utm_source=news' );
			expect( await hrefs() ).toEqual( withPlugin );
		} finally {
			await setPluginStatus( requestUtils, 'active' );
		}
	} );

	test( 'sending the form after capture reaches Contact Form 7 with the tag', async ( { page } ) => {
		let posted = '';
		await page.route( '**/contact-forms/*/feedback', async ( route ) => {
			posted = route.request().postData() ?? '';
			await route.continue();
		} );
		await page.goto( '/lab-form/?utm_source=news' );
		await expect( page.locator( 'input[name="utm_source"]' ) ).toHaveValue( 'news' );
		await page.fill( 'input[name="your-name"]', 'Pat' );
		await page.fill( 'input[name="your-email"]', 'pat@example.com' );
		await page.fill( 'textarea[name="your-message"]', 'Hello' );

		const response = page.waitForResponse( '**/contact-forms/*/feedback' );
		await page.click( 'form.wpcf7-form input[type="submit"]' );
		const body = await ( await response ).json();

		expect( [ 'mail_sent', 'mail_failed' ] ).toContain( body.status );
		expect( posted ).toMatch( /name="utm_source"\r?\n\r?\nnews/ );
	} );

	// SPEC §12: with JavaScript off, capture.js never runs, and the form must still work. Contact Form 7
	// 6.2.6 maps mail_sent to the form class `sent` and mail_failed to `failed` (includes/contact-form.php,
	// lines 691-696). Mail may fail in the lab, so either class proves Contact Form 7 accepted the post.
	test( 'with JavaScript off the form still submits through Contact Form 7', async ( { browser, baseURL } ) => {
		const context = await browser.newContext( {
			baseURL,
			javaScriptEnabled: false,
			storageState: { cookies: [], origins: [] },
		} );
		try {
			const page = await context.newPage();
			await page.goto( '/lab-form/?utm_source=news' );
			await page.fill( 'input[name="your-name"]', 'Pat' );
			await page.fill( 'input[name="your-email"]', 'pat@example.com' );
			await page.fill( 'textarea[name="your-message"]', 'Hello' );

			const [ response ] = await Promise.all( [
				page.waitForResponse( ( r ) => r.request().method() === 'POST' ),
				page.click( 'form.wpcf7-form input[type="submit"]' ),
			] );
			expect( response.status() ).toBe( 200 );
			await expect( page.locator( 'form.wpcf7-form' ) ).toHaveClass( /\b(sent|failed)\b/ );
		} finally {
			await context.close();
		}
	} );
} );
