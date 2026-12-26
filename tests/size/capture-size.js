#!/usr/bin/env node
/**
 * SPEC §10: the front-end script is at most 3 KB minified. Minifies assets/js/capture.js
 * (or the file given as the argument) with terser, the minifier that @wordpress/scripts
 * already brings in, and fails when the result is over 3000 bytes (the stricter reading
 * of 3 KB). bin/check runs this in the dev stack.
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
// terser is not declared in package.json: it comes with @wordpress/scripts, so this check
// uses that copy and adds no dependency. If it goes missing, the require below throws and
// the step fails loudly (non-zero exit) rather than passing silently.
const { minify } = require( 'terser' );

const BUDGET_BYTES = 3000;
const DEFAULT_FILE = path.join( __dirname, '..', '..', 'assets', 'js', 'capture.js' );

async function main() {
	const file = process.argv[ 2 ] || DEFAULT_FILE;
	const source = fs.readFileSync( file, 'utf8' );
	const { code } = await minify( source, { compress: true, mangle: true } );
	const size = Buffer.byteLength( code, 'utf8' );
	const line = `${ path.basename( file ) } minified ${ size } bytes (budget ${ BUDGET_BYTES })`;
	if ( size > BUDGET_BYTES ) {
		console.error( `FAIL ${ line }` );
		process.exitCode = 1;
		return;
	}
	console.log( `PASS ${ line }` );
}

main().catch( ( error ) => {
	console.error( error );
	process.exitCode = 1;
} );
