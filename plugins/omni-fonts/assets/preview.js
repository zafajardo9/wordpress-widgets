( function ( $ ) {
	'use strict';

	// The editor can change typography without re-rendering the widget wrapper.
	const observed = new WeakSet();
	function bindHeading( $scope ) {
		const id = $scope.attr( 'data-id' );
		const settings = window.parent.elementor?.getContainer?.( id )?.settings;
		if ( ! settings?.get ) {
			return;
		}
		function sync() {
			const family = settings.get( 'typography_font_family' );
			const local = settings.get( 'typography_typography' ) === 'custom' &&
				! settings.get( '__globals__' )?.typography_typography;
			const heading = document.querySelector( '.elementor-widget-heading[data-id="' + CSS.escape( id ) + '"]' );
			if ( ! heading ) {
				return;
			}
			if ( local && family ) {
				heading.dataset.omfFamily = family;
			} else {
				delete heading.dataset.omfFamily;
			}
		}
		sync();
		if ( ! observed.has( settings ) ) {
			observed.add( settings );
			settings.on( 'change:typography_font_family change:typography_typography change:__globals__', sync );
		}
	}

	$( window ).on( 'elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/heading.default', bindHeading );
	} );
} )( jQuery );
