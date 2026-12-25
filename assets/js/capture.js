/**
 * Lead Source capture script (SPEC §9, components 8 to 11).
 *
 * Plain browser JavaScript, no build step. This file holds Tag_Reader (reads the
 * address and the referrer, applies the length cap) and Field_Filler (puts the
 * values into the owner's named hidden fields and fires perflead:filled). Reads
 * nothing the owner did not name, and stores nothing (SPEC §7).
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

	/**
	 * Put each value into the hidden inputs named for it: `name="<name>"`, or inside an
	 * element with the class `perflead-<name>`, in a form. Only names in `config.names`
	 * are used, and a name with no value leaves its inputs as they are, so an owner's
	 * default stays when nothing arrived.
	 *
	 * @param {Object} root   Needs `querySelectorAll`.
	 * @param {Object} values Cleaned values from readTags, keyed by name.
	 * @param {Object} config `{ names: string[] }`.
	 * @return {string[]} Names with at least one input filled, in config.names order.
	 */
	function fill( root, values, config ) {
		const filled = [];
		config.names.forEach( ( name ) => {
			const value = Object.prototype.hasOwnProperty.call( values, name )
				? values[ name ]
				: '';
			if ( value === '' ) {
				return;
			}
			const inputs = [
				...root.querySelectorAll(
					`form input[type="hidden"][name="${ name }"]`
				),
				...root.querySelectorAll(
					`form .perflead-${ name } input[type="hidden"]`
				),
			];
			// A property write, never HTML, so a value cannot inject markup.
			inputs.forEach( ( input ) => {
				input.value = value;
			} );
			if ( inputs.length > 0 ) {
				filled.push( name );
			}
		} );
		return filled;
	}

	/**
	 * The browser run: read the tags, fill the fields, announce it once per page view.
	 * Does nothing when the script's config is missing or malformed. Forms added after
	 * this point are not filled (SPEC §7, §11).
	 *
	 * @param {Object} win The window: needs `perflead` and `location`.
	 * @param {Object} doc The document.
	 */
	function run( win, doc ) {
		const config = win.perflead;
		if (
			! config ||
			! Array.isArray( config.names ) ||
			typeof config.max !== 'number'
		) {
			return;
		}
		const start = () => {
			const values = readTags(
				win.location.search,
				doc.referrer,
				win.location,
				config
			);
			const filled = fill( doc, values, config );
			if ( filled.length > 0 ) {
				doc.dispatchEvent(
					new CustomEvent( 'perflead:filled', {
						detail: { fields: filled },
					} )
				);
			}
		};
		if ( doc.readyState !== 'loading' ) {
			start();
		} else {
			doc.addEventListener( 'DOMContentLoaded', start );
		}
	}

	if ( typeof module === 'object' && module.exports ) {
		module.exports = { clean, readTags, fill };
	}
	if ( typeof window !== 'undefined' && typeof document !== 'undefined' ) {
		run( window, document );
	}
} )();
