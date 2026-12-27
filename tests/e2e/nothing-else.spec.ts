import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { APIRequestContext, Browser, Locator, Page } from '@playwright/test';
import { wpCli } from './utils/debug-log';
import { setPluginStatus } from './utils/main-flow';

// F5, "nothing else" (SPEC §8, §12; Must never 1, 3, 5): without a form of ours the page is the same
// with the plugin on or off; no page sets a cookie or asks another host; and a page with our form is
// the same for every visitor, so a full-page cache can serve one copy.
const LOGGED_OUT = { cookies: [], origins: [] };
const WITHOUT_OUR_FORM = [ '/', '/lab-plain/', '/lab-no-fields/', '/lab-wpforms-no-fields/' ];

/** The page's HTML, fetched as a logged-out visitor. */
async function html( request: APIRequestContext, path: string, headers: Record< string, string > = {} ): Promise< string > {
	const response = await request.get( path, { headers } );
	expect( response.status(), path ).toBe( 200 );
	return response.text();
}

/**
 * The one normalisation of a page's HTML: WPForms prints the time of the request into every form, as
 * data-token-time and the wpforms[time_token] hidden input (its anti-spam time token), with or without
 * our plugin, so those two values are blanked. Nothing else changes.
 */
function withoutTimeToken( page: string ): string {
	return page
		.replace( /( data-token-time=")\d+(")/g, '$1…$2' )
		.replace( /(name="wpforms\[time_token\]" value=")[^"]*(")/g, '$1…$2' );
}

/**
 * Something each page renders once it is ready, so a test waits for the page itself rather than for
 * a quiet network. The home page lists its one post; the lab pages show their own text or fields.
 */
function renderedMarker( page: Page, path: string ): Locator {
	if ( path === '/' ) {
		return page.getByRole( 'heading', { name: 'Hello world!' } ).first();
	}
	if ( path === '/lab-plain/' ) {
		return page.getByText( 'Text only, no form.' );
	}
	if ( path === '/lab-no-fields/' ) {
		return page.locator( 'input[name="your-name"]' );
	}
	if ( path === '/lab-wpforms-no-fields/' ) {
		return page.locator( 'form.wpforms-form' );
	}
	if ( path.startsWith( '/lab-wpforms/' ) ) {
		return page.locator( '.perflead-perflead_first_page input' );
	}
	return page.locator( 'input[name="perflead_first_page"]' );
}

/** Every URL the browser asks for while loading the page in a fresh logged-out context. */
async function requestedUrls( browser: Browser, baseURL: string, path: string ): Promise< string[] > {
	const context = await browser.newContext( { baseURL, storageState: LOGGED_OUT } );
	try {
		const page = await context.newPage();
		const urls = new Set< string >();
		// The one normalisation: a blob: URL's id is a new random UUID on every load, with or without
		// the plugin (core's emoji loader makes one for its worker), so only its origin is compared.
		page.on( 'request', ( request ) => urls.add( request.url().replace( /^(blob:[^/]+\/\/[^/]+\/).+$/, '$1…' ) ) );
		await page.goto( path );
		await expect( renderedMarker( page, path ) ).toBeAttached();
		return [ ...urls ].sort();
	} finally {
		await context.close();
	}
}

/** Our two script tags: the inline config and capture.js. */
function ourTags( page: string ): { config: string; script: string } {
	const config = page.match( /<script[^>]*id="perflead-capture-js-before"[^>]*>[\s\S]*?<\/script>/ )?.[ 0 ] ?? '';
	const script = page.match( /<script[^>]*id="perflead-capture-js"[^>]*><\/script>/ )?.[ 0 ] ?? '';
	return { config, script };
}

/** Each place the text appears, with some context, so a failure says where. */
function around( page: string, text: string ): string[] {
	const escaped = text.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
	return page.match( new RegExp( `.{0,80}${ escaped }.{0,40}`, 'g' ) ) ?? [];
}

test.describe( 'nothing else (F5)', () => {
	test.use( { storageState: LOGGED_OUT } );

	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		wpCli( 'eval-file wp-content/plugins/performant-lead-source/tests/fixtures/lead-forms.php' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
	} );

	// One normalisation (withoutTimeToken): WPForms' time token is the only value that changes on every request.
	test( 'a page without a form of ours is identical with the plugin active or inactive', async ( { browser, playwright, baseURL, requestUtils } ) => {
		const request = await playwright.request.newContext( { baseURL, storageState: LOGGED_OUT } );
		const load = async () => {
			const result: Record< string, { html: string; urls: string[] } > = {};
			for ( const path of WITHOUT_OUR_FORM ) {
				result[ path ] = { html: withoutTimeToken( await html( request, path ) ), urls: await requestedUrls( browser, baseURL as string, path ) };
			}
			return result;
		};

		try {
			const active = await load();
			await setPluginStatus( requestUtils, 'inactive' );
			const inactive = await load();
			for ( const path of WITHOUT_OUR_FORM ) {
				expect( active[ path ].html, `${ path } HTML` ).toBe( inactive[ path ].html );
				expect( active[ path ].urls, `${ path } requests` ).toEqual( inactive[ path ].urls );
			}
		} finally {
			await setPluginStatus( requestUtils, 'active' );
			await request.dispose();
		}
	} );

	test( 'no page sets a cookie or asks another host', async ( { browser, baseURL } ) => {
		const context = await browser.newContext( { baseURL, storageState: LOGGED_OUT } );
		try {
			const page = await context.newPage();
			const hosts = new Set< string >();
			page.on( 'request', ( request ) => {
				const url = new URL( request.url() );
				if ( url.protocol.startsWith( 'http' ) ) {
					hosts.add( url.host );
				}
			} );
			for ( const path of [ ...WITHOUT_OUR_FORM, '/lab-form/?utm_source=news', '/lab-wpforms/?utm_source=news', '/lab-form-2/' ] ) {
				await page.goto( path );
				await expect( renderedMarker( page, path ) ).toBeAttached();
			}
			await expect( page.locator( 'input[name="perflead_first_page"]' ) ).toHaveValue( '/lab-form-2/' );

			expect( await context.cookies() ).toEqual( [] );
			expect( [ ...hosts ] ).toEqual( [ new URL( baseURL as string ).host ] );
		} finally {
			await context.close();
		}
	} );

	test( 'a page with our form is the same for every visitor', async ( { playwright, baseURL } ) => {
		const request = await playwright.request.newContext( { baseURL, storageState: LOGGED_OUT } );
		try {
			const pages = [
				await html( request, '/lab-form/' ),
				await html( request, '/lab-form/?utm_source=zzqx' ),
				await html( request, '/lab-form/', { Referer: 'https://example.org/post' } ),
			];
			const first = ourTags( pages[ 0 ] );
			expect( first.script ).toContain( 'capture.js' );
			expect( first.config ).toContain( 'window.perflead=' );

			for ( const page of pages ) {
				// Contact Form 7 writes the request URI, query and all, into its form's action attribute
				// (wpcf7_get_request_uri()), with or without our plugin; that one place is not ours to check.
				const rest = page.replace( /(<form action=")[^"]*("[^>]*class="wpcf7-form)/g, '$1$2' );
				expect( around( rest, 'zzqx' ) ).toEqual( [] );
				expect( around( rest, 'example.org' ) ).toEqual( [] );
				expect( ourTags( page ) ).toEqual( first );
			}
		} finally {
			await request.dispose();
		}
	} );
} );
