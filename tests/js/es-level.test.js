'use strict';
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

// SPEC/DECISIONS: capture.js is ES2017. Optional catch binding (`catch {`) is ES2019,
// so it stays out; `catch ( e )` is the form that parses everywhere we ship.
test( 'capture.js uses no optional catch binding (ES2017)', () => {
	const src = fs.readFileSync( path.join( __dirname, '..', '..', 'assets', 'js', 'capture.js' ), 'utf8' );
	const hits = src.split( '\n' ).filter( ( line ) => /catch\s*\{/.test( line ) );
	assert.deepEqual( hits, [] );
} );
