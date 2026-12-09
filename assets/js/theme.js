/**
 * Advercio News Portal Theme — global behaviour.
 * Cached-page date fix, drawer menu, search panel, keyboard-operable submenus, copy-link button.
 */
( function () {
	'use strict';

	var i18n = ( window.advercioNP && window.advercioNP.i18n ) || {};

	/* Top-bar date: correct a page served from a full-page cache after midnight. */
	var topDate = document.querySelector( '.anp-topbar__date time[data-anp-upcoming]' );
	if ( topDate ) {
		try {
			var offset = parseInt( topDate.getAttribute( 'data-anp-offset' ), 10 ) || 0;
			var today = new Date( Date.now() + offset * 1000 ).toISOString().slice( 0, 10 );
			var upcoming = JSON.parse( topDate.getAttribute( 'data-anp-upcoming' ) || '{}' );
			if ( today !== topDate.getAttribute( 'datetime' ) && upcoming[ today ] ) {
				topDate.textContent = upcoming[ today ];
				topDate.setAttribute( 'datetime', today );
			}
		} catch ( err ) {}
	}

	/* Search panel ------------------------------------------------------- */
	var searchBtn = document.querySelector( '[data-anp-search-toggle]' );
	var searchPanel = document.getElementById( 'anp-search-panel' );
	if ( searchBtn && searchPanel ) {
		searchBtn.addEventListener( 'click', function () {
			var open = searchPanel.hasAttribute( 'hidden' );
			searchPanel.toggleAttribute( 'hidden', ! open );
			searchBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				var input = searchPanel.querySelector( 'input[type="search"]' );
				if ( input ) {
					input.focus();
				}
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! searchPanel.hasAttribute( 'hidden' ) ) {
				searchPanel.setAttribute( 'hidden', '' );
				searchBtn.setAttribute( 'aria-expanded', 'false' );
				searchBtn.focus();
			}
		} );
	}

	/* Drawer ------------------------------------------------------------- */
	var drawer = document.getElementById( 'anp-drawer' );
	var openers = document.querySelectorAll( '[data-anp-drawer-open]' );
	var lastFocus = null;

	function focusables() {
		return drawer.querySelectorAll( 'a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])' );
	}

	function openDrawer( trigger ) {
		lastFocus = trigger || document.activeElement;
		drawer.removeAttribute( 'hidden' );
		document.body.classList.add( 'anp-drawer-open' );
		openers.forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', 'true' );
		} );
		var first = drawer.querySelector( '[data-anp-drawer-close].anp-icon-btn' );
		if ( first ) {
			first.focus();
		}
	}

	function closeDrawer() {
		drawer.setAttribute( 'hidden', '' );
		document.body.classList.remove( 'anp-drawer-open' );
		openers.forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', 'false' );
		} );
		if ( lastFocus ) {
			lastFocus.focus();
		}
	}

	if ( drawer ) {
		openers.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				openDrawer( b );
			} );
		} );
		drawer.querySelectorAll( '[data-anp-drawer-close]' ).forEach( function ( el ) {
			el.addEventListener( 'click', closeDrawer );
		} );
		drawer.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				closeDrawer();
				return;
			}
			if ( 'Tab' !== e.key ) {
				return;
			}
			var items = focusables();
			if ( ! items.length ) {
				return;
			}
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );
		window.matchMedia( '(min-width: 768px)' ).addEventListener( 'change', function ( mq ) {
			if ( mq.matches && ! drawer.hasAttribute( 'hidden' ) ) {
				closeDrawer();
			}
		} );
	}

	/* Submenus ------------------------------------------------------------ */
	function closeSubmenus( except ) {
		document.querySelectorAll( '.anp-menu li.is-open' ).forEach( function ( li ) {
			if ( except && li.contains( except ) ) {
				return;
			}
			li.classList.remove( 'is-open' );
			var t = li.querySelector( ':scope > .anp-submenu-toggle' );
			if ( t ) {
				t.setAttribute( 'aria-expanded', 'false' );
			}
		} );
	}

	document.querySelectorAll( '.anp-submenu-toggle' ).forEach( function ( toggle ) {
		toggle.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			var li = toggle.closest( 'li' );
			var open = ! li.classList.contains( 'is-open' );
			closeSubmenus( li );
			li.classList.toggle( 'is-open', open );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '.anp-menu' ) ) {
			closeSubmenus();
		}
	} );
	document.querySelectorAll( '.anp-menu' ).forEach( function ( menu ) {
		menu.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key ) {
				return;
			}
			var li = e.target.closest( 'li.is-open' ) || ( e.target.closest( '.sub-menu' ) || {} ).parentElement;
			if ( li ) {
				li.classList.remove( 'is-open' );
				var t = li.querySelector( ':scope > .anp-submenu-toggle' );
				if ( t ) {
					t.setAttribute( 'aria-expanded', 'false' );
					t.focus();
				}
			}
		} );
		menu.addEventListener( 'focusout', function ( e ) {
			if ( ! menu.contains( e.relatedTarget ) ) {
				closeSubmenus();
			}
		} );
	} );

	/* Mobile category bar: keep the active item in view ---------------------- */
	var activeCat = document.querySelector( '.anp-catbar__menu .is-active, .anp-catbar__menu .current-menu-item' );
	if ( activeCat && activeCat.scrollIntoView ) {
		var bar = activeCat.parentElement;
		bar.scrollLeft = activeCat.offsetLeft - 12;
	}

	/* Copy link ------------------------------------------------------------- */
	document.querySelectorAll( '[data-anp-copy]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var url = btn.getAttribute( 'data-anp-copy' );
			var done = function () {
				btn.classList.add( 'is-copied' );
				btn.setAttribute( 'title', i18n.copied || 'Copied' );
				window.setTimeout( function () {
					btn.classList.remove( 'is-copied' );
				}, 1800 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( done );
			} else {
				window.prompt( '', url );
			}
		} );
	} );

	/* Hide the sticky bar while scrolling down (Appearance → Header → On scroll). */
	if ( document.body.classList.contains( 'anp-hide-on-scroll' ) && window.requestAnimationFrame ) {
		var lastY = window.pageYOffset;
		var ticking = false;
		window.addEventListener( 'scroll', function () {
			if ( ticking ) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame( function () {
				var y = window.pageYOffset;
				var down = y > lastY && y > 200;
				// Never hide while focus is inside the header (keyboard users).
				var header = document.getElementById( 'anp-header' );
				if ( header && header.contains( document.activeElement ) ) {
					down = false;
				}
				if ( Math.abs( y - lastY ) > 4 ) {
					document.body.classList.toggle( 'anp-scrolled-down', down );
					lastY = y;
				}
				ticking = false;
			} );
		}, { passive: true } );
	}

	/* Shuffling sidebar Video widgets (v1.2.2): pick one of the offered recent
	   videos at random, never one that another Video widget on the page shows.
	   Runs here, not on the server, so it varies even behind a page cache. */
	var shuffles = document.querySelectorAll( '[data-anp-shuffle]' );
	if ( shuffles.length ) {
		var taken = {};
		document.querySelectorAll( '[data-anp-video-key]' ).forEach( function ( el ) {
			if ( ! el.closest( '[data-anp-shuffle]' ) ) {
				taken[ el.getAttribute( 'data-anp-video-key' ) ] = true;
			}
		} );
		shuffles.forEach( function ( box ) {
			var opts = Array.prototype.slice.call( box.querySelectorAll( '[data-anp-video-key]' ) );
			var free = opts.filter( function ( o ) {
				return ! taken[ o.getAttribute( 'data-anp-video-key' ) ];
			} );
			var pool = free.length ? free : opts;
			var pick = pool[ Math.floor( Math.random() * pool.length ) ];
			taken[ pick.getAttribute( 'data-anp-video-key' ) ] = true;
			opts.forEach( function ( o ) {
				if ( o !== pick ) {
					o.parentNode.removeChild( o );
				}
			} );
			pick.hidden = false;
		} );
	}

	/* Inline video players (homepage video section, sidebar video cards). The
	   player is loaded only when the visitor presses play. */
	document.querySelectorAll( '[data-anp-player]' ).forEach( function ( player ) {
		var btn = player.querySelector( 'button[data-anp-play]' );
		var tpl = player.querySelector( 'template[data-anp-embed]' );
		if ( ! btn || ! tpl ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			if ( player.classList.contains( 'is-playing' ) ) {
				return;
			}
			var frag = tpl.content.cloneNode( true );
			player.classList.add( 'is-playing' );
			player.appendChild( frag );
			var media = player.querySelector( 'iframe, video' );
			if ( media ) {
				media.setAttribute( 'tabindex', '0' );
				media.focus();
			}
		} );
	} );

	/* Keep the sidebar sticky only while all of it fits on screen; a taller
	   sidebar scrolls with the page so no widget becomes unreachable. */
	var sidebar = document.querySelector( '.anp-sidebar' );
	if ( sidebar && window.ResizeObserver ) {
		var fitSidebar = function () {
			var top = parseFloat( window.getComputedStyle( sidebar ).top ) || 0;
			sidebar.classList.toggle( 'anp-sidebar--tall', sidebar.offsetHeight + top > window.innerHeight );
		};
		new window.ResizeObserver( fitSidebar ).observe( sidebar );
		window.addEventListener( 'resize', fitSidebar, { passive: true } );
	}
}() );
