import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { BrowserContext, Page } from '@playwright/test';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';
import { testsCli, wpCli } from './utils/debug-log';
import { setPluginStatus } from './utils/main-flow';

// F4 and P2 (SPEC §8, §12): with the WP Consent API off, or on without `statistics` granted, the tags
// live for one page view only; with it granted they are kept under one sessionStorage key, first seen
// wins; consent given after load saves, consent withdrawn removes. Never a cookie of ours (Must never 1).
const CONSENT_API = 'wp-consent-api/wp-consent-api';
const KEY = 'perflead';

async function setConsentApi( requestUtils: RequestUtils, status: 'active' | 'inactive' ): Promise< void > {
	await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ CONSENT_API }`, data: { status } } );
}

/** The test-only consent tool (tests/e2e/fixtures/consent-type.php): consent type `optin`. */
function consentType( on: boolean ): void {
	testsCli(
		on
			? 'mkdir -p wp-content/mu-plugins && cp wp-content/plugins/performant-lead-source/tests/e2e/fixtures/consent-type.php wp-content/mu-plugins/perflead-consent-type.php'
			: 'rm -f wp-content/mu-plugins/perflead-consent-type.php'
	);
}

const source = ( page: Page ) => page.locator( 'form.wpcf7-form input[name="utm_source"]' );

/**
 * Open a lab page and wait for capture.js to have run: it always fills the landing page, which is this
 * page, or the stored one when the tags come from storage.
 */
async function open( page: Page, path: string, firstPage = new URL( path, 'http://x' ).pathname ): Promise< void > {
	await page.goto( path );
	await expect( page.locator( 'form.wpcf7-form input[name="perflead_first_page"]' ) ).toHaveValue( firstPage );
}

// Core's emoji loader (wp-includes/js/wp-emoji-loader.js) caches its feature test in sessionStorage under
// this key on every front-end page, with or without our plugin. It is core's, not ours, so it is the one key left out.
const CORE_KEYS = [ 'wpEmojiSettingsSupports' ];

const storage = ( page: Page ) =>
	page.evaluate( ( skip ) => ( {
		session: Object.keys( sessionStorage ).filter( ( key ) => ! skip.includes( key ) ),
		local: Object.keys( localStorage ).filter( ( key ) => ! skip.includes( key ) ),
		cookie: document.cookie,
		stored: sessionStorage.getItem( 'perflead' ),
	} ), CORE_KEYS );

/** No cookie at all, or only the WP Consent API's own `wp_consent_*` ones that wp_set_consent writes. */
async function expectNoCookieOfOurs( context: BrowserContext ): Promise< void > {
	const names = ( await context.cookies() ).map( ( c ) => c.name );
	expect( names.filter( ( name ) => ! name.startsWith( 'wp_consent_' ) ) ).toEqual( [] );
}

/** Cases 1 to 3: fills for this page view, stores nothing anywhere, the next form page gets nothing. */
async function expectPageViewOnly( page: Page, context: BrowserContext ): Promise< void > {
	await open( page, '/lab-form/?utm_source=news' );
	await expect( source( page ) ).toHaveValue( 'news' );
	expect( await storage( page ) ).toEqual( { session: [], local: [], cookie: '', stored: null } );
	expect( await context.cookies() ).toEqual( [] );

	await open( page, '/lab-form-2/' );
	await expect( source( page ) ).toHaveValue( '' );
	expect( await storage( page ) ).toEqual( { session: [], local: [], cookie: '', stored: null } );
}

/** What wp_set_consent does in the visitor's page (the WP Consent API's own function). */
const setConsent = ( page: Page, value: 'allow' | 'deny' ) =>
	page.evaluate( ( v ) => ( window as unknown as { wp_set_consent: ( c: string, v: string ) => void } ).wp_set_consent( 'statistics', v ), value );

test.describe( 'F4: consent with the WP Consent API on and off', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		wpCli( 'eval-file wp-content/plugins/performant-lead-source/tests/fixtures/lead-forms.php' );
		// CI's stack has internet; a local stack gets it from the dev tools (factory#1171). Installed, not active.
		wpCli( 'plugin is-installed wp-consent-api || wp plugin install wp-consent-api' );
		consentType( false );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		consentType( false );
		await setConsentApi( requestUtils, 'inactive' );
	} );

	test( '1. API inactive: this page view only, nothing stored', async ( { page, context, requestUtils } ) => {
		await setConsentApi( requestUtils, 'inactive' );
		await expectPageViewOnly( page, context );
	} );

	test.describe( 'with the WP Consent API active', () => {
		test.beforeAll( async ( { requestUtils } ) => {
			await setConsentApi( requestUtils, 'active' );
		} );

		test.afterEach( () => consentType( false ) );

		test( '2. no consent type (no consent tool): this page view only', async ( { page, context } ) => {
			await expectPageViewOnly( page, context );
		} );

		test( '3. consent tool, statistics not granted: this page view only', async ( { page, context } ) => {
			consentType( true );
			await expectPageViewOnly( page, context );
		} );

		test( '4. granted before arrival: one key, the next form fills from it, first seen wins', async ( { page, context } ) => {
			consentType( true );
			await page.goto( '/' );
			await setConsent( page, 'allow' );

			await open( page, '/lab-form/?utm_source=news' );
			await expect( source( page ) ).toHaveValue( 'news' );
			const first = await storage( page );
			expect( first.session ).toEqual( [ KEY ] );
			expect( first.local ).toEqual( [] );
			expect( JSON.parse( first.stored as string ).utm_source ).toBe( 'news' );

			await open( page, '/lab-form-2/', '/lab-form/' );
			await expect( source( page ) ).toHaveValue( 'news' );

			await open( page, '/lab-form/?utm_source=later' );
			await expect( source( page ) ).toHaveValue( 'news' );
			expect( ( await storage( page ) ).stored ).toBe( first.stored );
			await expectNoCookieOfOurs( context );
		} );

		test( '5. granted after load: the key is written from that moment', async ( { page, context } ) => {
			consentType( true );
			await open( page, '/lab-form/?utm_source=news' );
			expect( ( await storage( page ) ).session ).toEqual( [] );

			await setConsent( page, 'allow' );
			const after = await storage( page );
			expect( after.session ).toEqual( [ KEY ] );
			expect( JSON.parse( after.stored as string ).utm_source ).toBe( 'news' );
			await expectNoCookieOfOurs( context );
		} );

		test( '6. withdrawn: the key is removed', async ( { page, context } ) => {
			consentType( true );
			await page.goto( '/' );
			await setConsent( page, 'allow' );
			await open( page, '/lab-form/?utm_source=news' );
			expect( ( await storage( page ) ).session ).toEqual( [ KEY ] );

			await setConsent( page, 'deny' );
			expect( await storage( page ) ).toMatchObject( { session: [], local: [], stored: null } );
			await expectNoCookieOfOurs( context );
		} );

		test( "the WP Consent API's script comes before ours", async ( { page } ) => {
			await open( page, '/lab-form/?utm_source=news' );
			const sources = await page.locator( 'script[src]' ).evaluateAll( ( tags ) => tags.map( ( s ) => s.getAttribute( 'src' ) ?? '' ) );
			const api = sources.findIndex( ( src ) => src.includes( '/wp-consent-api/' ) );
			const ours = sources.findIndex( ( src ) => src.includes( '/performant-lead-source/assets/js/capture.js' ) );
			expect( api, 'wp-consent-api script' ).toBeGreaterThanOrEqual( 0 );
			expect( ours, 'capture.js' ).toBeGreaterThan( api );
		} );
	} );
} );
