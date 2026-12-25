'use strict';
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const path = require( 'node:path' );
const { fill } = require( '../../assets/js/capture.js' );

const SCRIPT = path.resolve( __dirname, '../../assets/js/capture.js' );
const config = {
	names: [ 'utm_source', 'utm_medium', 'perflead_referrer' ],
	tags: [ 'utm_source', 'utm_medium' ],
	max: 200,
};

// A stub root: querySelectorAll returns the inputs given for each selector, and records the query.
function stubRoot( inputs = {} ) {
	const queries = [];
	return {
		queries,
		querySelectorAll( selector ) {
			queries.push( selector );
			return inputs[ selector ] || [];
		},
	};
}

const bySource = 'form input[type="hidden"][name="utm_source"]';
const byClassSource = 'form .perflead-utm_source input[type="hidden"]';
const byReferrer = 'form input[type="hidden"][name="perflead_referrer"]';
const byClassReferrer = 'form .perflead-perflead_referrer input[type="hidden"]';

test( 'fills the named hidden inputs and returns the names it filled, in config order', () => {
	const source = { value: '' };
	const classSource = { value: '' };
	const referrer = { value: '' };
	const root = stubRoot( {
		[ bySource ]: [ source ],
		[ byClassSource ]: [ classSource ],
		[ byReferrer ]: [ referrer ],
	} );

	const filled = fill( root, { perflead_referrer: 'example.org', utm_source: 'news' }, config );

	assert.deepEqual( filled, [ 'utm_source', 'perflead_referrer' ] );
	assert.equal( source.value, 'news' );
	assert.equal( classSource.value, 'news' );
	assert.equal( referrer.value, 'example.org' );
	assert.ok( root.queries.includes( bySource ) );
	assert.ok( root.queries.includes( byClassSource ) );
	assert.ok( root.queries.includes( byReferrer ) );
	assert.ok( root.queries.includes( byClassReferrer ) );
} );

test( 'a name not in config.names is never queried and never returned', () => {
	const root = stubRoot();
	assert.deepEqual( fill( root, { foo: '1' }, config ), [] );
	assert.deepEqual( root.queries, [] );
} );

test( 'an empty value leaves the owner default in place', () => {
	const input = { value: 'owner-default' };
	const root = stubRoot( { [ 'form input[type="hidden"][name="utm_medium"]' ]: [ input ] } );

	assert.deepEqual( fill( root, { utm_medium: '' }, config ), [] );
	assert.equal( input.value, 'owner-default' );
} );

test( 'a name with no matching hidden input is not reported as filled', () => {
	assert.deepEqual( fill( stubRoot(), { utm_medium: 'email' }, config ), [] );
} );

test( 'a value containing markup is set as text on the value property only', () => {
	const input = { value: '' };
	const root = stubRoot( { [ bySource ]: [ input ] } );

	fill( root, { utm_source: '<b>x</b>' }, config );

	assert.equal( input.value, '<b>x</b>' );
	assert.equal( 'innerHTML' in input, false );
} );

// Loads the script the way a browser does, with fake window and document globals.
function loadScript( windowValue, documentValue ) {
	const before = Object.keys( globalThis );
	globalThis.window = windowValue;
	globalThis.document = documentValue;
	const events = [];
	if ( documentValue && ! documentValue.dispatchEvent ) {
		documentValue.dispatchEvent = ( event ) => events.push( event );
	}
	try {
		delete require.cache[ SCRIPT ];
		require( SCRIPT );
	} finally {
		delete globalThis.window;
		delete globalThis.document;
		delete require.cache[ SCRIPT ];
	}
	const added = Object.keys( globalThis ).filter( ( key ) => ! before.includes( key ) );
	return { events, added };
}

test( 'loading under Node with nothing to fill dispatches no event and adds no globals', () => {
	const doc = { readyState: 'complete', querySelectorAll: () => [] };
	const { events, added } = loadScript( { perflead: { names: [ 'utm_source' ], tags: [ 'utm_source' ], max: 200 }, location: { search: '', pathname: '/', hostname: 'shop.test' } }, doc );
	assert.equal( events.length, 0 );
	assert.deepEqual( added, [] );
} );

test( 'loading with a malformed config does nothing, not even a query', () => {
	let queried = false;
	const doc = { readyState: 'complete', querySelectorAll: () => {
		queried = true;
		return [];
	} };
	const { events } = loadScript( { perflead: { names: 'utm_source' }, location: { search: '?utm_source=x', pathname: '/', hostname: 'shop.test' } }, doc );
	assert.equal( queried, false );
	assert.equal( events.length, 0 );
} );

test( 'with a form field present, the run step fills it and fires perflead:filled once with the names', () => {
	const input = { value: '' };
	const doc = {
		readyState: 'complete',
		referrer: '',
		querySelectorAll: ( selector ) => ( selector === bySource ? [ input ] : [] ),
	};
	const { events } = loadScript( { perflead: { names: [ 'utm_source' ], tags: [ 'utm_source' ], max: 200 }, location: { search: '?utm_source=news', pathname: '/offer/', hostname: 'shop.test' } }, doc );
	assert.equal( input.value, 'news' );
	assert.equal( events.length, 1 );
	assert.equal( events[ 0 ].type, 'perflead:filled' );
	assert.deepEqual( events[ 0 ].detail, { fields: [ 'utm_source' ] } );
} );
