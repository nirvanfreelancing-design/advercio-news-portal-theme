/**
 * Advercio appearance customizer — Customizer controls.
 * Device-aware size fields, resets, presets and accessibility warnings.
 * Warnings never change a value: they only explain the possible problem.
 */
( function ( api, $ ) {
	'use strict';

	var cfg = window.advercioNPCustomizer || {};
	var i18n = cfg.i18n || {};

	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str ).replace( /%(\d+\$)?s/g, function ( m, pos ) {
			var idx = pos ? parseInt( pos, 10 ) - 1 : i++;
			return undefined === args[ idx ] ? '' : args[ idx ];
		} );
	}

	/* Contrast ------------------------------------------------------------ */
	function lum( hex ) {
		hex = String( hex || '' ).replace( '#', '' );
		if ( 3 === hex.length ) {
			hex = hex.replace( /(.)/g, '$1$1' );
		}
		if ( ! /^[0-9a-f]{6}$/i.test( hex ) ) {
			return null;
		}
		var c = [ 0, 2, 4 ].map( function ( i ) {
			var v = parseInt( hex.substr( i, 2 ), 16 ) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}

	function ratio( a, b ) {
		var la = lum( a ), lb = lum( b );
		if ( null === la || null === lb ) {
			return null;
		}
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	}

	function val( id, fallback ) {
		var s = api( id );
		var v = s ? s.get() : '';
		return v ? v : fallback;
	}

	function controlsFor( settingId ) {
		var out = [];
		api.control.each( function ( c ) {
			if ( c.settings && Object.keys( c.settings ).some( function ( k ) {
				return c.settings[ k ] && c.settings[ k ].id === settingId;
			} ) ) {
				out.push( c );
			}
		} );
		return out;
	}

	function notify( settingId, code, message ) {
		controlsFor( settingId ).forEach( function ( c ) {
			if ( message ) {
				c.notifications.add( new api.Notification( code, { type: 'warning', message: message } ) );
			} else {
				c.notifications.remove( code );
			}
		} );
	}

	function checkContrast() {
		( cfg.contrast || [] ).forEach( function ( p, n ) {
			var fgSet = api( p.fg ) && api( p.fg ).get();
			var bgSet = api( p.bg ) && api( p.bg ).get();
			var code = 'anp_contrast_' + n;
			var msg = '';
			if ( fgSet || bgSet ) {
				var r = ratio( val( p.fg, p.fgo ), val( p.bg, p.bgo ) );
				if ( null !== r && r < p.min ) {
					msg = fmt( i18n.contrast, p.label, r.toFixed( 2 ), p.min );
				}
			}
			notify( p.fg, code, msg );
			notify( p.bg, code, msg );
		} );
	}

	function checkWarn( id ) {
		var w = ( cfg.warn || {} )[ id ];
		if ( ! w ) {
			return;
		}
		var v = api( id ).get();
		var hit = '' !== v && (
			( undefined !== w.below && parseFloat( v ) < w.below ) ||
			( undefined !== w.above && parseFloat( v ) > w.above ) ||
			( undefined !== w.value && v === w.value )
		);
		notify( id, 'anp_warn', hit ? w.message : '' );
	}

	/* Size control: show the device that is being previewed ---------------- */
	function syncDevice( device ) {
		$( '.anp-size--responsive .anp-size__row' ).each( function () {
			$( this ).toggleClass( 'is-current', $( this ).data( 'device' ) === device );
		} );
	}

	api.bind( 'ready', function () {
		syncDevice( api.previewedDevice.get() );
		api.previewedDevice.bind( syncDevice );

		// Clicking a device label previews that device.
		$( document ).on( 'click', '.anp-size--responsive .anp-size__device', function () {
			var d = $( this ).closest( '.anp-size__row' ).data( 'device' );
			if ( d && api.previewedDevice.get() !== d ) {
				api.previewedDevice.set( d );
			}
		} );

		// Per-control "Default".
		$( document ).on( 'click', '.anp-size__reset', function () {
			var id = $( this ).closest( '.customize-control' ).attr( 'id' ).replace( /^customize-control-/, '' );
			var c = api.control( id );
			if ( c ) {
				Object.keys( c.settings ).forEach( function ( k ) {
					c.settings[ k ].set( '' );
				} );
			}
		} );

		// Section reset.
		$( document ).on( 'click', '[data-anp-reset-section]', function () {
			var list = ( cfg.sections || {} )[ $( this ).data( 'anp-reset-section' ) ] || [];
			if ( ! list.length || ! window.confirm( i18n.confirmReset ) ) {
				return;
			}
			list.forEach( function ( id ) {
				if ( api( id ) ) {
					api( id ).set( '' );
				}
			} );
		} );

		// Presets: ask before overwriting custom values.
		$( document ).on( 'click', '[data-anp-preset-apply]', function () {
			var group = $( this ).data( 'anp-preset-apply' );
			var choice = $( '[data-anp-preset-group="' + group + '"]' ).val();
			var preset = cfg.presets && cfg.presets[ group ] && cfg.presets[ group ].choices[ choice ];
			if ( ! preset ) {
				return;
			}
			var changes = Object.keys( preset.values ).filter( function ( id ) {
				return api( id ) && api( id ).get() !== preset.values[ id ];
			} );
			var custom = changes.some( function ( id ) {
				return '' !== api( id ).get();
			} );
			if ( custom && ! window.confirm( fmt( i18n.confirmPreset, preset.label ) ) ) {
				return;
			}
			changes.forEach( function ( id ) {
				api( id ).set( preset.values[ id ] );
			} );
		} );

		// Warnings.
		Object.keys( cfg.warn || {} ).forEach( function ( id ) {
			if ( api( id ) ) {
				checkWarn( id );
				api( id ).bind( function () {
					checkWarn( id );
				} );
			}
		} );
		var watched = {};
		( cfg.contrast || [] ).forEach( function ( p ) {
			[ p.fg, p.bg ].forEach( function ( id ) {
				if ( api( id ) && ! watched[ id ] ) {
					watched[ id ] = true;
					api( id ).bind( checkContrast );
				}
			} );
		} );
		checkContrast();

		// Custom CSS hints.
		var css = api( 'advercio_np_custom_css' );
		if ( css ) {
			var checkCss = function () {
				var v = css.get() || '';
				var msg = '';
				if ( v.indexOf( '<' ) !== -1 ) {
					msg = i18n.cssMarkup;
				} else if ( ( v.match( /\{/g ) || [] ).length !== ( v.match( /\}/g ) || [] ).length ) {
					msg = i18n.cssProblem;
				}
				notify( 'advercio_np_custom_css', 'anp_css', msg );
			};
			css.bind( checkCss );
			checkCss();
		}
	} );
}( wp.customize, jQuery ) );
