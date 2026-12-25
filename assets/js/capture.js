/**
 * Lead Source capture script (SPEC §9, components 8 to 11).
 *
 * Plain browser JavaScript, no build step. This file holds Tag_Reader: it reads
 * the address and the referrer and applies the length cap. Reads nothing that
 * the owner did not name, and stores nothing (SPEC §7).
 */
( function () {
	'use strict';

	/**
	 * Strip markup and control characters, trim, cut to `max` code points.
	 * Same order as the server's Submission_Cleaner, so both sides agree.
	 *
	 * @param {string|number} value Raw value.
	 * @param {number}        max   Most code points to keep.
	 * @return {string} The cleaned value.
	 */
	function clean( value, max ) {
		let text = String( value );
		let before;
		// Repeat until stable, so "<scr<b>ipt>" cannot rebuild a tag.
		do {
			before = text;
			text = text.replace( /<[^>]*>/g, '' );
		} while ( text !== before );
		text = text
			.replace( /[<>]/g, '' )
			.replace( /[\u0000-\u001F\u007F]/g, '' )
			.trim();
		return Array.from( text ).slice( 0, max ).join( '' );
	}

	/**
	 * The host of an outside referrer, or '' when there is none.
	 *
	 * @param {string} referrer document.referrer.
	 * @param {Object} location Needs `hostname`.
	 * @return {string} Host name, or ''.
	 */
	function outsideHost( referrer, location ) {
		let url;
		try {
			url = new URL( referrer );
		} catch {
			return '';
		}
		if ( url.protocol !== 'http:' && url.protocol !== 'https:' ) {
			return '';
		}
		if (
			url.hostname.toLowerCase() ===
			String( location.hostname ).toLowerCase()
		) {
			return '';
		}
		return url.hostname;
	}

	/**
	 * Read the tags in the address, the outside referrer and the landing page.
	 *
	 * @param {string} search   location.search.
	 * @param {string} referrer document.referrer.
	 * @param {Object} location Needs `hostname` and `pathname`.
	 * @param {Object} config   `{ tags: string[], max: number }`.
	 * @return {Object} Non-empty cleaned values, keyed by name.
	 */
	function readTags( search, referrer, location, config ) {
		const found = {};
		const params = new URLSearchParams( search );
		const add = ( name, value ) => {
			const text = clean( value, config.max );
			if ( text !== '' ) {
				found[ name ] = text;
			}
		};

		( config.tags || [] ).forEach( ( name ) => {
			const value = params.get( name );
			if ( value !== null ) {
				add( name, value );
			}
		} );
		add( 'perflead_referrer', outsideHost( referrer, location ) );
		add( 'perflead_first_page', location.pathname );
		return found;
	}

	if ( typeof module === 'object' && module.exports ) {
		module.exports = { clean, readTags };
	}
	// In the browser, the run step comes with Field_Filler.
} )();
