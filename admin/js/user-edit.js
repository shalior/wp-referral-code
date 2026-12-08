/**
 * WP Referral Code — User Edit & Profile Screen Scripts
 *
 * Handles Select2 user search, referral link copying, and adding/removing
 * referral relations using a native <dialog> confirmation modal.
 *
 * @package WP_Referral_Code
 */
( function ( $ ) {
	'use strict';

	var config = window.WPReferralCode || {};
	var labels = config.labels || {};
	var alertStrings = config.alert || {};
	var confirmedStrings = config.confirmedAlert || {};

	var removeLabel = labels.remove || 'Remove';
	var copyLabel = labels.copy || 'Copy';
	var copiedLabel = labels.copied || 'Copied!';
	var copiedNotice = labels.copiedNotice || 'Referral link copied to clipboard.';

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

		var ok = false;
		try {
			ok = document.execCommand( 'copy' );
		} catch ( err ) {
			ok = false;
		}

		document.body.removeChild( textarea );
		return ok;
	}

	/**
	 * Announces a message to screen readers via wp.a11y.speak when available.
	 *
	 * @param {string} message  Message to announce.
	 * @param {string} priority Priority ('polite' or 'assertive').
	 */
	function speak( message, priority ) {
		if (
			message &&
			window.wp &&
			window.wp.a11y &&
			typeof window.wp.a11y.speak === 'function'
		) {
			window.wp.a11y.speak( message, priority || 'polite' );
		}
	}

	/**
	 * Displays an inline WordPress-styled notice inside the invited users wrapper.
	 *
	 * @param {string} type    Notice type ('success' or 'error').
	 * @param {string} title   Notice heading text.
	 * @param {string} message Optional detail text.
	 */
	function showNotice( type, title, message ) {
		var $wrap = $( '.wrc-invited-users-wrap' );
		if ( ! $wrap.length ) {
			window.alert( message ? title + '\n' + message : title );
			return;
		}

		$wrap.children( '.wrc-user-edit-notice' ).remove();

		var noticeClass =
			type === 'error'
				? 'notice notice-error inline wrc-user-edit-notice'
				: 'notice notice-success inline wrc-user-edit-notice';
		var $notice = $( '<div />', {
			class: noticeClass,
			role: type === 'error' ? 'alert' : 'status',
		} );
		var $p = $( '<p />' );

		if ( title ) {
			$p.append( $( '<strong />' ).text( title ) );
			if ( message && message !== title ) {
				$p.append( document.createTextNode( ' ' + message ) );
			}
		} else if ( message ) {
			$p.text( message );
		}

		$notice.append( $p );
		$wrap.prepend( $notice );

		speak(
			title && message && message !== title
				? title + ' ' + message
				: title || message,
			type === 'error' ? 'assertive' : 'polite'
		);
	}

	/**
	 * Opens a native <dialog> confirmation modal, falling back to window.confirm.
	 *
	 * @param {Object} options Modal text options.
	 * @return {Promise<boolean>} Resolves true if confirmed, false if canceled.
	 */
	function confirmDialog( options ) {
		var title = options.title || 'Confirm';
		var text = options.text || '';
		var confirmText = options.confirmText || 'Confirm';
		var cancelText = options.cancelText || 'Cancel';

		if (
			typeof window.HTMLDialogElement !== 'function' ||
			typeof document.createElement( 'dialog' ).showModal !== 'function'
		) {
			return Promise.resolve(
				window.confirm( text ? title + '\n\n' + text : title )
			);
		}

		return new Promise( function ( resolve ) {
			var dialog = document.createElement( 'dialog' );
			dialog.className = 'wrc-confirm-dialog';
			dialog.setAttribute( 'aria-labelledby', 'wrc-confirm-dialog-title' );

			var heading = document.createElement( 'h3' );
			heading.id = 'wrc-confirm-dialog-title';
			heading.className = 'wrc-confirm-dialog__title';
			heading.textContent = title;
			dialog.appendChild( heading );

			if ( text ) {
				var body = document.createElement( 'p' );
				body.className = 'wrc-confirm-dialog__text';
				body.textContent = text;
				dialog.appendChild( body );
			}

			var actions = document.createElement( 'div' );
			actions.className = 'wrc-confirm-dialog__actions';

			var cancelBtn = document.createElement( 'button' );
			cancelBtn.type = 'button';
			cancelBtn.className = 'button';
			cancelBtn.textContent = cancelText;

			var confirmBtn = document.createElement( 'button' );
			confirmBtn.type = 'button';
			confirmBtn.className = 'button wrc-confirm-dialog__confirm';
			confirmBtn.textContent = confirmText;

			actions.appendChild( cancelBtn );
			actions.appendChild( confirmBtn );
			dialog.appendChild( actions );

			var settled = false;
			function finish( confirmed ) {
				if ( settled ) {
					return;
				}
				settled = true;
				if ( dialog.open ) {
					dialog.close();
				}
				if ( dialog.parentNode ) {
					dialog.parentNode.removeChild( dialog );
				}
				resolve( confirmed );
			}

			cancelBtn.addEventListener( 'click', function () {
				finish( false );
			} );

			confirmBtn.addEventListener( 'click', function () {
				finish( true );
			} );

			dialog.addEventListener( 'cancel', function ( event ) {
				event.preventDefault();
				finish( false );
			} );

			dialog.addEventListener( 'click', function ( event ) {
				if ( event.target === dialog ) {
					finish( false );
				}
			} );

			document.body.appendChild( dialog );
			dialog.showModal();
			cancelBtn.focus();
		} );
	}

	$( function () {
		// Initialize Select2 user search.
		var $searchUserSelect = $( '#wrc-search-user-select' );
		if (
			$searchUserSelect.length &&
			typeof $searchUserSelect.select2 === 'function'
		) {
			var targetUserId =
				parseInt( $searchUserSelect.data( 'user-id' ), 10 ) || 0;
			$searchUserSelect.select2( {
				ajax: {
					url: ajaxurl,
					dataType: 'json',
					delay: 250,
					data: function ( params ) {
						return {
							term: params.term,
							user_id: targetUserId,
							page: params.page || 1,
							action: 'wp_referral_code_search_user_select2',
							nonce: config.nonceSearch || '',
						};
					},
				},
				width: '100%',
				placeholder:
					config.searchPlaceholder ||
					'Search by name, username, or email…',
			} );
		}

		// Copy referral link button.
		var copyTimer = null;
		$( '.wrc-copy-ref-link' ).on( 'click', function () {
			var $btn = $( this );
			var text = $btn.data( 'copy-text' );
			if ( ! text ) {
				return;
			}

			copyText( String( text ) ).then( function ( ok ) {
				if ( ! ok ) {
					return;
				}

				if ( copyTimer ) {
					window.clearTimeout( copyTimer );
				}

				$btn.text( copiedLabel ).addClass( 'is-copied' );
				copyTimer = window.setTimeout( function () {
					$btn.text( copyLabel ).removeClass( 'is-copied' );
					copyTimer = null;
				}, 1500 );

				speak( copiedNotice, 'polite' );
			} );
		} );

		// Remove an invited user relation.
		$( '.wrc-remove-relation' ).on( 'click', function ( event ) {
			event.preventDefault();
			var $button = $( this );
			var userId = $button.data( 'user-id' );
			var referrerId = $button.data( 'referrer-id' );

			confirmDialog( {
				title: alertStrings.title || 'Remove referral relation?',
				text: alertStrings.text || '',
				confirmText: alertStrings.confirmText || removeLabel,
				cancelText: alertStrings.cancelText || 'Cancel',
			} ).then( function ( confirmed ) {
				if ( ! confirmed ) {
					return;
				}

				$button
					.prop( 'disabled', true )
					.html( '<span class="spinner is-active"></span>' );

				$.post(
					ajaxurl,
					{
						action: 'wp_referral_code_delete_user_relation',
						user_id: userId,
						referrer_id: referrerId,
						nonce: config.nonce || '',
					},
					function ( response ) {
						if ( response && response.success ) {
							var $row = $button.closest( '.wrc-invited-user-row' );
							var $list = $row.closest( '.wrc-invited-users-list' );
							$row.remove();

							if (
								$list.length &&
								$list.children( '.wrc-invited-user-row' ).length === 0
							) {
								$list.attr( 'hidden', true );
								$list
									.siblings( '.wrc-empty-state' )
									.removeAttr( 'hidden' );
							}

							showNotice(
								'success',
								confirmedStrings.title || 'Removed',
								confirmedStrings.text || ''
							);
							return;
						}

						$button.prop( 'disabled', false ).text( removeLabel );
						var errMsg =
							response && response.data && response.data.error
								? response.data.error
								: '';
						showNotice(
							'error',
							alertStrings.error || 'Error',
							errMsg
						);
					}
				).fail( function () {
					$button.prop( 'disabled', false ).text( removeLabel );
					showNotice(
						'error',
						alertStrings.error || 'Error',
						''
					);
				} );
			} );
		} );

		// Enable Add User button once a user is selected.
		var $addRelationButton = $( '#wrc-add-rel-button' );
		$addRelationButton.prop( 'disabled', true );

		$searchUserSelect.on( 'select2:select', function ( event ) {
			var userId = event.params.data.id;
			$addRelationButton.prop(
				'disabled',
				String( userId ) === '-1' || ! userId
			);
		} );

		$addRelationButton.on( 'click', function ( event ) {
			event.preventDefault();
			var $button = $( this );
			var referrerId = $button.data( 'referrer-id' );
			var toAddUserId = $searchUserSelect.val();

			if ( ! toAddUserId || String( toAddUserId ) === '-1' ) {
				return;
			}

			$button.prop( 'disabled', true );

			$.post(
				ajaxurl,
				{
					action: 'wp_referral_code_add_user_relation',
					user_id: toAddUserId,
					referrer_id: referrerId,
					nonce: config.nonceAdd || '',
				},
				function ( response ) {
					if ( response && response.success ) {
						window.location.reload();
						return;
					}

					$button.prop( 'disabled', false );
					var errMsg =
						response && response.data && response.data.error
							? response.data.error
							: '';
					showNotice(
						'error',
						alertStrings.error || 'Error',
						errMsg
					);
				}
			).fail( function () {
				$button.prop( 'disabled', false );
				showNotice(
					'error',
					alertStrings.error || 'Error',
					''
				);
			} );
		} );
	} );
} )( jQuery );
