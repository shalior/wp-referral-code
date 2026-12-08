/**
 * WP Referral Code — Admin Settings Page Scripts
 *
 * Handles row-click shortcode copying and live referral link preview.
 *
 * @package WP_Referral_Code
 */
( function () {
	'use strict';

	var config = window.wrcSettings || {};
	var copiedLabel = config.copiedLabel || 'Copied!';
	var copiedNotice = config.copiedNotice || 'Shortcode copied to clipboard.';
	var sampleCodePool = config.sampleCode || 'a7x9k2m4p8';
	var rowTimers = new WeakMap();

	/**
	 * Copies text to the clipboard with a fallback for non-secure contexts.
	 *
	 * @param {string} text Text to copy.
	 * @return {Promise<boolean>} Whether copy succeeded.
	 */
	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard
				.writeText( text )
				.then( function () {
					return true;
				} )
				.catch( function () {
					return fallbackCopy( text );
				} );
		}

		return Promise.resolve( fallbackCopy( text ) );
	}

	/**
	 * Fallback copy using a temporary textarea.
	 *
	 * @param {string} text Text to copy.
	 * @return {boolean} Whether copy succeeded.
	 */
	function fallbackCopy( text ) {
		var textarea = document.createElement( 'textarea' );
		textarea.value = text;
		textarea.setAttribute( 'readonly', '' );
		textarea.style.position = 'fixed';
		textarea.style.opacity = '0';
		textarea.style.pointerEvents = 'none';
		document.body.appendChild( textarea );
		textarea.select();

		var success = false;
		try {
			success = document.execCommand( 'copy' );
		} catch ( e ) {
			success = false;
		}

		document.body.removeChild( textarea );
		return success;
	}

	/**
	 * Shows temporary copied feedback on the clicked row.
	 *
	 * @param {HTMLElement} row Table row element.
	 */
	function showCopiedFeedback( row ) {
		var existingTimer = rowTimers.get( row );
		if ( existingTimer ) {
			window.clearTimeout( existingTimer );
		}

		var badge = row.querySelector( '.wrc-copied-badge' );
		if ( badge ) {
			badge.textContent = copiedLabel;
		}
		row.classList.add( 'is-copied' );

		var timer = window.setTimeout( function () {
			row.classList.remove( 'is-copied' );
			if ( badge ) {
				badge.textContent = '';
			}
			rowTimers.delete( row );
		}, 1500 );

		rowTimers.set( row, timer );

		if ( window.wp && window.wp.a11y && typeof window.wp.a11y.speak === 'function' ) {
			window.wp.a11y.speak( copiedNotice, 'polite' );
		}
	}

	/**
	 * Initializes row-click and keyboard handlers for copying shortcodes.
	 */
	function initShortcodeCopy() {
		var table = document.querySelector( '.wrc-shortcodes-table' );
		if ( ! table ) {
			return;
		}

		function copyRowShortcode( row ) {
			var shortcodeEl = row.querySelector( '.wrc-shortcode' );
			var text = row.dataset.shortcode || ( shortcodeEl ? shortcodeEl.textContent.trim() : '' );

			if ( ! text ) {
				return;
			}

			copyText( text ).then( function ( ok ) {
				if ( ok ) {
					showCopiedFeedback( row );
				}
			} );
		}

		table.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'details, a, button' ) ) {
				return;
			}

			var selection = window.getSelection ? window.getSelection().toString() : '';
			if ( selection ) {
				return;
			}

			var row = event.target.closest( '.wrc-shortcode-row' );
			if ( ! row ) {
				return;
			}

			copyRowShortcode( row );
		} );

		table.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' !== event.key && ' ' !== event.key ) {
				return;
			}

			var codeEl = event.target.closest( '.wrc-shortcode' );
			if ( ! codeEl ) {
				return;
			}

			var row = codeEl.closest( '.wrc-shortcode-row' );
			if ( ! row ) {
				return;
			}

			event.preventDefault();
			copyRowShortcode( row );
		} );
	}

	/**
	 * Live-updates the example referral link preview as settings are edited.
	 */
	function initLinkPreview() {
		var previewEl = document.getElementById( 'wrc-ref-link-preview' );
		var urlInput = document.getElementById( 'register_url' );
		var lengthInput = document.getElementById( 'code_length' );

		if ( ! previewEl || ! urlInput ) {
			return;
		}

		var queryVar = previewEl.dataset.queryVar || 'ref';

		function updatePreview() {
			var rawUrl = urlInput.value.trim();
			if ( ! rawUrl ) {
				return;
			}

			var length = lengthInput ? parseInt( lengthInput.value, 10 ) : 6;
			if ( isNaN( length ) || length < 3 || length > 10 ) {
				length = 6;
			}

			var sampleCode = sampleCodePool.slice( 0, length );

			try {
				var parsed = new URL( rawUrl );
				parsed.searchParams.set( queryVar, sampleCode );
				previewEl.textContent = parsed.toString();
			} catch ( e ) {
				// Keep the last valid preview while the user is typing an incomplete URL.
			}
		}

		urlInput.addEventListener( 'input', updatePreview );
		if ( lengthInput ) {
			lengthInput.addEventListener( 'input', updatePreview );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initShortcodeCopy();
		initLinkPreview();
	} );
} )();
