/**
 * Advercio News Portal — settings page behaviour.
 * Tabs, sortable repeaters, post picker (REST search) and media fields.
 */
( function ( $ ) {
	'use strict';

	var i18n = ( window.advercioNPAdmin && window.advercioNPAdmin.i18n ) || {};

	/* Tabs ---------------------------------------------------------------- */
	function showTab( key ) {
		var $tabs = $( '.anp-tabs .nav-tab' );
		if ( ! $tabs.filter( '[data-tab="' + key + '"]' ).length ) {
			key = $tabs.first().data( 'tab' );
		}
		$tabs.removeClass( 'nav-tab-active' ).attr( 'aria-selected', 'false' );
		$tabs.filter( '[data-tab="' + key + '"]' ).addClass( 'nav-tab-active' ).attr( 'aria-selected', 'true' );
		$( '.anp-panel' ).attr( 'hidden', true ).filter( '[data-panel="' + key + '"]' ).removeAttr( 'hidden' );
		try {
			window.sessionStorage.setItem( 'anpTab', key );
		} catch ( e ) {}
		// Keep the active tab after saving (options.php redirects back).
		$( 'input[name="_wp_http_referer"]' ).val( function ( i, v ) {
			return v.replace( /#.*$/, '' ) + '#anp-tab-' + key;
		} );
	}

	/* Repeaters ------------------------------------------------------------ */
	function rowSummary( $row ) {
		var parts = [];
		var $type = $row.find( '[data-field="type"] select' );
		var $title = $row.find( '[data-field="title"] input, [data-field="label"] input' ).first();
		var $cat = $row.find( '[data-field="category"] select' );
		if ( $type.length ) {
			parts.push( $type.find( 'option:selected' ).text() );
		}
		if ( $title.length && $title.val() ) {
			parts.push( $title.val() );
		} else if ( $cat.length && $cat.val() && '0' !== $cat.val() ) {
			parts.push( $.trim( $cat.find( 'option:selected' ).text() ) );
		}
		$row.find( '.anp-row__summary' ).text( parts.join( ' — ' ) );
	}

	function applyVisibility( $repeater, $row ) {
		var map = $repeater.data( 'visibility' );
		if ( ! map ) {
			return;
		}
		var type = $row.find( '[data-field="type"] select' ).val();
		var allowed = map[ type ] || [];
		$row.find( '.anp-row__fields > .anp-field' ).each( function () {
			var f = $( this ).data( 'field' );
			if ( 'type' === f || 'enabled' === f ) {
				return;
			}
			$( this ).toggle( allowed.indexOf( f ) !== -1 );
		} );
	}

	function reindex( $repeater ) {
		var base = $repeater.data( 'name' );
		$repeater.find( '> .anp-repeater__rows > .anp-row' ).each( function ( index ) {
			$( this ).find( '[name]' ).each( function () {
				var name = this.getAttribute( 'name' );
				if ( name.indexOf( base + '[' ) === 0 ) {
					this.setAttribute( 'name', name.replace( /^([^\]]+\]\[[^\]]+\])\[[^\]]+\]/, '$1[' + index + ']' ) );
				}
			} );
			$( this ).find( '.anp-posts' ).each( function () {
				var dn = $( this ).attr( 'data-name' );
				$( this ).attr( 'data-name', dn.replace( /^([^\]]+\]\[[^\]]+\])\[[^\]]+\]/, '$1[' + index + ']' ) );
			} );
		} );
	}

	function initRow( $repeater, $row ) {
		rowSummary( $row );
		applyVisibility( $repeater, $row );
		initColor( $row );
		initPosts( $row );
	}

	function initRepeater( $repeater ) {
		var $rows = $repeater.find( '> .anp-repeater__rows' );
		$rows.sortable( {
			handle: '.anp-row__handle',
			axis: 'y',
			update: function () {
				reindex( $repeater );
			}
		} );
		$rows.children( '.anp-row' ).each( function () {
			initRow( $repeater, $( this ) );
		} );

		$repeater.on( 'click', '> .anp-repeater__add', function () {
			var max = parseInt( $repeater.data( 'max' ), 10 ) || 0;
			if ( max && $rows.children( '.anp-row' ).length >= max ) {
				window.alert( i18n.maxRows || 'Maximum reached' );
				return;
			}
			var tpl = $repeater.find( '> template.anp-repeater__template' ).get( 0 );
			var html = tpl.innerHTML.replace( /__i__/g, String( Date.now() ) );
			var $row = $( html );
			$rows.append( $row );
			reindex( $repeater );
			initRow( $repeater, $row );
			$row.find( 'select, input' ).first().trigger( 'focus' );
		} );

		$repeater.on( 'click', '.anp-row__remove', function () {
			if ( window.confirm( i18n.confirm || 'Remove?' ) ) {
				$( this ).closest( '.anp-row' ).remove();
				reindex( $repeater );
			}
		} );

		$repeater.on( 'click', '.anp-row__toggle', function () {
			var $btn = $( this );
			var open = 'true' === $btn.attr( 'aria-expanded' );
			$btn.attr( 'aria-expanded', open ? 'false' : 'true' );
			$btn.closest( '.anp-row' ).toggleClass( 'is-collapsed', open );
		} );

		$repeater.on( 'change input', '.anp-row select, .anp-row input[type="text"]', function () {
			var $row = $( this ).closest( '.anp-row' );
			rowSummary( $row );
			applyVisibility( $repeater, $row );
		} );
	}

	/* Icon preview --------------------------------------------------------- */
	$( document ).on( 'change', '.anp-field--icon select', function () {
		// Preview is server-rendered; clear it on change to avoid a stale glyph.
		$( this ).siblings( '.anp-icon-preview' ).empty();
	} );

	/* Color pickers -------------------------------------------------------- */
	function initColor( $scope ) {
		if ( $.fn.wpColorPicker ) {
			$scope.find( 'input.anp-color' ).not( '.wp-color-picker' ).wpColorPicker();
		}
	}

	/* Post picker ---------------------------------------------------------- */
	function addPost( $picker, id, title ) {
		var $list = $picker.find( '.anp-posts__list' );
		if ( $list.find( 'li[data-id="' + id + '"]' ).length ) {
			return;
		}
		var $li = $( '<li/>' ).attr( 'data-id', id );
		$li.append( '<span class="dashicons dashicons-menu" aria-hidden="true"></span> ' );
		$li.append( $( '<span class="anp-posts__title"/>' ).text( title ) );
		$li.append( $( '<input type="hidden"/>' ).attr( 'name', $picker.attr( 'data-name' ) ).val( id ) );
		$li.append( ' <button type="button" class="button-link anp-posts__remove" aria-label="Remove">×</button>' );
		$list.append( $li );
	}

	function initPosts( $scope ) {
		$scope.find( '.anp-posts' ).each( function () {
			var $picker = $( this );
			if ( $picker.data( 'anpInit' ) ) {
				return;
			}
			$picker.data( 'anpInit', true );
			$picker.find( '.anp-posts__list' ).sortable( { axis: 'y' } );

			var timer;
			var $results = $picker.find( '.anp-posts__results' );
			$picker.on( 'input', '.anp-posts__search', function () {
				var term = $.trim( this.value );
				window.clearTimeout( timer );
				if ( term.length < 2 ) {
					$results.empty();
					return;
				}
				timer = window.setTimeout( function () {
					window.wp.apiFetch( {
						path: '/wp/v2/search?type=post&subtype=post&per_page=10&search=' + encodeURIComponent( term )
					} ).then( function ( items ) {
						$results.empty();
						if ( ! items.length ) {
							$results.append( $( '<li class="is-empty"/>' ).text( i18n.noResults || 'No posts found' ) );
							return;
						}
						items.forEach( function ( item ) {
							var $opt = $( '<li role="option" tabindex="0"/>' )
								.attr( 'data-id', item.id )
								.text( $( '<div/>' ).html( item.title ).text() + ' (#' + item.id + ')' );
							$results.append( $opt );
						} );
					} );
				}, 300 );
			} );

			$picker.on( 'click keydown', '.anp-posts__results li[data-id]', function ( e ) {
				if ( 'keydown' === e.type && 'Enter' !== e.key ) {
					return;
				}
				e.preventDefault();
				addPost( $picker, $( this ).data( 'id' ), $( this ).text() );
				$results.empty();
				$picker.find( '.anp-posts__search' ).val( '' ).trigger( 'focus' );
			} );

			$picker.on( 'click', '.anp-posts__remove', function () {
				$( this ).closest( 'li' ).remove();
			} );
		} );
	}

	/* Media fields --------------------------------------------------------- */
	$( document ).on( 'click', '.anp-image__choose', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '.anp-image' );
		var frame = window.wp.media( {
			title: i18n.choose || 'Choose image',
			button: { text: i18n.use || 'Use this image' },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var src = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
			$wrap.find( 'input[type="hidden"]' ).val( att.id );
			$wrap.find( '.anp-image__preview' ).html( $( '<img/>' ).attr( { src: src, alt: '' } ) );
			$wrap.find( '.anp-image__remove' ).removeAttr( 'hidden' );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.anp-image__remove', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '.anp-image' );
		$wrap.find( 'input[type="hidden"]' ).val( '' );
		$wrap.find( '.anp-image__preview' ).empty();
		$( this ).attr( 'hidden', true );
	} );

	/* Boot ----------------------------------------------------------------- */
	$( function () {
		var initial = ( window.location.hash || '' ).replace( '#anp-tab-', '' );
		if ( ! initial ) {
			try {
				initial = window.sessionStorage.getItem( 'anpTab' ) || '';
			} catch ( e ) {}
		}
		showTab( initial );
		$( '.anp-tabs' ).on( 'click', '.nav-tab', function ( e ) {
			e.preventDefault();
			var key = $( this ).data( 'tab' );
			showTab( key );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#anp-tab-' + key );
			}
		} );
		$( window ).on( 'hashchange', function () {
			var key = ( window.location.hash || '' ).replace( '#anp-tab-', '' );
			if ( key ) {
				showTab( key );
			}
		} );

		$( '.anp-repeater' ).each( function () {
			initRepeater( $( this ) );
		} );
		initColor( $( '.anp-form' ) );
		initPosts( $( '.anp-form' ) );
	} );
}( jQuery ) );
