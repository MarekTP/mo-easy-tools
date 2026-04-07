document.addEventListener( 'DOMContentLoaded', function () {
    var smtpToggle = document.getElementById( 'smtpenable' );
    var smtpGroup  = document.getElementById( 'smtpgroup' );
    var smtpSecure = document.getElementById( 'smtp_secure' );
    var smtpPort   = document.getElementById( 'smtp_port' );

    function toggleSmtp() {
        if ( ! smtpGroup ) return;
        var inputs = smtpGroup.querySelectorAll( 'input, select' );
        inputs.forEach( function ( el ) {
            if ( smtpToggle.checked ) {
                el.removeAttribute( 'disabled' );
            } else {
                el.setAttribute( 'disabled', 'disabled' );
            }
        } );
    }

    function syncPort() {
		if ( ! smtpPort || ! smtpSecure ) return;
		var selected = smtpSecure.options[ smtpSecure.selectedIndex ];
		var defaultPort = parseInt( selected.getAttribute( 'data-port' ), 10 );
		if ( ! defaultPort ) return;
		var currentPort = parseInt( smtpPort.value, 10 );
		// Přepsat jen pokud je aktuální port některý z výchozích
		var allDefaults = Array.from( smtpSecure.options ).map( function(o) {
			return parseInt( o.getAttribute( 'data-port' ), 10 );
		} );
		if ( allDefaults.indexOf( currentPort ) !== -1 ) {
			smtpPort.value = defaultPort;
		}
	}

    if ( smtpToggle ) {
        smtpToggle.addEventListener( 'change', toggleSmtp );
        toggleSmtp();
    }

    if ( smtpSecure ) {
        smtpSecure.addEventListener( 'change', syncPort );
    }
} );
