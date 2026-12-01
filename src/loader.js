/**
 * Holiday Snow loader: decides in the visitor's browser whether the snow shows, then loads it.
 *
 * The page may come from a cache and be days old, so the season is checked here against
 * today's date. The stylesheet and the snow script are added only once the snow will show.
 * The loader also holds the button that lets a visitor turn the snow off.
 */
( function () {
	const host = document.getElementById( 'a8csp-holiday-snow' );
	if (
		! host ||
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
	) {
		return;
	}

	const { season, smallScreens, stylesheet, script, toggle, labels } =
		JSON.parse( host.dataset.config );

	// Checked here, not on the server, so it holds for a cached page too.
	if (
		smallScreens === 'hide' &&
		window.matchMedia( '(max-width: 600px)' ).matches
	) {
		return;
	}

	if ( season ) {
		const now = new Date();
		const today =
			String( now.getMonth() + 1 ).padStart( 2, '0' ) +
			'-' +
			String( now.getDate() ).padStart( 2, '0' );
		// A season that runs over the new year starts later in the year than it ends.
		const inSeason =
			season.start <= season.end
				? today >= season.start && today <= season.end
				: today >= season.start || today <= season.end;
		if ( ! inSeason ) {
			return;
		}
	}

	// The visitor's choice to turn the snow off, kept in their browser.
	const STORE = 'a8csp-holiday-snow-off';
	const isOff = () => {
		try {
			return window.localStorage.getItem( STORE ) === '1';
		} catch {
			return false;
		}
	};
	const remember = ( off ) => {
		try {
			if ( off ) {
				window.localStorage.setItem( STORE, '1' );
			} else {
				window.localStorage.removeItem( STORE );
			}
		} catch {
			// Storage is blocked: the choice lasts for this page only.
		}
	};

	const start = () => {
		host.classList.remove( 'is-off' );
		const engine = document.createElement( 'script' );
		engine.src = script;
		document.body.appendChild( engine );
	};
	const stop = () => {
		host.classList.add( 'is-off' );
		host.dispatchEvent(
			new window.CustomEvent( 'a8csp-holiday-snow-stop' )
		);
	};

	/**
	 * Add the button that turns the snow off and on.
	 */
	function addToggle() {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'a8csp-holiday-snow-toggle';
		button.innerHTML =
			'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.7 9.7L3.3 14.3M14.3 3.3L9.7 20.7M5.6 5.6l12.8 12.8"/></svg>';

		const describe = () => {
			const off = host.classList.contains( 'is-off' );
			button.classList.toggle( 'is-off', off );
			button.setAttribute( 'aria-label', off ? labels.on : labels.off );
			button.title = off ? labels.on : labels.off;
		};
		button.addEventListener( 'click', () => {
			const off = ! host.classList.contains( 'is-off' );
			remember( off );
			if ( off ) {
				stop();
			} else {
				start();
			}
			describe();
		} );

		describe();
		document.body.appendChild( button );
	}

	// With the class, the stylesheet lays the host out for the canvas, not as the CSS snow.
	host.classList.add( 'is-interactive' );
	if ( isOff() ) {
		host.classList.add( 'is-off' );
	}

	// The snow script measures the host, so it waits for the stylesheet.
	const sheet = document.createElement( 'link' );
	sheet.rel = 'stylesheet';
	sheet.href = stylesheet;
	sheet.addEventListener( 'load', () => {
		if ( toggle ) {
			addToggle();
		}
		if ( ! host.classList.contains( 'is-off' ) ) {
			start();
		}
	} );
	document.head.appendChild( sheet );
} )();
