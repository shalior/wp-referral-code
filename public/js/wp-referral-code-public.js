( function () {
	if ( window.wrcCopyInitialized ) {
		return;
	}
	window.wrcCopyInitialized = true;

	function fallbackMessage( action ) {
		var actionKey = action === 'cut' ? 'X' : 'C';
		if ( /iPhone|iPad/i.test( navigator.userAgent ) ) {
			return 'No support :(';
		}
		if ( /Mac/i.test( navigator.userAgent ) ) {
			return 'Press \u2318-' + actionKey + ' to ' + action;
		}
		return 'Press Ctrl-' + actionKey + ' to ' + action;
	}

	function getTooltip( trigger ) {
		var container = trigger.closest( '.wprc-copy-link' );
		return container ? container.querySelector( '.tooltiptext' ) : null;
	}

	function showBoxTooltip( trigger, message ) {
		var tooltip = getTooltip( trigger );
		if ( ! tooltip ) {
			return;
		}
		if ( tooltip._wrcTimer ) {
			clearTimeout( tooltip._wrcTimer );
		}
		tooltip.textContent = message;
		tooltip.classList.add( 'tooltip-visible' );
		tooltip._wrcTimer = setTimeout( function () {
			tooltip.classList.remove( 'tooltip-visible' );
			tooltip.textContent = '';
		}, 1500 );
	}

	function showInlineFeedback( trigger, message ) {
		var feedback = trigger.querySelector( '.wrc-copy-feedback' );
		if ( ! feedback ) {
			return;
		}
		if ( feedback._wrcTimer ) {
			clearTimeout( feedback._wrcTimer );
		}
		feedback.textContent = message;
		feedback.classList.add( 'is-visible' );
		feedback._wrcTimer = setTimeout( function () {
			feedback.classList.remove( 'is-visible' );
			feedback.textContent = '';
		}, 1500 );
	}

	function handleCopyResult( trigger, message ) {
		if ( trigger.classList.contains( 'wrc-copy-on-click' ) ) {
			showInlineFeedback( trigger, message );
		} else {
			showBoxTooltip( trigger, message );
		}
	}

	if ( typeof ClipboardJS === 'function' ) {
		var clipboard = new ClipboardJS( '.btn-copy, .wrc-copy-on-click' );

		clipboard.on( 'success', function ( event ) {
			var copiedText = event.trigger.getAttribute( 'data-copied-text' ) || 'Copied!';
			handleCopyResult( event.trigger, copiedText );
		} );

		clipboard.on( 'error', function ( event ) {
			handleCopyResult( event.trigger, fallbackMessage( event.action ) );
		} );
	}
}() );
