/**
 * Advercio News Portal Theme — homepage behaviour.
 * Featured slider (scroll-snap based), breaking ticker, inline video players.
 * Honours prefers-reduced-motion and pauses on hover/focus.
 */
( function () {
	'use strict';

	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/* Featured slider ------------------------------------------------------ */
	document.querySelectorAll( '[data-anp-slider]' ).forEach( function ( slider ) {
		var track = slider.querySelector( '.anp-slider__track' );
		var slides = Array.prototype.slice.call( track.children );
		var dots = slider.querySelectorAll( '[data-anp-slider-dot]' );
		var count = slides.length;
		var index = 0;
		var timer = null;
		var hovering = false;
		var autoplay = '1' === slider.getAttribute( 'data-autoplay' ) && ! reduce && count > 1;
		var interval = Math.max( 3, parseInt( slider.getAttribute( 'data-interval' ), 10 ) || 6 ) * 1000;

		function mark( i ) {
			index = i;
			slides.forEach( function ( s, n ) {
				var on = n === i;
				s.classList.toggle( 'is-active', on );
				s.toggleAttribute( 'inert', ! on );
			} );
			dots.forEach( function ( d, n ) {
				d.classList.toggle( 'is-active', n === i );
				d.setAttribute( 'aria-current', n === i ? 'true' : 'false' );
			} );
		}

		function go( i ) {
			i = ( i + count ) % count;
			track.scrollTo( { left: slides[ i ].offsetLeft, behavior: reduce ? 'auto' : 'smooth' } );
			mark( i );
		}

		function start() {
			if ( ! autoplay || timer ) {
				return;
			}
			timer = window.setInterval( function () {
				if ( ! hovering && ! document.hidden ) {
					go( index + 1 );
				}
			}, interval );
		}

		function stop() {
			window.clearInterval( timer );
			timer = null;
		}

		// Sync state when the user swipes.
		var scrollT;
		track.addEventListener( 'scroll', function () {
			window.clearTimeout( scrollT );
			scrollT = window.setTimeout( function () {
				var i = Math.round( track.scrollLeft / track.clientWidth );
				if ( i !== index && i >= 0 && i < count ) {
					mark( i );
				}
			}, 80 );
		}, { passive: true } );

		var prev = slider.querySelector( '[data-anp-slider-prev]' );
		var next = slider.querySelector( '[data-anp-slider-next]' );
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				stop();
				go( index - 1 );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				stop();
				go( index + 1 );
			} );
		}
		dots.forEach( function ( d ) {
			d.addEventListener( 'click', function () {
				stop();
				go( parseInt( d.getAttribute( 'data-anp-slider-dot' ), 10 ) );
			} );
		} );
		track.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
				e.preventDefault();
				stop();
				go( index + ( 'ArrowRight' === e.key ? 1 : -1 ) );
			}
		} );

		slider.addEventListener( 'mouseenter', function () {
			hovering = true;
		} );
		slider.addEventListener( 'mouseleave', function () {
			hovering = false;
		} );
		slider.addEventListener( 'focusin', function () {
			hovering = true;
		} );
		slider.addEventListener( 'focusout', function ( e ) {
			if ( ! slider.contains( e.relatedTarget ) ) {
				hovering = false;
			}
		} );
		window.addEventListener( 'resize', function () {
			track.scrollTo( { left: slides[ index ].offsetLeft, behavior: 'auto' } );
		} );

		mark( 0 );
		start();
	} );

	/* Breaking ticker ------------------------------------------------------- */
	document.querySelectorAll( '[data-anp-ticker]' ).forEach( function ( ticker ) {
		var items = ticker.querySelectorAll( '.anp-ticker__item' );
		var pauseBtn = ticker.querySelector( '[data-anp-ticker-pause]' );
		var duration = Math.max( 2, parseInt( ticker.getAttribute( 'data-duration' ), 10 ) || 6 ) * 1000;
		var index = 0;
		var paused = false;
		var hovering = false;
		var timer;

		if ( items.length < 2 ) {
			return;
		}

		function show( i ) {
			var prev = items[ index ];
			index = ( i + items.length ) % items.length;
			var cur = items[ index ];
			if ( prev === cur ) {
				return;
			}
			prev.classList.remove( 'is-active' );
			prev.setAttribute( 'aria-hidden', 'true' );
			prev.querySelector( 'a' ).setAttribute( 'tabindex', '-1' );
			if ( ! reduce ) {
				prev.classList.add( 'is-leaving' );
				window.setTimeout( function () {
					prev.classList.remove( 'is-leaving' );
				}, 500 );
			}
			cur.classList.add( 'is-active' );
			cur.removeAttribute( 'aria-hidden' );
			cur.querySelector( 'a' ).removeAttribute( 'tabindex' );
		}

		function tick() {
			if ( ! paused && ! hovering && ! document.hidden ) {
				show( index + 1 );
			}
		}

		timer = window.setInterval( tick, duration );

		ticker.addEventListener( 'mouseenter', function () {
			hovering = true;
		} );
		ticker.addEventListener( 'mouseleave', function () {
			hovering = false;
		} );
		ticker.addEventListener( 'focusin', function () {
			hovering = true;
		} );
		ticker.addEventListener( 'focusout', function ( e ) {
			if ( ! ticker.contains( e.relatedTarget ) ) {
				hovering = false;
			}
		} );

		var prevBtn = ticker.querySelector( '[data-anp-ticker-prev]' );
		var nextBtn = ticker.querySelector( '[data-anp-ticker-next]' );
		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () {
				show( index - 1 );
			} );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				show( index + 1 );
			} );
		}
		if ( pauseBtn ) {
			pauseBtn.addEventListener( 'click', function () {
				paused = ! paused;
				pauseBtn.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
			} );
		}
		// Expose for debugging/tests without globals leaking state.
		ticker.anpTimer = timer;
	} );

	/* Inline video players ------------------------------------------------------ */
	document.querySelectorAll( '[data-anp-player]' ).forEach( function ( player ) {
		var btn = player.querySelector( 'button[data-anp-play]' );
		var tpl = player.querySelector( 'template[data-anp-embed]' );
		if ( ! btn || ! tpl ) {
			return;
		}
		btn.addEventListener( 'click', function () {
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
}() );
