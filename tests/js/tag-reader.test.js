'use strict';
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { readTags } = require( '../../assets/js/capture.js' );

const config = {
	tags: [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content' ],
	max: 200,
};
const location = { hostname: 'shop.test', pathname: '/offer/' };
const read = ( search, referrer = '' ) =>
	readTags( search, referrer, location, config );

test( 'reads the named tags', () => {
	assert.deepEqual( read( '?utm_source=news&utm_medium=email&utm_campaign=spring' ), {
		utm_source: 'news',
		utm_medium: 'email',
		utm_campaign: 'spring',
		perflead_first_page: '/offer/',
	} );
} );

test( 'does not read other names', () => {
	assert.deepEqual( read( '?foo=1' ), { perflead_first_page: '/offer/' } );
} );

test( 'a tag twice gives the first', () => {
	assert.equal( read( '?utm_source=a&utm_source=b' ).utm_source, 'a' );
} );

test( 'caps at 200 characters', () => {
	assert.equal( read( '?utm_source=' + 'a'.repeat( 500 ) ).utm_source.length, 200 );
} );

test( 'strips markup', () => {
	assert.equal( read( '?utm_source=' + encodeURIComponent( '<b>x</b>' ) ).utm_source, 'x' );
} );

test( 'strips control characters', () => {
	assert.equal( read( '?utm_source=%00news%0A' ).utm_source, 'news' );
} );

test( 'an outside referrer gives its host only', () => {
	assert.equal(
		read( '', 'https://example.org/post?x=1' ).perflead_referrer,
		'example.org'
	);
} );

test( 'no referrer for the site itself, empty, invalid or non-http', () => {
	[ 'https://shop.test/a', 'https://SHOP.test/a', '', 'not a url', 'javascript:alert(1)' ].forEach( ( r ) => {
		assert.equal( 'perflead_referrer' in read( '', r ), false, r );
	} );
} );

test( 'a very long referrer still gives only its host', () => {
	const r = 'https://example.org/' + 'a'.repeat( 5000 );
	assert.equal( read( '', r ).perflead_referrer, 'example.org' );
} );

test( 'first page has no query string', () => {
	assert.equal( read( '?utm_source=x' ).perflead_first_page, '/offer/' );
} );
