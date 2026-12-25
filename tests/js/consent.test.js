'use strict';
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { mayStore, run } = require( '../../assets/js/capture.js' );

const config = { names: [ 'utm_source', 'utm_medium' ], tags: [ 'utm_source', 'utm_medium' ], max: 200 };
const sel = 'form input[type="hidden"][name="utm_source"]';

function stubStorage( initial = {}, throws = false ) {
	const data = { ...initial };
	const guard = () => {
		if ( throws ) {
			throw new Error( 'refused' );
		}
	};
	return {
		data,
		getItem: ( k ) => ( guard(), k in data ? data[ k ] : null ),
		setItem: ( k, v ) => ( guard(), void ( data[ k ] = String( v ) ) ),
		removeItem: ( k ) => ( guard(), void delete data[ k ] ),
	};
}

function setup( { storage, consent = 'optin', allowed = true, search = '?utm_source=second' } ) {
	const input = { value: '' };
	const listeners = {};
	let cookieWrites = 0;
	const doc = {
		readyState: 'complete',
		referrer: '',
		querySelectorAll: ( s ) => ( s === sel ? [ input ] : [] ),
		dispatchEvent: () => true,
		addEventListener: ( n, f ) => ( listeners[ n ] = f ),
	};
	Object.defineProperty( doc, 'cookie', { set: () => cookieWrites++, get: () => '' } );
	const win = {
		perflead: config,
		location: { search, pathname: '/', hostname: 'shop.test' },
		sessionStorage: storage,
	};
	if ( consent !== null ) {
		win.wp_consent_type = consent;
		win.wp_has_consent = () => win.allowed;
		win.allowed = allowed;
	}
	return { win, doc, input, listeners, cookies: () => cookieWrites };
}

test( 'mayStore: false without wp_has_consent', () => {
	assert.equal( mayStore( {} ), false );
} );
test( 'mayStore: false when the API reports true but no consent type is set', () => {
	assert.equal( mayStore( { wp_has_consent: () => true, wp_consent_type: '' } ), false );
} );
test( 'mayStore: false with type optin and statistics refused', () => {
	assert.equal( mayStore( { wp_has_consent: () => false, wp_consent_type: 'optin' } ), false );
} );
test( 'mayStore: true with type optin and statistics allowed; fallback type counts', () => {
	assert.equal( mayStore( { wp_has_consent: () => true, wp_consent_type: 'optin' } ), true );
	assert.equal( mayStore( { wp_has_consent: () => true, wp_fallback_consent_type: 'optin' } ), true );
} );

test( 'no consent: writes nothing and removes an existing key', () => {
	const storage = stubStorage( { perflead: '{"utm_source":"old"}' } );
	const s = setup( { storage, allowed: false } );
	run( s.win, s.doc );
	assert.deepEqual( storage.data, {} );
	assert.equal( s.input.value, 'second' );
	assert.equal( s.cookies(), 0 );
} );

test( 'consent, no key: writes one key holding the cleaned values', () => {
	const storage = stubStorage();
	const s = setup( { storage, search: '?utm_source=%3Cb%3Eweb%3C/b%3E' } );
	run( s.win, s.doc );
	assert.deepEqual( Object.keys( storage.data ), [ 'perflead' ] );
	assert.equal( storage.data.perflead.includes( '"utm_source":"web"' ), true );
	assert.equal( s.cookies(), 0 );
} );

test( 'first seen wins: stored value fills and the key is unchanged', () => {
	const stored = '{"utm_source":"first"}';
	const storage = stubStorage( { perflead: stored } );
	const s = setup( { storage } );
	run( s.win, s.doc );
	assert.equal( s.input.value, 'first' );
	assert.equal( storage.data.perflead, stored );
} );

test( 'stored values are cleaned again on load', () => {
	const storage = stubStorage( { perflead: JSON.stringify( { utm_source: '<i>x</i>' + 'a'.repeat( 500 ), other: 'z' } ) } );
	const s = setup( { storage } );
	run( s.win, s.doc );
	assert.equal( s.input.value.length, 200 );
	assert.equal( s.input.value.includes( '<' ), false );
} );

test( 'invalid JSON is no record', () => {
	const storage = stubStorage( { perflead: '{nope' } );
	const s = setup( { storage } );
	run( s.win, s.doc );
	assert.equal( s.input.value, 'second' );
} );

test( 'storage that throws: memory-only filling, no error', () => {
	const s = setup( { storage: stubStorage( {}, true ) } );
	assert.doesNotThrow( () => run( s.win, s.doc ) );
	assert.equal( s.input.value, 'second' );
} );

test( 'consent change: allow writes, deny removes', () => {
	const storage = stubStorage();
	const s = setup( { storage, allowed: false } );
	run( s.win, s.doc );
	assert.deepEqual( storage.data, {} );
	s.win.allowed = true;
	s.listeners.wp_listen_for_consent_change( { detail: { statistics: 'allow' } } );
	assert.equal( JSON.parse( storage.data.perflead ).utm_source, 'second' );
	s.listeners.wp_listen_for_consent_change( { detail: { statistics: 'deny' } } );
	assert.deepEqual( storage.data, {} );
	assert.equal( s.cookies(), 0 );
} );
