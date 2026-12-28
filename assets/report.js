/**
 * Enhance unique IDs only when a browser can offer clipboard access.
 */
( () => {
	const report = document.getElementById( 'fmc-report' );
	if ( ! report || ! window.isSecureContext || ! navigator.clipboard?.writeText ) {
		return;
	}

	report.querySelectorAll( 'button.fmc-copy' ).forEach( ( button ) => {
		// Use the visible text, including an ID of "0". No selector is built from page data.
		const id = button.previousElementSibling;
		const status = button.nextElementSibling;

		button.addEventListener( 'click', async () => {
			report.querySelectorAll( '.fmc-copy + [role="status"]' ).forEach( ( message ) => {
				message.textContent = '';
			} );
			try {
				await navigator.clipboard.writeText( id.textContent );
				status.textContent = button.dataset.copied;
			} catch {
				status.textContent = button.dataset.failed;
			}
		} );
		button.hidden = false;
	} );
} )();
