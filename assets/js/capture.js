/**
 * Lead Source capture script (SPEC §9, components 8 to 11).
 *
 * Plain browser JavaScript, no build step. This file holds Tag_Reader (reads the
 * address and the referrer, applies the length cap) and Field_Filler (puts the
 * values into the owner's named hidden fields and fires perflead:filled), plus
 * Consent_Gate (may we store?) and Session_Store (one sessionStorage key). Reads
 * nothing the owner did not name; stores nothing before a consent signal (SPEC §7).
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
			// eslint-disable-next-line no-unused-vars -- ES2017: no optional catch binding; the error is not needed here.
		} catch ( ignored ) {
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
	 * element with the class `perflead-<name>`, in a form; also an empty text input inside
	 * such an element (WPForms, F6). Only names in `config.names` are used, and a name
	 * with no value leaves its inputs as they are, so an owner's default stays when
	 * nothing arrived.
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
				// A text input only when empty, so a visitor's edit or an owner's default stays.
				...[
					...root.querySelectorAll(
						`form .perflead-${ name } input[type="text"]`
					),
				].filter( ( input ) => input.value === '' ),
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

	const STORE_KEY = 'perflead';

	/**
	 * May we store? Only when the WP Consent API is present, a consent tool has set a
	 * type (without one the API reports true, which is not a visitor's signal), and
	 * the visitor allows the statistics category.
	 *
	 * @param {Object} win The window.
	 * @return {boolean} True when storing is allowed.
	 */
	function mayStore( win ) {
		try {
			return (
				typeof win.wp_has_consent === 'function' &&
				!! ( win.wp_consent_type || win.wp_fallback_consent_type ) &&
				win.wp_has_consent( 'statistics' ) === true
			);
			// eslint-disable-next-line no-unused-vars -- ES2017: no optional catch binding; the error is not needed here.
		} catch ( ignored ) {
			return false;
		}
	}

	/**
	 * Read the stored record: only configured names, each cleaned again.
	 *
	 * @param {Object} storage sessionStorage.
	 * @param {Object} config  `{ names: string[], max: number }`.
	 * @return {Object|null} Cleaned values, or null when there is no usable record.
	 */
	function load( storage, config ) {
		try {
			const data = JSON.parse( storage.getItem( STORE_KEY ) );
			if ( ! data || typeof data !== 'object' || Array.isArray( data ) ) {
				return null;
			}
			const values = {};
			config.names.forEach( ( name ) => {
				if (
					Object.prototype.hasOwnProperty.call( data, name ) &&
					typeof data[ name ] === 'string'
				) {
					const text = clean( data[ name ], config.max );
					if ( text !== '' ) {
						values[ name ] = text;
					}
				}
			} );
			return values;
			// eslint-disable-next-line no-unused-vars -- ES2017: no optional catch binding; the error is not needed here.
		} catch ( ignored ) {
			return null;
		}
	}

	/**
	 * Write the record when none exists yet (first seen wins).
	 *
	 * @param {Object} storage sessionStorage.
	 * @param {Object} values  Cleaned values.
	 */
	function save( storage, values ) {
		try {
			if (
				Object.keys( values ).length > 0 &&
				storage.getItem( STORE_KEY ) === null
			) {
				storage.setItem( STORE_KEY, JSON.stringify( values ) );
			}
			// eslint-disable-next-line no-unused-vars -- ES2017: no optional catch binding; the error is not needed here.
		} catch ( ignored ) {
			// Storage refused: memory only.
		}
	}

	/**
	 * Remove the record.
	 *
	 * @param {Object} storage sessionStorage.
	 */
	function remove( storage ) {
		try {
			storage.removeItem( STORE_KEY );
			// eslint-disable-next-line no-unused-vars -- ES2017: no optional catch binding; the error is not needed here.
		} catch ( ignored ) {
			// Storage refused: nothing to remove.
		}
	}

	/**
	 * The storage object, or undefined when the browser refuses access to it.
	 *
	 * @param {Object} win The window.
	 * @return {Object|undefined} sessionStorage.
	 */
	function storageOf( win ) {
		try {
			return win.sessionStorage;
			// eslint-disable-next-line no-unused-vars -- ES2017: no optional catch binding; the error is not needed here.
		} catch ( ignored ) {
			return undefined;
		}
	}

	/**
	 * The values to fill: the stored record when consent allows and one exists, else
	 * this page's tags (saved first when consent allows).
	 *
	 * @param {Object} win     The window.
	 * @param {Object} current This page's values.
	 * @param {Object} config  The script config.
	 * @return {Object} Values to fill.
	 */
	function valuesToUse( win, current, config ) {
		const storage = storageOf( win );
		if ( ! mayStore( win ) ) {
			remove( storage );
			return current;
		}
		const stored = load( storage, config );
		if ( stored === null ) {
			save( storage, current );
			return current;
		}
		return stored;
	}

	/**
	 * Follow a later consent change: save on allow, remove on deny.
	 *
	 * @param {Object} win     The window.
	 * @param {Object} doc     The document.
	 * @param {Object} current This page's values.
	 */
	function watchConsent( win, doc, current ) {
		if ( typeof win.wp_has_consent !== 'function' ) {
			return;
		}
		doc.addEventListener( 'wp_listen_for_consent_change', ( event ) => {
			const answer = event && event.detail && event.detail.statistics;
			if ( answer === 'allow' && mayStore( win ) ) {
				save( storageOf( win ), current );
			} else if ( answer === 'deny' ) {
				remove( storageOf( win ) );
			}
		} );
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
			const current = readTags(
				win.location.search,
				doc.referrer,
				win.location,
				config
			);
			const values = valuesToUse( win, current, config );
			watchConsent( win, doc, current );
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
		module.exports = {
			clean,
			readTags,
			fill,
			mayStore,
			load,
			save,
			remove,
			run,
		};
	}
	if ( typeof window !== 'undefined' && typeof document !== 'undefined' ) {
		run( window, document );
	}
} )();
