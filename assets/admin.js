/* Batched audit progress and brief copying. */
( function () {
	'use strict';

	function post( action, data ) {
		var body = new URLSearchParams( Object.assign( { action: action, _ajax_nonce: bwaAdmin.nonce }, data ) );
		return fetch( bwaAdmin.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( json ) {
				if ( ! json.success ) {
					throw new Error( action );
				}
				return json.data;
			} );
	}

	var start = document.getElementById( 'bwa-start' );
	if ( start ) {
		start.addEventListener( 'click', function () {
			var box = document.getElementById( 'bwa-progress' );
			var bar = box.querySelector( 'progress' );
			var label = box.querySelector( 'span' );
			start.disabled = true;
			box.hidden = false;
			label.textContent = '…';

			post( 'bwa_run_start', { profile: document.getElementById( 'bwa-profile' ).value } )
				.then( function ( run ) {
					function step() {
						return post( 'bwa_run_step', { run_id: run.run_id } ).then( function ( p ) {
							bar.value = p.total ? Math.round( 100 * p.done / p.total ) : 100;
							label.textContent = p.done + ' / ' + p.total + ' — ' + p.current;
							if ( ! p.finished ) {
								return step();
							}
							window.location.reload();
						} );
					}
					return step();
				} )
				.catch( function () {
					label.textContent = bwaAdmin.failed;
					start.disabled = false;
				} );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.target.classList.contains( 'bwa-copy' ) ) {
			navigator.clipboard.writeText( e.target.previousElementSibling.textContent ).then( function () {
				e.target.textContent = bwaAdmin.copied;
			} );
		}
	} );
}() );
