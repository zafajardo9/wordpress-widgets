( function ( __ ) {
	'use strict';
	document.addEventListener( 'click', async function ( event ) {
		const button = event.target.closest( 'button.oiq-lossless' );
		if ( ! button || button.disabled ) {
			return;
		}
		const { id, nonce, mode } = button.dataset;
		const label = button.textContent;
		button.disabled = true;
		button.textContent = __( 'Updating...', 'omni-image-quality' );
		try {
			const response = await fetch( window.ajaxurl, {
				method: 'POST',
				body: new URLSearchParams( { action: 'oiq_lossless', id, mode, _ajax_nonce: nonce } ),
			} );
			const result = await response.json();
			if ( result.success ) {
				window.location.reload();
				return;
			}
			window.alert( result.data?.message || __( 'Refresh the page and try again.', 'omni-image-quality' ) );
		} catch {
			window.alert( __( 'Could not confirm the change. Refresh the page to check.', 'omni-image-quality' ) );
		}
		button.disabled = false;
		button.textContent = label;
	} );
} )( window.wp.i18n.__ );
