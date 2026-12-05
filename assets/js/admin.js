( function () {
	var btn = document.getElementById( 'twdtjl-test' );
	var out = document.getElementById( 'twdtjl-test-result' );
	if ( ! btn || ! out || ! window.twdtjlAdmin ) {
		return;
	}
	btn.addEventListener( 'click', function () {
		out.textContent = window.twdtjlAdmin.working;
		fetch( window.twdtjlAdmin.url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': window.twdtjlAdmin.nonce },
		} )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( d ) {
				out.textContent = ( d && d.message ) || window.twdtjlAdmin.failed;
				out.style.color = d && d.ok ? '#007017' : '#b32d2e';
			} )
			.catch( function () {
				out.textContent = window.twdtjlAdmin.failed;
				out.style.color = '#b32d2e';
			} );
	} );
} )();
