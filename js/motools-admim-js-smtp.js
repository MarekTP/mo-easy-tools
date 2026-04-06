document.addEventListener( 'DOMContentLoaded', function () {
    var smtpToggle = document.getElementById( 'smtpenable' );
    var smtpGroup  = document.getElementById( 'smtpgroup' );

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

    if ( smtpToggle ) {
        smtpToggle.addEventListener( 'change', toggleSmtp );
        toggleSmtp(); // inicializace při načtení stránky
    }
} );
